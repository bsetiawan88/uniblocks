const gulp = require('gulp');
const zip = require('gulp-zip').default;
const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

// Output folder name follows the project folder; the zip name follows composer.json.
const slug = path.basename(__dirname);
const dist = 'dist/' + slug;

const composer = JSON.parse(fs.readFileSync('composer.json', 'utf8'));
const NAMESPACE = (() => {
	const psr4 = Object.keys((composer.autoload && composer.autoload['psr-4']) || {});
	if (psr4.length !== 1) throw new Error('composer.json must declare exactly one psr-4 namespace');
	return psr4[0].replace(/\\+$/, '');
})();
const PACKAGE = composer.name.split('/').pop();

/**
 * Find the main plugin file inside src/: the PHP file with the WordPress "Plugin Name:" header.
 */
function findMainPluginFile() {
	try {
		const entries = fs.readdirSync('src', { withFileTypes: true });
		const phpFiles = entries.filter(e => e.isFile() && e.name.endsWith('.php')).map(e => path.join('src', e.name));
		for (const f of phpFiles) {
			try {
				if (/Plugin\s+Name\s*:/i.test(fs.readFileSync(f, 'utf8'))) return f;
			} catch (_) {}
		}
		return phpFiles[0] || null;
	} catch (_) {
		return null;
	}
}

/**
 * Read the plugin version from the main plugin header.
 */
