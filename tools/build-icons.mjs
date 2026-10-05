/**
 * Builds src/assets/icons/icons.json from the curated lists tools/icons.txt and
 * tools/icons-material.txt.
 *
 * Usage:
 *   node tools/build-icons.mjs <path to lucide-static> <path to simple-icons>
 *   node tools/build-icons.mjs
 *
 * Both arguments are package folders (the ones holding package.json and icons/),
 * installed outside this repository. Their SVG files are only read, never run.
 * Without arguments only the material group is rebuilt, from
 * tools/icons-material.txt, and the fill and stroke groups are kept exactly as
 * they are in the existing icons.json (so the packages are needed just to
 * regenerate the Lucide and Simple Icons icons themselves).
 *
 * tools/icons.txt holds one icon name per line; `#` starts a comment. A plain
 * name is a Lucide icon, `brand-<slug>` is the Simple Icons logo `<slug>`.
 *
 * tools/icons-material.txt holds one `<name> = <path data>` per line, where
 * <path data> is the `d` attribute of a Material Symbols icon; `#` starts a
 * comment. Every entry becomes a single <path>, painted with fill="currentColor"
 * and drawn in the "material" viewBox "0 -960 960 960".
 *
 * Output shape, keys sorted, one icon per line:
 *
 *   { "fill": { "<name>": "<markup>", … }, "stroke": { "<name>": "<markup>", … }, "material": { … } }
 *
 * The group is the paint mode: "stroke" icons (Lucide) are drawn as outlines,
 * "fill" icons (brand logos) as one filled shape, "material" icons as one filled
 * Material Symbols shape. <markup> is the inside of the source <svg>, reduced to
 * plain shape elements carrying plain shape attributes; the wrapping <svg> is
 * added by Uniblocks\Engine\Icons::svg(), which also knows each viewBox.
 */

import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ELEMENTS = new Set(['path', 'circle', 'ellipse', 'line', 'polygon', 'polyline', 'rect']);
const ATTRIBUTES = new Set(['d', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'points', 'fill']);
const safe = (key, value) => ATTRIBUTES.has(key) && ('fill' === key ? /^(none|currentColor)$/ : /^[A-Za-z\d\s.,+-]+$/).test(value);

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const out = join(root, 'src/assets/icons/icons.json');
const [lucide, simple] = process.argv.slice(2);

const fail = (message) => {
	console.error(message);
	process.exit(1);
};
const read = (file) => {
	try {
		return readFileSync(file, 'utf8');
	} catch {
		return '';
	}
};
const version = (dir) => JSON.parse(read(join(dir, 'package.json')) || '{}').version || 'unknown';

// Inner markup of one SVG file: allowed shapes with allowed attributes, nothing else.
const shapes = (svg) => [...(svg.match(/<svg\b[^>]*>([\s\S]*)<\/svg>/)?.[1] ?? '').matchAll(/<([a-z]+)\b([^>]*)>/gi)]
	.filter(([, tag]) => ELEMENTS.has(tag))
	.map(([, tag, attributes]) => `<${tag}${[...attributes.matchAll(/([\w:-]+)\s*=\s*"([^"]*)"/g)]
		.filter(([, key, value]) => safe(key, value))
		.map(([, key, value]) => ` ${key}="${value.trim().replace(/\s+/g, ' ')}"`)
		.join('')}/>`)
	.join('');

// The material group: one <path> per `<name> = <path data>` line. Every line is
// checked, so a typo fails the build instead of silently dropping an icon.
const material = () => {
	const lines = read(join(root, 'tools/icons-material.txt')).split('\n').map((line) => line.replace(/#.*/, '').trim()).filter(Boolean);
	if (!lines.length) fail('tools/icons-material.txt is missing or empty.');
	const icons = {};
	const bad = [];
	const duplicates = [];
	for (const line of lines) {
		const [name, ...rest] = line.split('=').map((part) => part.trim());
		const path = rest.join('=').trim();
		if (!/^[a-z][a-z0-9-]*$/.test(name) || !/^[A-Za-z\d\s.,+-]+$/.test(path)) bad.push(line);
		else if (Object.hasOwn(icons, name)) duplicates.push(name);
		else icons[name] = `<path d="${path}"/>`;
	}
	if (bad.length) fail(`Not a "<name> = <path data>" line with an allowed name and path in tools/icons-material.txt:\n  ${bad.join('\n  ')}`);
	if (duplicates.length) fail(`Listed more than once in tools/icons-material.txt:\n  ${duplicates.join('\n  ')}`);
	return Object.fromEntries(Object.keys(icons).sort().map((name) => [name, icons[name]]));
};

if (Boolean(lucide) !== Boolean(simple)) fail('Usage: node tools/build-icons.mjs <path to lucide-static> <path to simple-icons>');

const icons = { fill: {}, stroke: {} };
if (lucide) {
	const names = read(join(root, 'tools/icons.txt')).split('\n').map((line) => line.replace(/#.*/, '').trim()).filter(Boolean);
	const duplicates = [...new Set(names.filter((name, index) => names.indexOf(name) !== index))];
	if (!names.length) fail('tools/icons.txt is missing or empty.');
	if (duplicates.length) fail(`Listed more than once in tools/icons.txt:\n  ${duplicates.join('\n  ')}`);

	const missing = [];
	for (const name of names.sort()) {
		const brand = name.startsWith('brand-');
		const markup = /^[a-z][a-z0-9-]*$/.test(name) ? shapes(read(join(brand ? simple : lucide, 'icons', `${brand ? name.slice(6) : name}.svg`))) : '';
		if (!markup || /<[a-z]+\/>/.test(markup)) missing.push(name);
		else icons[brand ? 'fill' : 'stroke'][name] = markup;
	}
	if (missing.length) fail(`Not found, or without usable shapes, in the icon packages:\n  ${missing.join('\n  ')}`);
} else {
	const current = JSON.parse(read(out) || '{}');
	for (const group of ['fill', 'stroke']) {
		if (!current[group] || !Object.keys(current[group]).length) fail(`src/assets/icons/icons.json has no "${group}" group to keep; pass the icon packages to rebuild it.`);
		icons[group] = current[group];
	}
}

icons.material = material();

mkdirSync(dirname(out), { recursive: true });
writeFileSync(out, JSON.stringify(icons, null, '\t') + '\n');
const strokeFrom = lucide ? `lucide-static ${version(lucide)}` : 'the existing file';
const fillFrom = simple ? `simple-icons ${version(simple)}` : 'the existing file';
console.log(`Wrote ${Object.keys(icons.stroke).length} stroke icons (${strokeFrom}), ${Object.keys(icons.fill).length} fill icons (${fillFrom}) and ${Object.keys(icons.material).length} material icons: ${readFileSync(out).length} bytes.`);
