<?php
/**
 * Engine stage E2 tests: the gallery and date-time types, the `helpers` key,
 * helper handles and dependencies, Html::gallery() and the click-to-load library attributes.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Schema;

$root   = sys_get_temp_dir() . '/uniblocks-e2-' . uniqid() . '/';
$report = static function (string $name, array $definition) use ($root): string {
	mkdir($root . $name, 0777, true);
	file_put_contents($root . $name . '/render.php', '<?php');
	file_put_contents($root . $name . '/component.json', json_encode($definition + array('name' => $name, 'properties' => array('a' => array('type' => 'text')))));
	$GLOBALS['uniblocks_calls'] = array();
	$loaded = Registry::load($root . $name . '/component.json');
	$wrong  = $GLOBALS['uniblocks_calls']['_doing_it_wrong'] ?? array();
	return null !== $loaded ? ($wrong ? '(loaded, yet reported)' : '') : (1 === count($wrong) ? $wrong[0][1] : '(skipped without exactly one report)');
};
$prop = static fn(array $prop) => array('properties' => array('p' => $prop));

// Registry.
check('e2 registry: a valid helpers list and valid gallery and date-time properties load', '' === $report('ok', array('helpers' => array('in-view', 'lightbox')) + $prop(array('type' => 'gallery', 'default' => array()))) && '' === $report('ok-date', $prop(array('type' => 'date-time', 'default' => '2026-12-04 09:30'))) && '' === $report('ok-empty', $prop(array('type' => 'date-time', 'default' => ''))));
check('e2 registry: helpers must be a list of known helper names', array_reduce(array('lightbox', array('nope'), array(5), array('in-view', 'in-view', 'x')), static fn($ok, $helpers) => $ok && str_contains($report('bad-helpers-' . md5(json_encode($helpers)), array('helpers' => $helpers)), 'helpers is not a list of helper names'), true));
check('e2 registry: a gallery default must be a list', str_contains($report('bad-gallery', $prop(array('type' => 'gallery', 'default' => 'x'))), 'default that is not a list'));
check('e2 registry: a date-time default must be empty or Y-m-d H:i', array_reduce(array('soon', '2026-02-30 10:00', 5, '2026-12-04'), static fn($ok, $default) => $ok && str_contains($report('bad-date-' . md5(json_encode($default)), $prop(array('type' => 'date-time', 'default' => $default))), 'default that is not empty or a date'), true));
check('e2 registry: gallery and date-time cannot be a style property', str_contains($report('bad-var', $prop(array('type' => 'gallery', 'cssVar' => '--uniblocks-x'))), 'not a color or a number') && str_contains($report('bad-var2', $prop(array('type' => 'date-time', 'cssVar' => '--uniblocks-x'))), 'not a color or a number'));

// Schema: gallery.
$gallery = array('g' => array('type' => 'gallery'));
$cat     = array('id' => 12, 'url' => 'https://example.test/cat.jpg', 'alt' => 'A cat');
$value   = static fn($raw) => Schema::normalize($gallery, array('g' => $raw))['g'];
check('e2 schema: a gallery keeps the image shape of each item', array($cat) === $value(array($cat)));
check('e2 schema: Elementor rows (id and url) and object rows work', array(array('id' => 3, 'url' => 'https://example.test/a.jpg', 'alt' => ''), array('id' => 0, 'url' => 'https://example.test/b.jpg', 'alt' => 'B')) === $value(array(array('id' => '3', 'url' => 'https://example.test/a.jpg'), (object) array('url' => 'https://example.test/b.jpg', 'alt' => 'B'))));
check('e2 schema: a Beaver id list, as the module translates it, keeps the ids', array(array('id' => 5, 'url' => '', 'alt' => ''), array('id' => 9, 'url' => '', 'alt' => '')) === $value(array(array('id' => 5), array('id' => '9'))));
check('e2 schema: items with neither id nor URL are dropped', array($cat) === $value(array(array(), array('id' => 0, 'url' => ''), null, $cat, 'javascript:alert(1)')));
check('e2 schema: a scalar, hostile or missing gallery is an empty list', array() === $value('<script>') && array() === $value(null) && array() === $value(7) && array() === Schema::normalize($gallery, array())['g']);
check('e2 schema: a gallery default fills in a missing value only', array($cat) === Schema::normalize(array('g' => array('type' => 'gallery', 'default' => array($cat))), array())['g'] && array() === Schema::normalize(array('g' => array('type' => 'gallery', 'default' => array($cat))), array('g' => array()))['g']);

// Schema: date-time.
$stamp = static fn($raw, $default = null) => Schema::normalize(array('d' => array('type' => 'date-time') + (null === $default ? array() : array('default' => $default))), array('d' => $raw))['d'];
check('e2 schema: date-time accepts Y-m-d H:i, the T form and seconds (dropped)', '2026-12-04 09:30' === $stamp('2026-12-04 09:30') && '2026-12-04 09:30' === $stamp('2026-12-04T09:30') && '2026-12-04 09:30' === $stamp('2026-12-04 09:30:59'));
check('e2 schema: date-time rejects a date that does not exist, a wrong form and markup', '' === $stamp('2026-02-30 10:00') && '' === $stamp('2026-12-04 24:00') && '' === $stamp('<script>') && '' === $stamp('2026-12-04') && '' === $stamp(array('2026-12-04 09:30')) && '' === $stamp(12));
check('e2 schema: an emptied date-time stays empty, a missing or invalid one takes the default', '' === $stamp('', '2026-01-01 08:00') && '2026-01-01 08:00' === $stamp(null, '2026-01-01 08:00') && '2026-01-01 08:00' === $stamp('nonsense', '2026-01-01 08:00') && '' === $stamp(null));
check('e2 schema: date_time() gives the canonical form or an empty string', '2024-02-29 00:00' === Schema::date_time(' 2024-02-29 00:00 ') && '' === Schema::date_time('2025-02-29 00:00') && '' === Schema::date_time(''));

// Assets: helpers.
$registered = (static function () {
	$GLOBALS['uniblocks_calls'] = array();
	Assets::register();
	return $GLOBALS['uniblocks_calls'];
})();
$helper = static fn(string $kind, string $name) => array_values(array_filter($registered[$kind] ?? array(), static fn($call) => 'uniblocks-helper-' . $name === $call[0]))[0] ?? null;
$base   = UNIBLOCKS_URL . 'assets/helpers/';
check('e2 assets: HELPERS names the ten helpers and the helper each one needs', array('in-view' => array(), 'carousel' => array('in-view'), 'lightbox' => array(), 'library' => array(), 'dialog' => array(), 'link' => array(), 'motion' => array('in-view'), 'tooltip' => array(), 'sticky' => array(), 'visibility' => array()) === Assets::HELPERS);
check('e2 assets: every helper with a file is registered as uniblocks-helper-<name>, scripts deferred in the footer', array('uniblocks-helper-in-view', $base . 'in-view.js', array(), (string) filemtime(UNIBLOCKS_PATH . 'assets/helpers/in-view.js'), array('in_footer' => true, 'strategy' => 'defer')) === $helper('wp_register_script', 'in-view') && null !== $helper('wp_register_script', 'lightbox') && null !== $helper('wp_register_script', 'library') && null !== $helper('wp_register_style', 'lightbox') && null === $helper('wp_register_style', 'library'));
check('e2 assets: the carousel helper depends on the in-view helper, its style on nothing', array('uniblocks-helper-in-view') === $helper('wp_register_script', 'carousel')[2] && array() === $helper('wp_register_style', 'carousel')[2]);
check('e2 assets: a helper handle can never equal a component handle', array() === array_intersect(array_map(array(Assets::class, 'handle'), array_keys(Registry::all())), array_map(static fn($name) => 'uniblocks-helper-' . $name, array_keys(Assets::HELPERS))));
check('e2 assets: the lightbox labels reach its script before it runs', in_array('uniblocks-helper-lightbox', array_column($registered['wp_add_inline_script'] ?? array(), 0), true) && 'before' === $registered['wp_add_inline_script'][0][2]);

// A component that names helpers and has no files of its own gets the helper handles; one with its own file keeps its own handle and depends on them.
$definitions = new ReflectionProperty(Registry::class, 'definitions');
$saved       = $definitions->getValue();
$fixture     = static fn(array $extra) => array('name' => 'e2-fixture', 'properties' => array()) + $extra;
$definitions->setValue(null, array('e2-fixture' => $fixture(array('helpers' => array('carousel', 'library', 'lightbox')))) + Registry::all());
$GLOBALS['uniblocks_calls'] = array();
check('e2 assets: handles() of a component without files gives its helper handles that have a file of the kind', array('uniblocks-helper-carousel', 'uniblocks-helper-library', 'uniblocks-helper-lightbox') === Assets::handles('e2-fixture', 'script') && array('uniblocks-helper-carousel', 'uniblocks-helper-lightbox') === Assets::handles('e2-fixture', 'style'));
check('e2 assets: enqueue() of such a component enqueues the helper handles', array('wp_enqueue_style' => array(array('uniblocks-helper-carousel'), array('uniblocks-helper-lightbox')), 'wp_enqueue_script' => array(array('uniblocks-helper-carousel'), array('uniblocks-helper-library'), array('uniblocks-helper-lightbox'))) === (static function () {
	Assets::enqueue('e2-fixture');
	return $GLOBALS['uniblocks_calls'];
})());
$definitions->setValue(null, array('e2-cycle-a' => $fixture(array('name' => 'e2-cycle-a', 'requires' => array('e2-cycle-b'))), 'e2-cycle-b' => $fixture(array('name' => 'e2-cycle-b', 'requires' => array('e2-cycle-a')))) + Registry::all());
check('e2 assets: handles() ends for components that require each other', array() === Assets::handles('e2-cycle-a', 'script') && array() === Assets::handles('e2-cycle-b', 'style'));
$definitions->setValue(null, $saved);
check('e2 assets: handles() is unchanged for a component with no helpers and no files', array() === Assets::handles('e2-fixture', 'script'));

// Html: gallery and library.
$GLOBALS['uniblocks_attachment_image'] = '';
$markup = Html::gallery(array(array('id' => 0, 'url' => 'https://example.test/a.jpg', 'alt' => 'A "quoted" cat'), array('id' => 0, 'url' => '', 'alt' => ''), array('id' => 0, 'url' => 'javascript:alert(1)', 'alt' => 'x')), 'pets');
check('e2 html: gallery() prints one lightbox link per image with an address, with group and caption escaped', 1 === substr_count($markup, '<a ') && str_contains($markup, 'href="https://example.test/a.jpg"') && str_contains($markup, 'data-uniblocks-lightbox="pets"') && str_contains($markup, 'data-uniblocks-caption="A &quot;quoted&quot; cat"') && str_contains($markup, '<img '));
check('e2 html: gallery() of an empty list is empty and an empty group becomes gallery', '' === Html::gallery(array()) && str_contains(Html::gallery(array(array('id' => 0, 'url' => 'https://example.test/a.jpg')), ''), 'data-uniblocks-lightbox="gallery"'));
check('e2 html: library() prints nothing for a library that is not registered (none ships in E2)', array() === Assets::LIBRARIES && '' === Html::library('lottie') && '' === Assets::library_url('lottie') && '' === Html::library(''));
