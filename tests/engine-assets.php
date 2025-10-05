<?php
/**
 * Assets tests: handles only for files that exist, registration, enqueueing
 * and the boot hooks.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Registry;

$handle = 'uniblocks-accordion';
$dir    = Registry::dir('accordion');
$url    = UNIBLOCKS_URL . 'components/accordion/';
$having = static fn(string $file) => array_values(array_filter(array_keys(Registry::all()), static fn($name) => is_file(Registry::dir($name) . $file)));
$calls  = static function (callable $run): array {
	$GLOBALS['uniblocks_calls'] = array();
	$run();
	return $GLOBALS['uniblocks_calls'];
};

// Handles.
check('assets: handle() is uniblocks-<name>', $handle === Assets::handle('accordion') && 'uniblocks-info-box' === Assets::handle('info-box'));
check('assets: handles() gives the handle of a file that exists', array($handle) === Assets::handles('accordion', 'style') && array($handle) === Assets::handles('accordion', 'script'));
check('assets: handles() is empty for an unknown kind', array() === Assets::handles('accordion', 'nope') && array() === Assets::handles('accordion', ''));
check('assets: handles() is empty when the file does not exist', array() === Assets::handles('nope', 'style') && array() === Assets::handles('nope', 'script') && array() === Assets::handles('', 'style'));
$expect = static function (string $name, string $kind, array $seen = array()) use (&$expect): array {
	if (in_array($name, $seen, true)) return array();
	if (is_file(Registry::dir($name) . ('style' === $kind ? 'style.css' : 'script.js'))) return array(Assets::handle($name));
	$definition = Registry::get($name) ?? array();
	return array_merge(array_map(static fn($helper) => 'uniblocks-helper-' . $helper, array_filter((array) ($definition['helpers'] ?? array()), static fn($helper) => is_file(UNIBLOCKS_PATH . 'assets/helpers/' . $helper . ('style' === $kind ? '.css' : '.js')))), ...array_map(static fn($dep) => $expect($dep, $kind, array_merge($seen, array($name))), (array) ($definition['requires'] ?? array())));
};
check('assets: handles() follows the files of every component (own file, else helpers and required components)', array() === array_filter(array_keys(Registry::all()), static fn($name) => array_filter(array('style' => 'style.css', 'script' => 'script.js'), static fn($file, $kind) => $expect($name, $kind) !== Assets::handles($name, $kind), ARRAY_FILTER_USE_BOTH)));

// Registration.
$registered = $calls(array(Assets::class, 'register'));
$helpers    = static fn(string $kind) => array_values(array_filter($registered[$kind] ?? array(), static fn($call) => str_starts_with($call[0], 'uniblocks-helper-')));
$own        = static fn(string $kind) => array_values(array_filter($registered[$kind] ?? array(), static fn($call) => !str_starts_with($call[0], 'uniblocks-helper-')));
check('assets: register() registers the style with its URL and the file time as version', in_array(array($handle, $url . 'style.css', array(), (string) filemtime($dir . 'style.css')), $registered['wp_register_style'] ?? array(), true));
check('assets: register() registers the script deferred in the footer', in_array(array($handle, $url . 'script.js', array(), (string) filemtime($dir . 'script.js'), array('in_footer' => true, 'strategy' => 'defer')), $registered['wp_register_script'] ?? array(), true));
check('assets: register() registers one style per style.css and one script per script.js', array_map(array(Assets::class, 'handle'), $having('style.css')) === array_column($own('wp_register_style'), 0) && array_map(array(Assets::class, 'handle'), $having('script.js')) === array_column($own('wp_register_script'), 0));
check('assets: register() makes the assets of the components a component requires dependencies of its own', in_array(array('uniblocks-testimonial', UNIBLOCKS_URL . 'components/testimonial/style.css', array('uniblocks-star-rating'), (string) filemtime(Registry::dir('testimonial') . 'style.css')), $registered['wp_register_style'], true) && array('star-rating') === Registry::get('testimonial')['requires']);
check('assets: register() gives no dependency to a component that requires none, or whose required component has no such file', array() === array_filter($own('wp_register_style'), static fn($call) => array() !== array_filter($call[2], static fn($dep) => !str_starts_with($dep, 'uniblocks-helper-')) && empty(Registry::get(substr($call[0], strlen('uniblocks-')))['requires'])) && array() === array_filter($own('wp_register_script'), static fn($call) => array() !== array_filter($call[2], static fn($dep) => !str_starts_with($dep, 'uniblocks-helper-'))));
check('assets: register() enqueues nothing', array() === array_diff(array_keys($registered), array('wp_register_style', 'wp_register_script', 'wp_add_inline_script')));

// Enqueueing.
check('assets: enqueue() enqueues the style and the script by handle', array('wp_enqueue_style' => array(array($handle)), 'wp_enqueue_script' => array(array($handle))) === $calls(static fn() => Assets::enqueue('accordion')));
check('assets: enqueue() of a component without files does nothing', array() === $calls(static fn() => Assets::enqueue('nope')));

// Boot hooks.
$GLOBALS['uniblocks_hooks'] = array();
$booted = $calls(array(Engine::class, 'boot'));
$hooks  = $GLOBALS['uniblocks_hooks'];
check('engine: boot() registers assets on init at priority 5, ahead of the builders, and checks the plugin version and registers the canvas template at the default priority', array(5 => array(array(Assets::class, 'register')), 10 => array(array(Engine::class, 'upgrade'), array(\Uniblocks\Engine\Canvas::class, 'register'))) === ($hooks['init'] ?? null));
check('engine: boot() starts the adapters on plugins_loaded', array(10 => array(array(Engine::class, 'start'))) === ($hooks['plugins_loaded'] ?? null));
check('engine: boot() loads the layout fonts of a page with the block assets and names them in its body class', array(10 => array(array(\Uniblocks\Engine\Fonts::class, 'enqueue'))) === ($hooks['enqueue_block_assets'] ?? null) && array(10 => array(array(\Uniblocks\Engine\Fonts::class, 'body_class'))) === ($hooks['body_class'] ?? null));
check('engine: boot() only adds those hooks and registers nothing itself', array('plugins_loaded', 'init', 'enqueue_block_assets', 'body_class', 'template_redirect') === array_keys($hooks) && array() === $booted);

// Feature helpers: their scripts load the same way as their styles.
check('assets: the sticky helper ships a script and the features load their scripts', is_file(UNIBLOCKS_PATH . 'assets/helpers/sticky.js') && in_array('uniblocks-helper-sticky', Assets::feature_scripts(), true));
