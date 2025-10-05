<?php
/**
 * Page layouts: shipped layouts list their components, a layout that sets a banned or unknown value is rejected,
 * and the normalized sections keep only the values a layout sets.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Schema;

require_once __DIR__ . '/stand-ins/attachments.php';
require_once __DIR__ . '/stand-ins/http.php';

$item = static fn(string $component, array $values): array => array('component' => $component, 'values' => $values);
$doc  = static fn(array $items): array => array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => array($items))));

require_once __DIR__ . '/stand-ins/layouts.php';

$GLOBALS['uniblocks_calls'] = array();
check('layouts: the plugin ships no layout file, so all() is empty and logs nothing', array() === Layouts::all() && empty($GLOBALS['uniblocks_calls']['_doing_it_wrong']));
uniblocks_shipped(array(
	'zz-cta'   => array('name' => 'zz-cta', 'title' => 'With a call to action', 'sections' => array(array('columns' => array(array($item('hero-header', array('title' => 'Hi')), $item('call-to-action', array())))))),
	'zz-plain' => array('name' => 'zz-plain', 'title' => 'Plain', 'sections' => array(array('columns' => array(array($item('heading', array('text' => 'Hi'))))))),
));
$shipped = Layouts::all();
check('layouts: every layout lists the components it uses', array('hero-header', 'call-to-action') === $shipped['zz-cta']['components'] && array('heading') === $shipped['zz-plain']['components']);

check('layouts: a valid document has no error', '' === Layouts::error($doc(array($item('heading', array('text' => 'Hi')))), 'zz-layout'));
check('layouts: the name must match the file name', '' !== Layouts::error($doc(array($item('heading', array('text' => 'Hi')))), 'other'));
check('layouts: an unknown component is rejected', str_contains(Layouts::error($doc(array($item('zz-missing', array()))), 'zz-layout'), 'unknown component'));
check('layouts: a banned type (image) is rejected', str_contains(Layouts::error($doc(array($item('hero-header', array('image' => array('url' => 'x'))))), 'zz-layout'), 'image'));
check('layouts: an unknown property is rejected', str_contains(Layouts::error($doc(array($item('heading', array('zzNope' => 'x')))), 'zz-layout'), 'zzNope'));
$row  = static fn(array $columns): array => array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => $columns)));
$hi   = array($item('heading', array('text' => 'Hi')));
check('layouts: a section holds 1 to Layouts::MAX_COLUMNS = 6 columns, five and six pass', 6 === (defined(Layouts::class . '::MAX_COLUMNS') ? Layouts::MAX_COLUMNS : null) && '' === Layouts::error($row(array_fill(0, 5, $hi)), 'zz-layout') && '' === Layouts::error($row(array_fill(0, 6, $hi)), 'zz-layout'));
check('layouts: a section with seven columns or none is rejected with the limit', 'a section needs 1 to 6 columns' === Layouts::error($row(array_fill(0, 7, $hi)), 'zz-layout') && 'a section needs 1 to 6 columns' === Layouts::error($row(array()), 'zz-layout'));
check('layouts: six columns keep their widths, the others share the rest equally, and six widths of 20 add up to too much', array(25.0, 15.0, 15.0, 15.0, 15.0, 15.0) === Layouts::column_sizes(Layouts::sections($row(array_merge(array(array('width' => 25, 'items' => $hi)), array_fill(0, 5, $hi))), false)[0]) && str_contains(Layouts::error($row(array_fill(0, 6, array('width' => 20, 'items' => $hi))), 'zz-layout'), 'add up to 120'));

$sections = Layouts::sections($doc(array($item('heading', array('text' => 'Hi')))));
check('layouts: sections keep only the values a layout sets', array('text' => 'Hi') === $sections[0]['columns'][0][0]['values']);
check('layouts: sections name the component of each item', 'heading' === $sections[0]['columns'][0][0]['component']);

// Section backgrounds and plugin images.
$section = static fn(array $extra, array $items): array => array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array($extra + array('columns' => array($items))));
$heading = array($item('heading', array('text' => 'Hi')));
check('layouts: a section background color passes', '' === Layouts::error($section(array('background' => array('color' => '#f4f7fb')), $heading), 'zz-layout'));
check('layouts: a section background image under assets/layouts/ passes', '' === Layouts::error($section(array('background' => array('color' => '#F4F7FB', 'image' => 'assets/layouts/zz-test/hero.svg')), $heading), 'zz-layout'));
check('layouts: an invalid background color is rejected', str_contains(Layouts::error($section(array('background' => array('color' => 'red')), $heading), 'zz-layout'), 'hex color') && '' !== Layouts::error($section(array('background' => array('color' => '#fff')), $heading), 'zz-layout'));
check('layouts: a background image outside assets/layouts/ or missing is rejected', '' !== Layouts::error($section(array('background' => array('image' => 'https://x.test/a.svg')), $heading), 'zz-layout') && str_contains(Layouts::error($section(array('background' => array('image' => 'assets/layouts/zz-missing.svg')), $heading), 'zz-layout'), 'does not exist'));
check('layouts: a background with other keys or empty is rejected', '' !== Layouts::error($section(array('background' => array('video' => 'x')), $heading), 'zz-layout') && '' !== Layouts::error($section(array('background' => array()), $heading), 'zz-layout'));
check('layouts: a section gradient passes', '' === Layouts::error($section(array('background' => array('gradient' => array('from' => '#ffffff', 'to' => '#fcfcfc'))), $heading), 'zz-layout'));
check('layouts: a section overlay passes and keeps its plugin image path', '' === Layouts::error($section(array('background' => array('overlay' => array('image' => 'assets/layouts/zz-test/hero.svg', 'opacity' => 0.5))), $heading), 'zz-layout') && 'assets/layouts/zz-test/hero.svg' === Layouts::sections($section(array('background' => array('overlay' => array('image' => 'assets/layouts/zz-test/hero.svg'))), $heading))[0]['background']['overlay']['image']);
check('layouts: an image with a gradient is rejected', str_contains(Layouts::error($section(array('background' => array('image' => 'assets/layouts/zz-test/hero.svg', 'gradient' => array('from' => '#ffffff', 'to' => '#000000'))), $heading), 'zz-layout'), 'one base layer'));
check('layouts: a bad gradient or overlay value is rejected', array() === array_filter(array(
	array('gradient' => array('from' => 'white', 'to' => '#000000')), array('gradient' => array('from' => '#ffffff')),
	array('gradient' => array('from' => '#ffffff', 'to' => '#000000', 'angle' => 400)),
	array('overlay' => array()), array('overlay' => array('opacity' => 2)), array('overlay' => array('color' => 'red')),
	array('overlay' => array('color' => '#ffffff', 'position' => array('z' => 'top'))), array('overlay' => array('color' => '#ffffff', 'size' => 'fill')),
), static fn($bg) => !str_contains(Layouts::error($section(array('background' => $bg), $heading), 'zz-layout'), 'background')));
check('layouts: an image item with an assets/layouts/ path passes', '' === Layouts::error($doc(array($item('hero-header', array('image' => array('url' => 'assets/layouts/zz-test/hero.svg', 'alt' => 'Shield'))))), 'zz-layout'));
check('layouts: an image item with a non-assets path is rejected', str_contains(Layouts::error($doc(array($item('hero-header', array('image' => array('url' => 'https://x.test/a.jpg'))))), 'zz-layout'), 'assets/layouts/') && '' !== Layouts::error($doc(array($item('hero-header', array('image' => array('url' => 'assets/layouts/../placeholder.svg'))))), 'zz-layout'));
check('layouts: an image item with an id is rejected', '' !== Layouts::error($doc(array($item('hero-header', array('image' => array('id' => 5, 'url' => 'assets/layouts/zz-test/hero.svg'))))), 'zz-layout'));
check('layouts: a media-type item is still rejected', str_contains(Layouts::error($doc(array($item('video', array('file' => array('id' => 1, 'url' => 'https://x.test/a.mp4'))))), 'zz-layout'), 'cannot set "file"'));
check('layouts: a hex color on a component color property passes, a style color included', '' === Layouts::error($doc(array($item('hero-header', array('textColor' => '#1D1D1D', 'buttonColor' => '#1d1d1d', 'buttonTextColor' => '#ffffff')), $item('info-box', array('accentColor' => '#5ea977')))), 'zz-layout'));
check('layouts: an invalid color value is rejected', array() === array_filter(array('red', '#fff', '#1d1d1d80', 'var(--x)', '#1d1d1d;color:red', '1d1d1d', 5, array('#1d1d1d')), static fn($bad) => !str_contains(Layouts::error($doc(array($item('heading', array('textColor' => $bad)))), 'zz-layout'), 'not a hex color')));
check('layouts: a color set to empty is the property default and passes', '' === Layouts::error($doc(array($item('heading', array('textColor' => '')))), 'zz-layout'));
check('layouts: a hex color on a style number and a style number without presets are rejected', str_contains(Layouts::error($doc(array($item('heading', array('size' => '#1d1d1d')))), 'zz-layout'), 'cannot set "size"') && '' !== Layouts::error($doc(array($item('divider', array('weight' => 5)))), 'zz-layout') && '' !== Layouts::error($doc(array($item('button', array('radius' => 999)))), 'zz-layout'));
check('layouts: a style number passes only with a value from the property presets',
	'' === Layouts::error($doc(array($item('button', array('radius' => 24)))), 'zz-layout')
	&& str_contains(Layouts::error($doc(array($item('button', array('radius' => 25)))), 'zz-layout'), 'cannot set "radius"')
	&& '' !== Layouts::error($doc(array($item('button', array('radius' => '24')))), 'zz-layout')
	&& '' !== Layouts::error($doc(array($item('button', array('radius' => 24.5)))), 'zz-layout'));
check('layouts: sections() keep a color value', array('text' => 'Hi', 'textColor' => '#1d1d1d') === Layouts::sections($doc(array($item('heading', array('text' => 'Hi', 'textColor' => '#1d1d1d')))))[0]['columns'][0][0]['values']);

// Repeater fields: a row follows the rules of a top-level value.
$reviews = static fn(array $row) => array(array('component' => 'testimonial-carousel', 'values' => array('items' => array($row))));
check('layouts: an image inside a repeater item is imported like a top-level image', '' === Layouts::error($doc($reviews(array('photo' => array('url' => 'assets/layouts/zz-test/hero.svg', 'alt' => 'Logo')))), 'zz-layout') && str_contains(Layouts::error($doc($reviews(array('photo' => array('url' => 'https://x.test/a.svg')))), 'zz-layout'), 'assets/layouts/'));
check('layouts: an unknown field inside a repeater is rejected', str_contains(Layouts::error($doc($reviews(array('zzNope' => 'x'))), 'zz-layout'), 'zzNope'));
check('layouts: a banned type inside a repeater row is rejected', str_contains(Layouts::error($doc(array($item('video-playlist', array('items' => array(array('file' => array('id' => 1, 'url' => 'https://x.test/a.mp4'))))))), 'zz-layout'), 'cannot set "file"') && str_contains(Layouts::error($doc(array($item('sitemap', array('sections' => array(array('postType' => 'page')))))), 'zz-layout'), 'cannot set "postType"'));
check('layouts: a repeater image with an id is rejected like a top-level image', '' !== Layouts::error($doc($reviews(array('photo' => array('id' => 5, 'url' => 'assets/layouts/zz-test/hero.svg')))), 'zz-layout'));
check('layouts: a repeater value that is not a list and rows that are not objects are dropped without an error', '' === Layouts::error($doc(array($item('testimonial-carousel', array('items' => 'not-a-list')))), 'zz-layout') && '' === Layouts::error($doc(array($item('testimonial-carousel', array('items' => array('x', null, array('author' => 'Ann')))))), 'zz-layout'));
$repeated = Layouts::sections($doc($reviews(array('photo' => array('url' => 'assets/layouts/zz-test/hero.svg', 'alt' => 'Logo')))), false);
check('layouts: sections() without import keeps a plugin image inside a repeater item as its plugin URL with id 0', array('id' => 0, 'url' => UNIBLOCKS_URL . 'assets/layouts/zz-test/hero.svg', 'alt' => 'Logo') === $repeated[0]['columns'][0][0]['values']['items'][0]['photo']);

$plugin = Layouts::sections($section(array('background' => array('color' => '#f4f7fb', 'image' => 'assets/layouts/zz-test/hero.svg')), array($item('hero-header', array('image' => array('url' => 'assets/layouts/zz-test/hero.svg', 'alt' => 'Shield'))))), false);
check('layouts: sections() without import keeps a plugin image as its plugin URL with id 0', array('id' => 0, 'url' => UNIBLOCKS_URL . 'assets/layouts/zz-test/hero.svg', 'alt' => 'Shield') === $plugin[0]['columns'][0][0]['values']['image'] && array('image' => array('id' => 0, 'url' => UNIBLOCKS_URL . 'assets/layouts/zz-test/hero.svg'), 'color' => '#f4f7fb') === $plugin[0]['background']);
$options = $GLOBALS['uniblocks_options'];
$GLOBALS['uniblocks_options'][\Uniblocks\Engine\Attachments::OPTION] = array('assets/layouts/zz-test/hero.svg' => 42);
$GLOBALS['uniblocks_attachment_url'] = 'https://example.test/wp-content/uploads/hero.svg';
check('layouts: an imported plugin image resolves to its attachment id and URL', array('id' => 42, 'url' => 'https://example.test/wp-content/uploads/hero.svg') === \Uniblocks\Engine\Attachments::asset('assets/layouts/zz-test/hero.svg', false) && 42 === Layouts::sections($section(array('background' => array('image' => 'assets/layouts/zz-test/hero.svg')), $heading))[0]['background']['image']['id'] && 42 === Layouts::sections($doc($reviews(array('photo' => array('url' => 'assets/layouts/zz-test/hero.svg')))))[0]['columns'][0][0]['values']['items'][0]['photo']['id']);
$GLOBALS['uniblocks_attachment_url'] = '';
$GLOBALS['uniblocks_options'] = $options;

// The default base is the templates bucket; a site without a catalog sets the filter to ''.
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => ''));

// Pack assets: a layout image may also be an asset of the remote pack, an https URL under the base of the filter `uniblocks_catalog_base`.
$pack  = 'https://pack.test/t2/assets/ab/' . str_repeat('c', 40) . '.webp';
$asset = static fn(string $char, string $ext): string => 'https://pack.test/t2/assets/0f/' . str_repeat($char, 40) . '.' . $ext;
check('layouts: without a catalog base no pack URL is a layout asset', '' === Layouts::catalog_base() && array() === Layouts::asset_hosts() && !Layouts::asset_url($pack));
$hooks      = $GLOBALS['uniblocks_hooks'];
$transients = $GLOBALS['uniblocks_transients'] ?? array();
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => 'https://pack.test/t2'));
check('layouts: catalog_base() is the filter value with a trailing slash, asset_hosts() the host of the base', 'https://pack.test/t2/' === Layouts::catalog_base() && array('pack.test') === Layouts::asset_hosts());
check('layouts: a pack URL is an https image under assets/<2 hex>/<40 hex>.<ext> on a catalog host and under the base path', Layouts::asset_url($pack) && array('svg', 'png', 'jpg', 'jpeg', 'webp', 'gif') === array_values(array_filter(array('svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'php', 'js', 'svgz', 'webp2'), static fn(string $ext): bool => Layouts::asset_url($asset('b', $ext)))) && Layouts::asset_url('https://PACK.TEST/t2/assets/0f/' . str_repeat('b', 40) . '.svg'));
check('layouts: a foreign host, http, a port, a login, a query, a hash of another length, another folder, an upper-case hash or extension and an assets/layouts/ path are not pack URLs', array() === array_filter(array(
	'https://evil.test/t2/assets/ab/' . str_repeat('c', 40) . '.webp', 'http://pack.test/t2/assets/ab/' . str_repeat('c', 40) . '.webp', 'https://pack.test:8443/t2/assets/ab/' . str_repeat('c', 40) . '.webp',
	'https://user@pack.test/t2/assets/ab/' . str_repeat('c', 40) . '.webp', $pack . '?v=1', 'https://pack.test/t2/assets/ab/' . str_repeat('c', 39) . '.webp', 'https://pack.test/t2/assets/ab/' . str_repeat('c', 41) . '.webp',
	'https://pack.test/t2/assets/a/' . str_repeat('c', 40) . '.webp', 'https://pack.test/t2/assets/ab/' . str_repeat('C', 40) . '.webp',
	'https://pack.test/t2/layouts/ab/' . str_repeat('c', 40) . '.webp', 'https://pack.test/assets/ab/' . str_repeat('c', 40) . '.webp', 'https://pack.test/t2/../t2/assets/ab/' . str_repeat('c', 40) . '.webp',
	'https://pack.test/t2/assets/ab/' . str_repeat('c', 40) . '.WEBP', 'assets/layouts/zz-test/hero.svg', '',
), array(Layouts::class, 'asset_url')));
$pack_item = $item('hero-header', array('image' => array('url' => $pack, 'alt' => '')));
check('layouts: an item image, a section background image and an overlay image may be a pack URL', '' === Layouts::error($doc(array($pack_item)), 'zz-layout') && '' === Layouts::error($section(array('background' => array('image' => $pack)), $heading), 'zz-layout') && '' === Layouts::error($section(array('background' => array('overlay' => array('image' => $pack))), $heading), 'zz-layout'));
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => 'https://other.test/v1/'));
$rejected = Layouts::error($doc(array($pack_item)), 'zz-layout');
check('layouts: the same URL is rejected when the catalog base names another host', str_contains($rejected, 'assets/layouts/') && str_contains($rejected, 'pack URL') && str_contains(Layouts::error($section(array('background' => array('overlay' => array('image' => $pack))), $heading), 'zz-layout'), 'overlay image is invalid') && '' !== Layouts::error($section(array('background' => array('image' => $pack)), $heading), 'zz-layout'));
$GLOBALS['uniblocks_hooks']['uniblocks_asset_hosts'] = array(10 => array(static fn() => array('Pack.test', 'cdn.test', '')));
check('layouts: a host named by the filter uniblocks_asset_hosts serves the base path too; asset_hosts() lists the host of the base first, in lower case and without empties', array('other.test', 'pack.test', 'cdn.test') === Layouts::asset_hosts() && Layouts::asset_url('https://pack.test/v1/assets/ab/' . str_repeat('c', 40) . '.webp') && !Layouts::asset_url($pack) && '' === Layouts::error($doc(array($item('hero-header', array('image' => array('url' => 'https://pack.test/v1/assets/ab/' . str_repeat('c', 40) . '.webp', 'alt' => ''))))), 'zz-layout'));
$GLOBALS['uniblocks_hooks'] = $hooks;

// sections(): a pack image is imported like a plugin image, each asset once; an overlay image keeps its URL, and without import every image does.
$code = 200;
$body = "\x89PNG\r\n\x1a\n" . str_repeat("\0", 32);
$GLOBALS['uniblocks_hooks'] = $hooks + array(
	'uniblocks_catalog_base' => array(10 => array(static fn() => 'https://pack.test/t2')),
	'pre_http_request'          => array(10 => array(static function ($preempt, $args, $url) use (&$code, &$body) { return array('response' => array('code' => $code), 'body' => $body); })),
);
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => 'https://pack.test/t2'));
$GLOBALS['uniblocks_attachment_url'] = 'https://example.test/uploads/pack.webp';
$asked    = count($GLOBALS['uniblocks_calls']['wp_safe_remote_get'] ?? array());
$options  = $GLOBALS['uniblocks_options'];
$imported = Layouts::sections($section(array('background' => array('image' => $pack, 'overlay' => array('image' => $pack))), array($pack_item, $item('logo-grid', array('logos' => array(array('title' => 'Acme', 'image' => array('url' => $pack, 'alt' => 'Acme'))))))));
$id       = $imported[0]['columns'][0][0]['values']['image']['id'];
check('layouts: sections() imports a pack image of an item, of a repeater row and of a section background as one attachment each request once, and keeps an overlay image as its URL', 0 < $id && array('id' => $id, 'url' => 'https://example.test/uploads/pack.webp', 'alt' => '') === $imported[0]['columns'][0][0]['values']['image'] && array('id' => $id, 'url' => 'https://example.test/uploads/pack.webp', 'alt' => 'Acme') === $imported[0]['columns'][0][1]['values']['logos'][0]['image'] && array('id' => $id, 'url' => 'https://example.test/uploads/pack.webp') === $imported[0]['background']['image'] && $pack === $imported[0]['background']['overlay']['image'] && $asked + 1 === count($GLOBALS['uniblocks_calls']['wp_safe_remote_get']));
$kept = Layouts::sections($doc(array($pack_item)), false);
check('layouts: sections() without import keeps a pack image as its URL with id 0 and requests nothing', array('id' => 0, 'url' => $pack, 'alt' => '') === $kept[0]['columns'][0][0]['values']['image'] && $asked + 1 === count($GLOBALS['uniblocks_calls']['wp_safe_remote_get']));
$code    = 404;
$unlucky = 'https://pack.test/t2/assets/ab/' . str_repeat('f', 40) . '.png';
$failed  = Layouts::sections($doc(array($item('hero-header', array('image' => array('url' => $unlucky, 'alt' => 'Down'))))));
check('layouts: a pack image that cannot be imported stays its URL with id 0', array('id' => 0, 'url' => $unlucky, 'alt' => 'Down') === $failed[0]['columns'][0][0]['values']['image']);
$GLOBALS['uniblocks_options']        = $options;
$GLOBALS['uniblocks_hooks']          = $hooks;
$GLOBALS['uniblocks_transients']     = $transients;
$GLOBALS['uniblocks_attachment_url'] = '';

// Section width and padding.
check('layouts: a section width boxed, full or wide passes, any other width is rejected', '' === Layouts::error($section(array('width' => 'boxed'), $heading), 'zz-layout') && '' === Layouts::error($section(array('width' => 'full'), $heading), 'zz-layout') && '' === Layouts::error($section(array('width' => 'wide'), $heading), 'zz-layout') && str_contains(Layouts::error($section(array('width' => 'Wide'), $heading), 'zz-layout'), 'not one of "boxed", "full", "wide"') && '' !== Layouts::error($section(array('width' => true), $heading), 'zz-layout') && '' !== Layouts::error($section(array('width' => 1220), $heading), 'zz-layout'));
check('layouts: a section padding of preset px values passes, top and/or bottom', '' === Layouts::error($section(array('padding' => array('top' => 120, 'bottom' => 60)), $heading), 'zz-layout') && '' === Layouts::error($section(array('padding' => array('bottom' => 0)), $heading), 'zz-layout') && '' === Layouts::error($section(array('padding' => array('top' => 180)), $heading), 'zz-layout'));
check('layouts: a padding outside the preset list, not an integer, with other keys or empty is rejected', str_contains(Layouts::error($section(array('padding' => array('top' => 10)), $heading), 'zz-layout'), 'not one of 0, 16, 20, 24, 30, 40, 50, 60, 70, 80, 100, 120, 160, 180') && '' !== Layouts::error($section(array('padding' => array('top' => '60')), $heading), 'zz-layout') && '' !== Layouts::error($section(array('padding' => array('top' => 60.0)), $heading), 'zz-layout') && '' !== Layouts::error($section(array('padding' => array('left' => 20)), $heading), 'zz-layout') && '' !== Layouts::error($section(array('padding' => array()), $heading), 'zz-layout') && '' !== Layouts::error($section(array('padding' => 60), $heading), 'zz-layout'));
check('layouts: an unknown section key is rejected', str_contains(Layouts::error($section(array('paddings' => array('top' => 60)), $heading), 'zz-layout'), 'no option "paddings"'));
$styled = $section(array('width' => 'full', 'padding' => array('bottom' => 40, 'top' => 120), 'background' => array('color' => '#f4f7fb')), $heading);
check('layouts: sections() carries the width and the padding of a section', array('width' => 'full', 'padding' => array('bottom' => 40, 'top' => 120), 'background' => array('color' => '#f4f7fb')) === array_diff_key(Layouts::sections($styled)[0], array('columns' => 0)) && !isset(Layouts::sections($section(array(), $heading))[0]['width']));
check('layouts: a stored page section cannot set a width or padding', str_contains(Layouts::page_error(array(array('id' => '0', 'width' => 'full', 'columns' => array($heading))), 'gutenberg', array(array('id' => '0', 'columns' => array()))), 'keeps its own width') && str_contains(Layouts::page_error(array(array('id' => '0', 'padding' => array('top' => 60), 'columns' => array($heading))), 'gutenberg', array(array('id' => '0', 'columns' => array()))), 'keeps its own padding') && '' === Layouts::page_error(array(array('width' => 'full', 'padding' => array('top' => 60), 'columns' => array($heading))), 'gutenberg'));

// A section width may be an object of a wide section's content size and side padding from the engine presets.
$object = array('width' => array('type' => 'wide', 'size' => 1280, 'side' => 30));
check('layouts: a wide section width object with a preset size and side passes, the type and both values optional', '' === Layouts::error($section($object, $heading), 'zz-layout') && '' === Layouts::error($section(array('width' => array('type' => 'wide')), $heading), 'zz-layout') && array(1180, 1220, 1280, 1440) === Layouts::WIDE_SIZES && array(17, 20, 24, 30, 40) === Layouts::SIDES);
check('layouts: a width object with a size or side outside the presets, another type, an unknown key or no type is rejected', str_contains(Layouts::error($section(array('width' => array('type' => 'wide', 'size' => 1000)), $heading), 'zz-layout'), 'not one of 1180, 1220, 1280, 1440') && str_contains(Layouts::error($section(array('width' => array('type' => 'wide', 'side' => 25)), $heading), 'zz-layout'), 'not one of 17, 20, 24, 30, 40') && str_contains(Layouts::error($section(array('width' => array('type' => 'boxed')), $heading), 'zz-layout'), 'not "wide"') && str_contains(Layouts::error($section(array('width' => array('type' => 'wide', 'padding' => 30)), $heading), 'zz-layout'), 'has no option "padding"') && '' !== Layouts::error($section(array('width' => array()), $heading), 'zz-layout') && '' !== Layouts::error($section(array('width' => array('size' => 1280)), $heading), 'zz-layout'));
check('layouts: width() resolves the string form, an absent width and the object form to type, size and side, the defaults 1220 and 20', array('type' => 'wide', 'size' => 1220, 'side' => 20) === Layouts::width(array('width' => 'wide')) && array('type' => 'full', 'size' => 1220, 'side' => 20) === Layouts::width(array()) && array('type' => 'boxed', 'size' => 1220, 'side' => 20) === Layouts::width(array('width' => 'boxed')) && array('type' => 'wide', 'size' => 1280, 'side' => 30) === Layouts::width($object) && array('type' => 'wide', 'size' => 1440, 'side' => 40) === Layouts::width(array('width' => array('type' => 'wide', 'size' => 1440, 'side' => 40))) && array('type' => 'wide', 'size' => 1220, 'side' => 20) === Layouts::width(array('width' => array('type' => 'wide'))));
check('layouts: sections() carries a width object unchanged', $object === array_diff_key(Layouts::sections($section($object, $heading))[0], array('columns' => 0)));

// Section gap.
check('layouts: a section gap of row and/or column px passes', '' === Layouts::error($section(array('gap' => array('row' => 100, 'column' => 100)), $heading), 'zz-layout') && '' === Layouts::error($section(array('gap' => array('column' => 24)), $heading), 'zz-layout') && '' === Layouts::error($section(array('gap' => array('row' => 0)), $heading), 'zz-layout'));
check('layouts: a gap outside 0-200, with other keys, empty, or a non-int is rejected', str_contains(Layouts::error($section(array('gap' => array('row' => 201)), $heading), 'zz-layout'), 'gap') && '' !== Layouts::error($section(array('gap' => array('top' => 20)), $heading), 'zz-layout') && '' !== Layouts::error($section(array('gap' => array()), $heading), 'zz-layout') && '' !== Layouts::error($section(array('gap' => 20), $heading), 'zz-layout') && '' !== Layouts::error($section(array('gap' => array('row' => '20')), $heading), 'zz-layout'));
check('layouts: sections() carries the gap', array('gap' => array('row' => 100, 'column' => 100)) === array_diff_key(Layouts::sections($section(array('gap' => array('row' => 100, 'column' => 100)), $heading))[0], array('columns' => 0)));
check('layouts: a stored section cannot set a gap', str_contains(Layouts::page_error(array(array('id' => '0', 'gap' => array('row' => 20), 'columns' => array($heading))), 'gutenberg', array(array('id' => '0', 'columns' => array()))), 'keeps its own gap'));

// Section stack: its columns side by side (`row`, the default) or one below the other (`stack`), per breakpoint.
$stacked = static fn($stack) => Layouts::sections($section(array('stack' => $stack), $heading))[0];
check('layouts: a section stack of row or stack, scalar or per breakpoint, passes', array('row', 'stack') === (defined(Layouts::class . '::STACKS') ? Layouts::STACKS : null) && '' === Layouts::error($section(array('stack' => 'stack'), $heading), 'zz-layout') && '' === Layouts::error($section(array('stack' => 'row'), $heading), 'zz-layout') && '' === Layouts::error($section(array('stack' => array('tablet' => 'stack')), $heading), 'zz-layout') && '' === Layouts::error($section(array('stack' => array('base' => 'row', 'tablet' => 'stack', 'mobile' => 'row')), $heading), 'zz-layout'));
check('layouts: a stack other than row or stack, an empty or unknown breakpoint object is rejected with the allowed values', 'the section stack "column" is not one of "row", "stack"' === Layouts::error($section(array('stack' => 'column'), $heading), 'zz-layout') && 'the section stack true is not one of "row", "stack"' === Layouts::error($section(array('stack' => array('mobile' => true)), $heading), 'zz-layout') && str_contains(Layouts::error($section(array('stack' => array()), $heading), 'zz-layout'), 'at least one of base, tablet or mobile') && str_contains(Layouts::error($section(array('stack' => array('desktop' => 'stack')), $heading), 'zz-layout'), 'at least one of base, tablet or mobile'));
check('layouts: sections() keeps the base stack (row when only breakpoints are set) and only the breakpoints that change', array('stack' => 'stack') === array_diff_key($stacked('stack'), array('columns' => 0)) && array('stack' => 'row', 'responsive' => array('stack' => array('tablet' => 'stack'))) === array_diff_key($stacked(array('tablet' => 'stack', 'mobile' => 'stack')), array('columns' => 0)) && array('stack' => 'row') === array_diff_key($stacked(array('tablet' => 'row')), array('columns' => 0)) && array('stack' => 'row', 'responsive' => array('stack' => array('tablet' => 'stack', 'mobile' => 'row'))) === array_diff_key($stacked(array('base' => 'row', 'tablet' => 'stack', 'mobile' => 'row')), array('columns' => 0)));
check('layouts: a section without a stack has no stack key', !array_key_exists('stack', Layouts::sections($section(array(), $heading))[0]));
check('layouts: a stored section cannot set a stack', str_contains(Layouts::page_error(array(array('id' => '0', 'stack' => 'stack', 'columns' => array($heading))), 'gutenberg', array(array('id' => '0', 'columns' => array()))), 'keeps its own stack'));
check('layouts: section_at() lays the stack of each breakpoint over the base, a missing one inheriting the one above', 'stack' === (\Uniblocks\Engine\Responsive::section_at($stacked(array('tablet' => 'stack')), 'mobile')['stack'] ?? null) && 'row' === (\Uniblocks\Engine\Responsive::section_at($stacked(array('mobile' => 'stack')), 'tablet')['stack'] ?? null));
// Section min height and vertical alignment (K5): a whole px from 0 to MIN_HEIGHT, per breakpoint; top, center or bottom.
check('layouts: a min height (scalar or per breakpoint) and a vertical alignment pass, out of range, not whole, unknown or on a stored section they are rejected', '' === Layouts::error($section(array('minHeight' => array('base' => 1102, 'tablet' => 901, 'mobile' => 774), 'verticalAlign' => 'center'), $heading), 'zz-layout') && str_contains(Layouts::error($section(array('minHeight' => 2001), $heading), 'zz-layout'), 'from 0 to 2000') && str_contains(Layouts::error($section(array('minHeight' => 10.5), $heading), 'zz-layout'), 'min height') && 'the section vertical alignment "middle" is not one of "top", "center", "bottom"' === Layouts::error($section(array('verticalAlign' => 'middle'), $heading), 'zz-layout') && str_contains(Layouts::page_error(array(array('id' => '0', 'minHeight' => 600, 'columns' => array($heading))), 'gutenberg', array(array('id' => '0', 'columns' => array()))), 'keeps its own minHeight'));
check('layouts: sections() keeps the base min height and its changing breakpoints as responsive.min, and the vertical alignment', array('minHeight' => 1102, 'verticalAlign' => 'bottom', 'responsive' => array('min' => array('tablet' => 901, 'mobile' => 774))) === array_diff_key(Layouts::sections($section(array('minHeight' => array('base' => 1102, 'tablet' => 901, 'mobile' => 774), 'verticalAlign' => 'bottom'), $heading))[0], array('columns' => 0)) && array('responsive' => array('min' => array('mobile' => 500))) === array_diff_key(Layouts::sections($section(array('minHeight' => array('mobile' => 500)), $heading))[0], array('columns' => 0)) && 901 === \Uniblocks\Engine\Responsive::section_at(Layouts::sections($section(array('minHeight' => array('base' => 1102, 'tablet' => 901)), $heading))[0], 'mobile')['minHeight']);
check('layouts: the new padding values pass', '' === Layouts::error($section(array('padding' => array('top' => 16, 'bottom' => 30)), $heading), 'zz-layout') && '' === Layouts::error($section(array('padding' => array('top' => 70)), $heading), 'zz-layout') && '' === Layouts::error($section(array('padding' => array('top' => 50)), $heading), 'zz-layout') && '' === Layouts::error($section(array('padding' => array('top' => 24)), $heading), 'zz-layout'));

// Slot components with children.
$slot  = static fn(array $children, array $values = array('arrows' => true)): array => array('component' => 'content-carousel', 'values' => $values, 'children' => $children);
$quote = $item('testimonial', array('quote' => '<p>Great</p>', 'author' => 'Ann', 'rating' => 5));
check('layouts: a slot item with children passes', '' === Layouts::error($doc(array($slot(array($quote, $quote)))), 'zz-layout'));
check('layouts: a slot item without children or with none is rejected', str_contains(Layouts::error($doc(array($item('content-carousel', array()))), 'zz-layout'), 'needs "children"') && '' !== Layouts::error($doc(array($slot(array()))), 'zz-layout') && '' !== Layouts::error($doc(array($slot(array_fill(0, 13, $quote)))), 'zz-layout'));
check('layouts: children on a non-slot component are rejected', str_contains(Layouts::error($doc(array($item('heading', array('text' => 'Hi')) + array('children' => array($quote)))), 'zz-layout'), 'not a slot component'));
check('layouts: a slot or query child is rejected', str_contains(Layouts::error($doc(array($slot(array($slot(array($quote)))))), 'zz-layout'), 'cannot be a child') && '' !== Layouts::error($doc(array($slot(array($item('post-carousel', array()))))), 'zz-layout'));
check('layouts: a child with a banned type, style number, invalid color or unknown component is rejected, a hex color passes', str_contains(Layouts::error($doc(array($slot(array($item('testimonial', array('photoSize' => 80)))))), 'zz-layout'), 'photoSize') && str_contains(Layouts::error($doc(array($slot(array($item('testimonial', array('starColor' => 'gold')))))), 'zz-layout'), 'starColor') && '' === Layouts::error($doc(array($slot(array($item('testimonial', array('starColor' => '#ffcc00')))))), 'zz-layout') && '' !== Layouts::error($doc(array($slot(array($item('zz-missing', array()))))), 'zz-layout'));
$nested = Layouts::sections($doc(array($slot(array($quote)))));
check('layouts: sections normalize the children of a slot item', array('component' => 'content-carousel', 'values' => array('arrows' => true), 'children' => array(array('component' => 'testimonial', 'values' => array('quote' => '<p>Great</p>', 'author' => 'Ann', 'rating' => 5)))) === $nested[0]['columns'][0][0]);


// A builder that cannot store child elements (filter uniblocks_layout_slots false) gets no layout with a slot item.
$cache  = new ReflectionProperty(Layouts::class, 'layouts');
$saved  = $cache->getValue();
$hooks  = $GLOBALS['uniblocks_hooks'];
$slots  = true;
$cache->setValue(null, $saved + array('zz-slot' => $doc(array($slot(array($quote)))) + array('components' => array('content-carousel', 'testimonial'))));
add_filter('uniblocks_layout_slots', static function ($value, $slug) use (&$slots) { return 'elementor' === $slug ? $slots : $value; }, 10, 2);
$slots = false;
$off   = Layouts::for_builder('elementor');
check('layouts: without slot support for_builder drops a layout with a slot item and keeps one without, other builders keep both', !isset($off['zz-slot']) && isset($off['zz-plain']) && isset(Layouts::for_builder('gutenberg')['zz-slot']) && !isset(Layouts::writable('elementor')['content-carousel']));
$slots = true;
check('layouts: with slot support for_builder keeps a layout with a slot item and one without', isset(Layouts::for_builder('elementor')['zz-slot']) && isset(Layouts::for_builder('elementor')['zz-plain']));
$cache->setValue(null, $saved);
$GLOBALS['uniblocks_hooks'] = $hooks;


// Responsive values: a top-level style number and the section sides take {"base"?, "tablet"?, "mobile"?}; the base stays the value.
$hero_item = static fn(array $values): array => array('component' => 'hero-header', 'values' => $values);
check('responsive: a number object with a preset per breakpoint is a valid layout', '' === Layouts::error($doc(array($hero_item(array('titleSize' => array('base' => 64, 'tablet' => 52, 'mobile' => 40))))), 'zz-layout'));
check('responsive: an object with only a mobile value is valid (the base is the default)', '' === Layouts::error($doc(array($hero_item(array('titleSize' => array('mobile' => 40))))), 'zz-layout'));
check('responsive: an empty object is rejected', '' !== Layouts::error($doc(array($hero_item(array('titleSize' => array())))), 'zz-layout'));
check('responsive: an unknown breakpoint is rejected', '' !== Layouts::error($doc(array($hero_item(array('titleSize' => array('desktop' => 64))))), 'zz-layout'));
check('responsive: a breakpoint value that is not a preset is rejected', '' !== Layouts::error($doc(array($hero_item(array('titleSize' => array('mobile' => 33))))), 'zz-layout'));
check('responsive: a select cannot take an object', '' !== Layouts::error($doc(array($hero_item(array('iconPosition' => array('mobile' => 'after'))))), 'zz-layout'));
$layout_of = static fn(array $section): array => array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array($section));
$side_item = array('component' => 'heading', 'values' => array('text' => 'Hi'));
check('responsive: a section side takes an object of breakpoints, each a valid step', '' === Layouts::error($layout_of(array('padding' => array('top' => array('base' => 120, 'mobile' => 60), 'bottom' => 120), 'gap' => array('row' => array('base' => 40, 'mobile' => 24)), 'width' => array('type' => 'wide', 'side' => array('base' => 40, 'mobile' => 20)), 'columns' => array(array($side_item)))), 'zz-layout'));
check('responsive: a section side breakpoint outside its steps is rejected', '' !== Layouts::error($layout_of(array('padding' => array('top' => array('mobile' => 33)), 'columns' => array(array($side_item)))), 'zz-layout'));
$title_item = $hero_item(array('titleSize' => array('base' => 64, 'tablet' => 52, 'mobile' => 40)));
$split = Layouts::sections(array('sections' => array(array('columns' => array(array($title_item))))));
check('responsive: sections() keeps the base as the value and the breakpoints beside it', 64 === $split[0]['columns'][0][0]['values']['titleSize'] && array('tablet' => 52, 'mobile' => 40) === $split[0]['columns'][0][0]['responsive']['titleSize']);
$scalar_item = $hero_item(array('titleSize' => 52));
$scalar = Layouts::sections(array('sections' => array(array('columns' => array(array($scalar_item))))));
check('responsive: a scalar item has no responsive key', !isset($scalar[0]['columns'][0][0]['responsive']));
$side_out = Layouts::sections($layout_of(array('padding' => array('top' => array('base' => 120, 'mobile' => 60), 'bottom' => 120), 'width' => array('type' => 'wide', 'side' => array('base' => 40, 'mobile' => 20)), 'gap' => array('row' => array('base' => 40, 'mobile' => 24)), 'columns' => array(array($side_item)))));
$section_out = $side_out['sections'][0] ?? $side_out[0];
check('responsive: a section keeps the base padding, gap and side and the mobile values beside them', array('top' => 120, 'bottom' => 120) === $section_out['padding'] && array('type' => 'wide', 'size' => 1220, 'side' => 40) === Layouts::width($section_out) && array('padding' => array('mobile' => array('top' => 60)), 'gap' => array('mobile' => array('row' => 24)), 'side' => array('mobile' => 20)) === $section_out['responsive']);
check('responsive: a breakpoint equal to the one above is not stored, the cascade keeps its value', array('tablet' => 52) === Schema::responsive(array('type' => 'number', 'presets' => array(40, 52, 64), 'cssVar' => '--x', 'default' => 64), array('base' => 64, 'tablet' => 52, 'mobile' => 52)));
check('responsive: a breakpoint equal to the base but not the one above is kept', array('tablet' => 52, 'mobile' => 64) === Schema::responsive(array('type' => 'number', 'presets' => array(40, 52, 64), 'cssVar' => '--x', 'default' => 64), array('base' => 64, 'tablet' => 52, 'mobile' => 64)));
check('responsive: Schema::responsive of a scalar is null', null === Schema::responsive(array('type' => 'number', 'cssVar' => '--x'), 52));

// Fix pass: a forwarded number (F1), an object on a property that is not a number (F5), the wording of an empty object (F9).
$forwarded = array('buttonsGap', 'buttonPaddingY', 'buttonPaddingX', 'buttonBorderWidth', 'buttonBorderOpacity');
check('responsive: the hero marks the numbers it passes on to its button group as forwarded', $forwarded === array_keys(array_filter(\Uniblocks\Engine\Registry::get('hero-header')['properties'], static fn($prop) => !empty($prop['forwarded']))));
check('responsive: a number the component passes on to a child cannot be responsive, each forwarded one rejected', '"hero-header" cannot set "buttonsGap" responsively: the value cannot be responsive because the component passes it on to a child component' === Layouts::error($doc(array($hero_item(array('buttonsGap' => array('base' => 16, 'mobile' => 8))))), 'zz-layout') && !array_filter($forwarded, static fn($key) => !str_contains(Layouts::error($doc(array($hero_item(array($key => array('base' => 1))))), 'zz-layout'), 'passes it on')));
check('responsive: a text, richtext or icon object of breakpoints is rejected, only a number may have breakpoints', '"hero-header" cannot set "title" responsively: only a number may have breakpoints' === Layouts::error($doc(array($hero_item(array('title' => array('base' => 'A', 'mobile' => 'B'))))), 'zz-layout') && str_contains(Layouts::error($doc(array($hero_item(array('subtitle' => array('mobile' => '<p>B</p>'))))), 'zz-layout'), 'only a number may have breakpoints') && str_contains(Layouts::error($doc(array($hero_item(array('buttonIcon' => array('base' => 'heart'))))), 'zz-layout'), 'only a number may have breakpoints'));
check('responsive: an empty or unknown breakpoint object needs at least one of base, tablet or mobile, a number and a section side alike', str_contains(Layouts::error($doc(array($hero_item(array('titleSize' => array())))), 'zz-layout'), 'at least one of base, tablet or mobile') && str_contains(Layouts::error($layout_of(array('padding' => array('top' => array('desktop' => 60)), 'columns' => array(array($side_item)))), 'zz-layout'), 'at least one of base, tablet or mobile') && '' === Layouts::error($doc(array($hero_item(array('titleSize' => array('base' => 64))))), 'zz-layout'));

// Catalog: the remote page catalog of the pack (catalog.json under the catalog base), cached in the option uniblocks_catalog; a document is
// fetched on demand, verified by its sha256 and error(), and cached by its hash. Every request is answered by the stub below.
$hooks      = $GLOBALS['uniblocks_hooks'];
$options    = $GLOBALS['uniblocks_options'];
$transients = $GLOBALS['uniblocks_transients'] ?? array();
$empty      = array('base' => '', 'version' => 0, 'layouts' => array());
$base       = 'https://pack.test/t2/';
$asked      = static fn(): array => array_column($GLOBALS['uniblocks_calls']['wp_safe_remote_get'] ?? array(), 0);
$logged     = static fn(): int => count($GLOBALS['uniblocks_calls']['_doing_it_wrong'] ?? array());
$part       = static fn(string $component, array $values): array => array('component' => $component, 'values' => $values);
$memo       = new ReflectionProperty(Layouts::class, 'catalogs');
$one        = array(array('columns' => array(array($part('heading', array('text' => 'Hi'))))));
$json       = static fn(string $name, array $sections, string $title = ''): string => json_encode(array('name' => $name, 'title' => $title ?: "Page $name", 'sections' => $sections));
$entry      = static fn(string $name, string $doc, array $components = array('heading')): array => array('name' => $name, 'title' => "Page $name", 'category' => 'services', 'chrome' => 'none', 'components' => $components, 'sections' => 1, 'thumbnail' => "thumbs/$name.webp", 'document' => 'layouts/' . hash('sha256', $doc) . '.json', 'sha256' => hash('sha256', $doc));
$docs       = array('p0001' => $json('p0001', $one), 'p0002' => $json('p0002', $one), 'p0003' => $json('p0004', $one), 'p0005' => $json('p0005', array(array('columns' => array(array($part('heading', array('text' => 'Hi')), $part('call-to-action', array())))))), 'p0006' => $json('p0006', $one), 'p0008' => $json('p0008', array(array('columns' => array(array($part('heading', array('zzNope' => 1))))))));
$index      = array('version' => 1, 'layouts' => array(
	$entry('p0001', $docs['p0001']), $entry('p0002', $docs['p0002']), $entry('p0003', $docs['p0003']), $entry('p0005', $docs['p0005'], array('heading', 'call-to-action')), $entry('p0006', $docs['p0006']), $entry('p0007', '{}', array('zz-missing')), $entry('p0008', $docs['p0008']),
	array('name' => 'Bad Name') + $entry('p0010', '{}'), array_diff_key($entry('p0011', '{}'), array('sha256' => 0)), array('document' => '../p0012.json') + $entry('p0012', '{}'), array('document' => 'https://evil.test/p0013.json') + $entry('p0013', '{}'), 'not-an-entry',
));
$served = array($base . 'catalog.json' => json_encode($index)) + array_combine(array_map(static fn($doc) => $base . 'layouts/' . hash('sha256', $doc) . '.json', $docs), $docs);
unset($served[$base . 'layouts/' . hash('sha256', $docs['p0002']) . '.json']);
$served[$base . 'layouts/' . hash('sha256', $docs['p0006']) . '.json'] = $json('p0006', $one, 'Tampered');
$down = false;
$GLOBALS['uniblocks_hooks']['pre_http_request'] = array(10 => array(static function ($preempt, $args, $url) use (&$served, &$down) { return $down ? array('response' => array('code' => 500), 'body' => '') : (isset($served[$url]) ? array('response' => array('code' => 200), 'body' => $served[$url]) : array('response' => array('code' => 404), 'body' => 'Not found')); }));
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => ''));
$before = count($asked());
check('catalog: without a catalog base catalog() is empty and requests nothing', $empty === Layouts::catalog() && $before === count($asked()));
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => 'https://pack.test/t2'));
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_enabled'] = array(10 => array(static fn() => false));
check('catalog: with the filter uniblocks_catalog_enabled false catalog() is empty and requests nothing', $empty === Layouts::catalog() && $before === count($asked()) && array() === Layouts::available('gutenberg') && null === Layouts::get('p0001'));
unset($GLOBALS['uniblocks_hooks']['uniblocks_catalog_enabled']);
Layouts::flush();
$catalog = Layouts::catalog();
check('catalog: catalog() fetches catalog.json under the base and keys the valid entries by name, dropping a bad name, a missing hash, an unsafe document path and a non-entry', $base === $catalog['base'] && 1 === $catalog['version'] && array('p0001', 'p0002', 'p0003', 'p0005', 'p0006', 'p0007', 'p0008') === array_keys($catalog['layouts']) && array($base . 'catalog.json') === array_slice($asked(), $before));
$expected = $entry('p0001', $docs['p0001']);
$kept     = array_intersect_key($catalog['layouts']['p0001'], $expected);
ksort($expected);
ksort($kept);
check('catalog: an entry keeps its name, title, category, chrome, components, sections, thumbnail, document and sha256', $expected === $kept);
Layouts::catalog();
$memo->setValue(null, array());
check('catalog: two calls make one request, and the option uniblocks_catalog keeps the copy so the next request makes none', $catalog === Layouts::catalog() && $before + 1 === count($asked()) && $catalog === get_option('uniblocks_catalog')['data'] && is_int(get_option('uniblocks_catalog')['fetched']));
$GLOBALS['uniblocks_options']['uniblocks_catalog']['fetched'] = time() - 13 * HOUR_IN_SECONDS;
$memo->setValue(null, array());
$down = true;
check('catalog: a copy older than 12 h is fetched again and kept when the host is down', $catalog === Layouts::catalog() && $before + 2 === count($asked()));
Layouts::flush();
check('catalog: an unreachable catalog without a cached copy is empty', $empty === Layouts::catalog() && false === get_option('uniblocks_catalog'));
$down = false;
Layouts::flush();
$beaver = Layouts::available('beaver');
check('catalog: available() keeps an entry whose components are all writable and drops one naming an unknown component', isset($beaver['p0001']) && isset($beaver['p0005']) && !isset($beaver['p0007']) && isset(Layouts::available('beaver')['p0005']) && !isset(Layouts::available('beaver')['p0007']));
check('catalog: all() and for_builder() never contain a remote name', !array_intersect_key(Layouts::all(), $catalog['layouts']) && !array_intersect_key(Layouts::for_builder('gutenberg'), $catalog['layouts']) && !array_intersect_key(Layouts::for_builder('beaver'), $catalog['layouts']));
$count = count($asked());
$got   = Layouts::get('p0001');
check('catalog: get() downloads the document, verifies it and caches it by its hash', is_array($got) && 'p0001' === $got['name'] && $one === $got['sections'] && array('heading') === $got['components'] && $base . $catalog['layouts']['p0001']['document'] === end($GLOBALS['uniblocks_calls']['wp_safe_remote_get'])[0] && $count + 1 === count($asked()) && is_array(get_transient('uniblocks-doc-' . hash('sha256', $docs['p0001']))));
$memo->setValue(null, array());
check('catalog: a second get() requests nothing, in the same request or the next', $got === Layouts::get('p0001') && $count + 1 === count($asked()));
check('catalog: get() of a shipped layout is the shipped layout and requests nothing', Layouts::all()['zz-plain'] === Layouts::get('zz-plain') && $count + 1 === count($asked()));
$count = count($asked());
$logs  = $logged();
check('catalog: a 404, a tampered document, a document named otherwise, one that fails error() and an unknown name return null', null === Layouts::get('p0002') && null === Layouts::get('p0006') && null === Layouts::get('p0003') && null === Layouts::get('p0008') && null === Layouts::get('zz-none') && false === get_transient('uniblocks-doc-' . hash('sha256', $docs['p0006'])));
check('catalog: each failure logs _doing_it_wrong once per name and is not requested again in the request', $logs + 5 === $logged() && $count + 4 === count($asked()) && null === Layouts::get('p0002') && null === Layouts::get('zz-none') && $logs + 5 === $logged() && $count + 4 === count($asked()));
Layouts::flush();
check('catalog: flush() deletes the cached catalog and documents', false === get_option('uniblocks_catalog') && false === get_transient('uniblocks-doc-' . hash('sha256', $docs['p0001'])));
$GLOBALS['uniblocks_hooks']      = $hooks;
$GLOBALS['uniblocks_options']    = $options;
$GLOBALS['uniblocks_transients'] = $transients;
Layouts::flush();

$many = static fn(int $count): array => array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array_fill(0, $count, array('columns' => array(array($part('heading', array('text' => 'Hi')))))));
check('layouts: MAX_SECTIONS is 60, so a 30-section layout validates and 61 sections do not', 60 === Layouts::MAX_SECTIONS && '' === Layouts::error($many(30), 'zz-layout') && '' === Layouts::error($many(60), 'zz-layout') && str_contains(Layouts::error($many(61), 'zz-layout'), '1 to 60 sections'));

// Column widths: a column is a list of items, or {"width"?: one of COLUMN_WIDTHS, "items": [...]}.
$cell  = static fn(?int $width, array $items): array => (null === $width ? array() : array('width' => $width)) + array('items' => $items);
$split = static fn(array ...$columns): array => array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => $columns)));
$wide  = $split($cell(33, array($part('heading', array('text' => 'A')))), $cell(67, array($part('text-editor', array()))));
$names = new ReflectionMethod(Layouts::class, 'names');
check('column widths: COLUMN_WIDTHS is the preset list of the spec', array(20, 25, 30, 33, 40, 50, 60, 67, 70, 75, 80) === Layouts::COLUMN_WIDTHS);
check('column widths: a 33/67 section of column objects validates and sections() gives its plain columns and widths [0 => 33, 1 => 67]', '' === Layouts::error($wide, 'zz-layout') && array(0 => 33, 1 => 67) === (Layouts::sections($wide, false)[0]['widths'] ?? null) && array('heading', 'text-editor') === array_map(static fn($column) => $column[0]['component'], Layouts::sections($wide, false)[0]['columns']) && array('heading', 'text-editor') === $names->invoke(null, $wide));
check('column widths: a plain list column returns no widths, and its section is what it was', !array_key_exists('widths', Layouts::sections($doc(array($part('heading', array('text' => 'A')))), false)[0]) && array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A'))))) === Layouts::sections($doc(array($part('heading', array('text' => 'A')))), false)[0]);
check('column widths: a column object without a width is valid and gives no widths; widths list only the columns that set one', '' === Layouts::error($split($cell(null, array($part('heading', array())))), 'zz-layout') && !array_key_exists('widths', Layouts::sections($split($cell(null, array($part('heading', array())))), false)[0]) && array(1 => 40) === Layouts::sections($split(array($part('heading', array())), $cell(40, array($part('heading', array())))), false)[0]['widths']);
check('column widths: a width outside COLUMN_WIDTHS is an error', str_contains(Layouts::error($split($cell(35, array($part('heading', array())))), 'zz-layout'), '35'));
check('column widths: a column object without items, with empty items or items that are not a list is an error', '' !== Layouts::error($split(array('width' => 33)), 'zz-layout') && '' !== Layouts::error($split($cell(33, array())), 'zz-layout') && '' !== Layouts::error($split($cell(33, array('a' => $part('heading', array())))), 'zz-layout'));
check('column widths: a column object with another key is an error', str_contains(Layouts::error($split(array('size' => 33, 'items' => array($part('heading', array())))), 'zz-layout'), '"size"'));
check('column widths: the widths of a section add up to at most 100, less when a column sets none', str_contains(Layouts::error($split($cell(67, array($part('heading', array()))), $cell(67, array($part('heading', array())))), 'zz-layout'), '100') && '' !== Layouts::error($split($cell(50, array($part('heading', array()))), $cell(50, array($part('heading', array()))), array($part('heading', array()))), 'zz-layout') && '' === Layouts::error($split($cell(33, array($part('heading', array()))), $cell(33, array($part('heading', array()))), $cell(33, array($part('heading', array())))), 'zz-layout'));
check('column widths: the items of a column object are checked as items', str_contains(Layouts::error($split($cell(33, array($part('zz-none', array())))), 'zz-layout'), 'unknown component'));
check('column widths: a page takes column objects too', '' === Layouts::page_error($wide['sections'], 'gutenberg') && array(0 => 33, 1 => 67) === Layouts::sections(array('sections' => $wide['sections']))[0]['widths']);
check('column widths: column_sizes() is [] without widths, else each column in percent with the rest shared equally', array() === Layouts::column_sizes(Layouts::sections($doc(array($part('heading', array()))), false)[0]) && array(33.0, 67.0) === Layouts::column_sizes(Layouts::sections($wide, false)[0]) && array(40.0, 30.0, 30.0) === Layouts::column_sizes(Layouts::sections($split($cell(40, array($part('heading', array()))), array($part('heading', array())), array($part('heading', array()))), false)[0]) && array(67.0) === Layouts::column_sizes(Layouts::sections($split($cell(67, array($part('heading', array())))), false)[0]));
uniblocks_shipped(null);