function getPluginVersion() {
	const mainFile = findMainPluginFile();
	if (mainFile && fs.existsSync(mainFile)) {
		const contents = fs.readFileSync(mainFile, 'utf8');
		const headerMatch = contents.match(/^\s*\*?\s*Version\s*:\s*([^\s*]+)/im);
		if (headerMatch) return headerMatch[1].trim();
		const defineMatch = contents.match(/define\s*\(\s*['"][A-Z0-9_]+_VERSION['"]\s*,\s*['"]([^'"]+)['"]/);
		if (defineMatch) return defineMatch[1].trim();
	}
	try {
		const pkg = JSON.parse(fs.readFileSync('package.json', 'utf8'));
		if (pkg.version) return String(pkg.version).trim();
	} catch (_) {}
	return '';
}

function getZipName() {
	const version = getPluginVersion();
	if (!version) return PACKAGE + '.zip';
	return PACKAGE + '-' + version.replace(/[^0-9A-Za-z._-]/g, '_') + '.zip';
}

function composerProd(done) {
	try {
		// A fresh vendor/ keeps the shipped autoloader in step with composer.json.
		if (fs.existsSync('vendor')) fs.rmSync('vendor', { recursive: true, force: true });
		if (fs.existsSync('composer.lock')) fs.rmSync('composer.lock', { force: true });
		execSync('composer install --no-dev --no-interaction --optimize-autoloader', { stdio: 'inherit' });
	} catch (e) {
		done(e);
		return;
	}
	done();
}

function clean(done) {
	fs.rmSync('dist', { recursive: true, force: true });
	const thisZip = getZipName();
	for (const entry of fs.readdirSync('.')) {
		if (entry === thisZip || !entry.endsWith('.zip')) continue;
		if (entry === PACKAGE + '.zip' || entry.startsWith(PACKAGE + '-')) {
			fs.rmSync(entry, { force: true });
			console.log('[clean] removed stale zip: ' + entry);
		}
	}
	done();
}

// Every PHP file under src/ must declare the namespace of composer.json, so the PSR-4 map and the code agree.
function checkNamespace(done) {
	const bad = [];
	const walk = (dir) => {
		for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
			const full = path.join(dir, entry.name);
			if (entry.isDirectory()) {
				walk(full);
			} else if (entry.name.endsWith('.php')) {
				for (const m of fs.readFileSync(full, 'utf8').matchAll(/^namespace\s+([^;{\s]+)/gm)) {
					if (m[1].split('\\')[0] !== NAMESPACE) bad.push(full + ' (' + m[1] + ')');
				}
			}
		}
	};
	walk('src');
	if (bad.length) {
		done(new Error('Every namespace must start with ' + NAMESPACE + ':\n' + bad.join('\n')));
		return;
	}
	done();
}

// Copy source into the plugin root of dist/ (src/ is flattened).
function copy() {
	return gulp.src('src/**', { base: 'src', encoding: false })
		.pipe(gulp.dest(dist));
}

// Compile the Gutenberg editor bundle (editor/ is not shipped; the compiler wipes its output folder on every run).
function compileEditor(done) {
	execSync('npx wp-scripts build editor/index.js --output-path=' + dist + '/assets/editor', { stdio: 'inherit' });
	done();
}

function getDevExcludes() {
	const excludes = [];
	try {
		if (fs.existsSync('composer.lock')) {
			const lock = JSON.parse(fs.readFileSync('composer.lock', 'utf8'));
			for (const p of lock['packages-dev'] || []) {
				if (p.name) {
					excludes.push('!vendor/' + p.name + '/**');
					excludes.push('!vendor/' + p.name);
				}
			}
		}
	} catch (e) {}
	excludes.push('!vendor/bin/**');
	excludes.push('!vendor/bin');
	return excludes;
}

// Composer's autoloader lives at the project root, not in src/; it ships at the plugin root of dist/ without dev packages.
function vendor() {
	const patterns = ['vendor/**'].concat(getDevExcludes());
	return gulp.src(patterns, { base: '.', encoding: false, dot: true })
		.pipe(gulp.dest(dist));
}

// Dist flattens src/ into the plugin root, so the composer maps written against src/ must follow the shipped layout.
function fixComposerPaths(done) {
	const composerDir = dist + '/vendor/composer';
	if (!fs.existsSync(composerDir)) {
		done();
		return;
	}
	let changed = 0;
	for (const file of fs.readdirSync(composerDir)) {
		if (!file.endsWith('.php')) continue;
		const filePath = composerDir + '/' + file;
		const contents = fs.readFileSync(filePath, 'utf8');
		let fixed = contents.split("'/src/includes/").join("'/includes/");
		fixed = fixed.split('"/src/includes/').join('"/includes/');
		fixed = fixed.split('/src/includes/').join('/includes/');
		fixed = fixed.split("$baseDir . '/src'").join("$baseDir . ''");
		fixed = fixed.split('$baseDir . "/src"').join('$baseDir . ""');
		fixed = fixed.split("__DIR__ . '/../..' . '/src'").join("__DIR__ . '/../..'");
		fixed = fixed.split('__DIR__ . "/../.." . "/src"').join('__DIR__ . "/../.."');
		if (fixed !== contents) {
			fs.writeFileSync(filePath, fixed);
			changed++;
		}
	}
	if (changed > 0) console.log('[fixComposerPaths] rewrote ' + changed + ' composer autoload file(s) for the dist layout');
	done();
}

function archive() {
	const outName = getZipName();
	console.log('[archive] creating ' + outName + ' (version: ' + getPluginVersion() + ')');
	return gulp.src(dist + '/**', { base: 'dist', encoding: false })
		.pipe(zip(outName))
		.pipe(gulp.dest('.'));
}

const build = gulp.series(clean, checkNamespace, copy, compileEditor, vendor, fixComposerPaths);
const buildProd = gulp.series(composerProd, build);
const distZip = gulp.series(buildProd, archive);

// Watch: rebuild dist on every change, without zipping.
let watchTimer = null;

function watch() {
	gulp.watch(
		['src/**/*', 'vendor/**/*', 'editor/**/*'],
		{ ignoreInitial: false },
		function (done) {
			clearTimeout(watchTimer);
			watchTimer = setTimeout(function () {
				build(done);
			}, 150);
		}
	);
}

exports.clean = clean;
exports.checkNamespace = checkNamespace;
exports.copy = copy;
exports.compileEditor = compileEditor;
exports.vendor = vendor;
exports.fixComposerPaths = fixComposerPaths;
exports.composerProd = composerProd;
exports.build = build;
exports.buildProd = buildProd;
exports.zip = distZip;
exports.watch = watch;
exports.default = distZip;
