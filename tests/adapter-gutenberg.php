<?php
/**
 * Gutenberg adapter tests: hooks, generated blocks and attributes, the render
 * callback and the data handed to the editor script.
 *
 * @package Uniblocks
 */

use Uniblocks\Adapters\Adapter;
use Uniblocks\Adapters\Gutenberg;
use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;

$block  = 'uniblocks/accordion';
$handle = 'uniblocks-accordion';
$def    = Registry::get('accordion');
$names  = array_map(static fn($name) => "uniblocks/$name", array_keys(Registry::for_builder('gutenberg')));
$bundle = is_file(UNIBLOCKS_PATH . 'assets/editor/index.asset.php');
$expect = static function (string $name, string $kind, array $seen = array()) use (&$expect): array {
	if (in_array($name, $seen, true)) return array();
	if (is_file(Registry::dir($name) . ('style' === $kind ? 'style.css' : 'script.js'))) return array(Assets::handle($name));
	$definition = Registry::get($name) ?? array();
	return array_merge(array_map(static fn($helper) => 'uniblocks-helper-' . $helper, array_filter((array) ($definition['helpers'] ?? array()), static fn($helper) => is_file(UNIBLOCKS_PATH . 'assets/helpers/' . $helper . ('style' === $kind ? '.css' : '.js')))), ...array_map(static fn($dep) => $expect($dep, $kind, array_merge($seen, array($name))), (array) ($definition['requires'] ?? array())));
};
$scripts = array_merge(...array_map(static fn($name) => array_map(static fn($handle) => array($handle), $expect($name, 'script')), array_keys(Registry::for_builder('gutenberg'))));

// Run a callback in wp-admin or on the frontend; returns the stub calls it made.
$calls = static function (callable $run, bool $admin = false): array {
	$GLOBALS['uniblocks_calls']    = array();
	$GLOBALS['uniblocks_is_admin'] = $admin;
	$run();
	$GLOBALS['uniblocks_is_admin'] = false;
	return $GLOBALS['uniblocks_calls'];
};
$blocks = static fn(array $calls) => array_column($calls['register_block_type'] ?? array(), 1, 0);
$shared = static fn(array $blocks) => array_map(static fn($args) => array_diff_key($args, array('render_callback' => 1, 'editor_script_handles' => 1)), $blocks);

// Contract.
check('gutenberg: implements the adapter contract and is listed in Engine::ADAPTERS', is_subclass_of(Gutenberg::class, Adapter::class) && in_array(Gutenberg::class, Engine::ADAPTERS, true));
check('gutenberg: slug, availability and notice', 'gutenberg' === Gutenberg::slug() && true === Gutenberg::is_available() && '' === Gutenberg::notice());
check('gutenberg: the editor script handle', 'uniblocks-editor' === Gutenberg::EDITOR_HANDLE);
check('engine: active_adapters() lists only the builders that are present', array('gutenberg') === Engine::active_adapters());

// Hooks.
$GLOBALS['uniblocks_hooks'] = array();
$started = $calls(array(Engine::class, 'start'));
$hooks   = $GLOBALS['uniblocks_hooks'];
$fire    = static function (string $hook, ...$args) use ($hooks) {
	foreach ($hooks[$hook][10] ?? array() as $callback) $args[0] = $callback(...$args);
	return $args[0] ?? null;
};
check('gutenberg: start() hooks block and pattern registration on init at the default priority', array(10 => array(array(Gutenberg::class, 'register'), array(Gutenberg::class, 'register_patterns'))) === ($hooks['init'] ?? null));
check('gutenberg: start() registers no block, script or style by itself', array() === $started);
check('gutenberg: the Uniblocks category is put before the existing block categories', array(array('slug' => 'uniblocks', 'title' => 'Uniblocks', 'icon' => null), array('slug' => 'text', 'title' => 'Text')) === $fire('block_categories_all', array(array('slug' => 'text', 'title' => 'Text'))));
// One shipped layout with a section design, so the editor canvas has a section stylesheet to load.
require_once __DIR__ . '/stand-ins/layouts.php';
$designs = new ReflectionProperty(\Uniblocks\Engine\Section_Style::class, 'registry');
uniblocks_shipped(array('zz-design' => array('name' => 'zz-design', 'title' => 'Design', 'sections' => array(array('background' => array('gradient' => array('from' => '#ffffff', 'to' => '#000000')), 'columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'Hi')))))))));
$designs->setValue(null, null);
$canvas = $calls(static fn() => $fire('enqueue_block_assets'), true);
uniblocks_shipped(null);
$designs->setValue(null, null);
$inline = $canvas['wp_add_inline_style'][0] ?? array();
check('gutenberg: the editor canvas gets the script of every component that has one, the styles of the feature helpers and the one stylesheet of the section designs', array('wp_enqueue_script' => array_merge($scripts, array(array('uniblocks-helper-tooltip'), array('uniblocks-helper-sticky'))), 'wp_enqueue_style' => array(array('uniblocks-helper-link'), array('uniblocks-helper-tooltip'), array('uniblocks-helper-sticky'), array('uniblocks-helper-visibility'), array(Gutenberg::SECTION_HANDLE))) === array_intersect_key($canvas, array('wp_enqueue_script' => 0, 'wp_enqueue_style' => 0)) && array(array(Gutenberg::SECTION_HANDLE, false, array(), UNIBLOCKS_VERSION)) === $canvas['wp_register_style'] && Gutenberg::SECTION_HANDLE === ($inline[0] ?? '') && str_contains($inline[1] ?? '', 'uniblocks-section-bg--') && in_array(array($handle), $scripts, true));
check('gutenberg: the frontend enqueues nothing ahead of rendering', array() === $calls(static fn() => $fire('enqueue_block_assets')));
ob_start();
$fire('admin_notices');
$notices = ob_get_clean();
check('engine: a builder that is not installed prints no admin notice', count(Engine::ADAPTERS) - 1 === count($hooks['admin_notices'][10] ?? array()) && '' === $notices);

// Blocks registered on the frontend.
$front_calls = $calls(array(Gutenberg::class, 'register'));
$first = array_key_first($blocks($front_calls));
$front       = $blocks($front_calls);
$entrance    = array('entrance' => array('type' => 'string', 'default' => 'none'), 'entranceDelay' => array('type' => 'number', 'default' => 0), 'entranceDuration' => array('type' => 'number', 'default' => 600));
$sticky      = array('sticky' => array('type' => 'string', 'default' => 'none'), 'stickyOffset' => array('type' => 'number', 'default' => 0));
$visibility  = array('visibility' => array('type' => 'string', 'default' => 'always'));
$tooltip     = array('tooltipText' => array('type' => 'string', 'default' => ''), 'tooltipPosition' => array('type' => 'string', 'default' => 'top'));
$args        = $front[$block] ?? array();
check('gutenberg: one block per component enabled for Gutenberg, named uniblocks/<name>', $names === array_keys($front) && in_array($block, $names, true));
check('gutenberg block: API version 3, Uniblocks category, no HTML editing', 3 === $args['api_version'] && 'uniblocks' === $args['category'] && array('html' => false, 'anchor' => true) === $args['supports']);
check('gutenberg block: title and description come from the definition, the icon from the editor script', 'Accordion' === $args['title'] && $def['title'] === $args['title'] && $def['description'] === $args['description'] && !isset($args['icon']));
check('gutenberg block: attributes are generated from the properties, in order', array(
	'items'         => array('type' => 'array', 'default' => array(array('title' => 'First item', 'content' => 'Content of the first item.'), array('title' => 'Second item', 'content' => 'Content of the second item.'))),
	'allowMultiple' => array('type' => 'boolean', 'default' => false),
	'titleTag'      => array('type' => 'string', 'default' => 'h3'),
	'accentColor'   => array('type' => 'string', 'default' => ''),
	'textColor'     => array('type' => 'string', 'default' => ''),
) + $entrance + $sticky + $visibility === $args['attributes']);
check('gutenberg block: number is a number attribute (a style number without a default has none), link and image are object attributes', array(
	'image'     => array('type' => 'object'),
	'alt'       => array('type' => 'string', 'default' => ''),
	'caption'   => array('type' => 'string', 'default' => ''),
	'link'      => array('type' => 'object'),
	'maxWidth'  => array('type' => 'number'),
	'alignment' => array('type' => 'string', 'default' => 'none'),
	'height'    => array('type' => 'number'),
	'radius'    => array('type' => 'number'),
	'frameColor' => array('type' => 'string', 'default' => ''),
) + $entrance + $tooltip + $sticky + $visibility === ($front['uniblocks/image']['attributes'] ?? null));
check('gutenberg block: an icon is a string attribute holding the icon name', array(
	'media'       => array('type' => 'string', 'default' => 'icon'),
	'icon'        => array('type' => 'string', 'default' => 'star'),
	'image'       => array('type' => 'object'),
	'title'       => array('type' => 'string', 'default' => 'Info box title'),
	'titleTag'    => array('type' => 'string', 'default' => 'h3'),
	'titleColor'  => array('type' => 'string', 'default' => ''),
	'titleWeight' => array('type' => 'string', 'default' => 'inherit'),
	'titleLineHeight' => array('type' => 'string', 'default' => 'inherit'),
	'titleGap'    => array('type' => 'number'),
	'titleSize'   => array('type' => 'number'),
	'text'        => array('type' => 'string', 'default' => 'Describe the feature or service here.'),
	'textColor'   => array('type' => 'string', 'default' => ''),
	'textSize'    => array('type' => 'number'),
	'link'        => array('type' => 'object'),
	'linkLabel'   => array('type' => 'string', 'default' => ''),
	'alignment'   => array('type' => 'string', 'default' => 'center'),
	'accentColor' => array('type' => 'string', 'default' => ''),
	'iconSize'    => array('type' => 'number'),
	'variant'     => array('type' => 'string', 'default' => 'plain'),
	'iconShape'   => array('type' => 'string', 'default' => 'plain'),
	'iconPadding' => array('type' => 'number'),
	'iconBorderWidth' => array('type' => 'number'),
	'iconBorderColor' => array('type' => 'string', 'default' => ''),
	'backgroundColor' => array('type' => 'string', 'default' => ''),
	'imageHeight' => array('type' => 'number'),
	'tilePadding' => array('type' => 'number'),
	'textMobile'  => array('type' => 'string', 'default' => 'all'),
	'wrapperLink'      => array('type' => 'object'),
	'wrapperLinkLabel' => array('type' => 'string', 'default' => ''),
) + $entrance + $sticky + $visibility === ($front['uniblocks/info-box']['attributes'] ?? null));
check('gutenberg block: no attribute of any block carries more than type and default', array() === array_filter($front, static fn($args) => array() !== array_filter($args['attributes'], static fn($attribute) => array() !== array_diff(array_keys($attribute), array('type', 'default')) || !in_array($attribute['type'], array('array', 'boolean', 'number', 'object', 'string'), true))));
check('gutenberg block: a component without a script has a style handle and no view script', array('uniblocks-image') === $front['uniblocks/image']['style_handles'] && array() === $front['uniblocks/image']['view_script_handles']);
check('gutenberg block: the style and view script handles are the component assets', array($handle) === $args['style_handles'] && array($handle) === $args['view_script_handles']);
check('gutenberg block: the frontend attaches and registers no editor script', array() === $args['editor_script_handles'] && array('register_block_type') === array_keys($front_calls));

// Render callback.
$GLOBALS['uniblocks_calls'] = array();
$html = $args['render_callback'](array('items' => array(array('title' => 'A', 'content' => 'B'), 'junk'), 'allowMultiple' => true, 'titleTag' => 'script', 'className' => 'is-style-x'));
check('gutenberg block: the render callback asks WordPress for wrapper attributes with the root class', array(array(array('class' => 'uniblocks-accordion'))) === ($GLOBALS['uniblocks_calls']['get_block_wrapper_attributes'] ?? null));
check('gutenberg block: the render callback renders through the engine on those attributes', 0 === strpos($html, '<div class="uniblocks-accordion wp-block-test" data-uniblocks-multiple>') && 1 === substr_count($html, '<details') && false !== strpos($html, '<h3 class="uniblocks-accordion__title">A</h3>') && false === strpos($html, 'is-style-x'));
check('gutenberg block: the render callback without attributes renders the defaults', 2 === substr_count($args['render_callback'](array()), '<details'));
check('gutenberg block: an emptied block renders nothing', '' === $args['render_callback'](array('items' => array())));
$html = $front['uniblocks/image']['render_callback'](array('image' => array('id' => 0, 'url' => 'https://example.test/a.jpg', 'alt' => 'Stored'), 'alt' => 'A', 'link' => array('url' => 'https://example.test/', 'newTab' => true), 'maxWidth' => 400.0, 'alignment' => 'center'));
check('gutenberg block: object and number attributes render, merged into the wrapper attributes', "<figure class=\"uniblocks-image wp-block-test uniblocks-image--center\" style=\"--uniblocks-image-max-width:400px\">\n\t<a class=\"uniblocks-image__link\" href=\"https://example.test/\" target=\"_blank\" rel=\"noopener\"><img src=\"https://example.test/a.jpg\" alt=\"A\" class=\"uniblocks-image__img\" loading=\"lazy\"></a>\n</figure>\n" === $html);
check('gutenberg block: style properties render as an inline style on the wrapper attributes', 0 === strpos($front['uniblocks/info-box']['render_callback'](array('accentColor' => '#16a34a', 'iconSize' => 64)), '<div class="uniblocks-info-box wp-block-test uniblocks-info-box--center" style="--uniblocks-accent:#16a34a;--uniblocks-info-box-icon-size:64px">' . "\n") && 0 === strpos($args['render_callback'](array('accentColor' => '#16a34a')), '<div class="uniblocks-accordion wp-block-test" style="--uniblocks-accent:#16a34a">' . "\n"));
check('gutenberg block: an unset style number adds no style', 0 === strpos($front['uniblocks/info-box']['render_callback'](array()), '<div class="uniblocks-info-box wp-block-test uniblocks-info-box--center">' . "\n"));
check('gutenberg block: a block without its object attributes renders nothing', '' === $front['uniblocks/image']['render_callback'](array()));
$html = $front['uniblocks/info-box']['render_callback'](array('icon' => 'heart', 'title' => 'Fast setup', 'text' => '', 'alignment' => 'left'));
check('gutenberg block: an icon attribute renders the inline SVG of that icon', 0 === strpos($html, "<div class=\"uniblocks-info-box wp-block-test uniblocks-info-box--left\">\n\t<div class=\"uniblocks-info-box__media\">" . Icons::svg('heart', 'uniblocks-info-box__icon') . "</div>\n") && '' !== Icons::svg('heart'));

// Responsive values: the map in metadata.uniblocksBlockResponsive, a --r<hash> class on the root, the media rules printed before the block.
$hero_map   = array('titleSize' => array('tablet' => 52, 'mobile' => 40));
$hero_class = 'uniblocks-hero-header--r' . substr(md5(json_encode(array('titleSize' => array('mobile' => 40, 'tablet' => 52)))), 0, 8);
$hero_var   = '--uniblocks-hero-header-title-size';
$hero_block = array('blockName' => 'uniblocks/hero-header', 'attrs' => array('titleSize' => 64, 'metadata' => array('uniblocksBlockResponsive' => $hero_map)));
$hero_html  = $front['uniblocks/hero-header']['render_callback']($hero_block['attrs']);
check('gutenberg responsive: a block with a map gets its --r<hash> class on the root and keeps the base inline', str_contains($hero_html, 'class="uniblocks-hero-header ' . $hero_class . ' wp-block-test') && str_contains($hero_html, $hero_var . ':64px'));
check('gutenberg responsive: a block without a map gets no responsive class', !str_contains($front['uniblocks/hero-header']['render_callback'](array('titleSize' => 64)), 'uniblocks-hero-header--r'));
$responsive = method_exists(Gutenberg::class, 'responsive_style');
check('gutenberg: start() hooks the responsive rules on render_block', in_array(array(Gutenberg::class, 'responsive_style'), $hooks['render_block'][10] ?? array(), true));
check('gutenberg responsive: the filter prints one <style> of the tablet then mobile rules as the last child inside the block root, once per request', $responsive && "<div><style>@media (max-width:1024px){.$hero_class{{$hero_var}:52px!important}}@media (max-width:767px){.$hero_class{{$hero_var}:40px!important}}</style></div><div></div>" === Gutenberg::responsive_style('<div></div>', $hero_block) . Gutenberg::responsive_style('<div></div>', $hero_block));
$last_map   = array('titleSize' => array('mobile' => 32));
$last_block = array('blockName' => 'uniblocks/hero-header', 'attrs' => array('metadata' => array('uniblocksBlockResponsive' => $last_map)));
$last_html  = Gutenberg::responsive_style("<div class=\"x\">\n\t<h1>A</h1>\n\t<p>B</p>\n</div>\n", $last_block);
check('gutenberg responsive: the <style> is the last child of the root, its first real child unchanged (core\'s > * + * flow rule never counts it first)', 1 === preg_match('@^<div class="x">\n\t<h1>A</h1>\n\t<p>B</p>\n<style>[^<]+</style></div>\n$@', $last_html));
$design_block = array('blockName' => 'core/group', 'attrs' => array('metadata' => array('uniblocksBlockSection' => array('gradient' => array('from' => '#010203', 'to' => '#040506', 'angle' => 90)))));
check('gutenberg section: the design <style> is the last child inside the section root, so the section stays the first child of the flow (no block gap above the first section)', 1 === preg_match('@^<div class="g">\n\t<p>A</p>\n<style>[^<]*#010203[^<]*</style></div>\n$@', Gutenberg::section_style("<div class=\"g\">\n\t<p>A</p>\n</div>\n", $design_block)) && '<p>x</p>' === Gutenberg::section_style('<p>x</p>', array('blockName' => 'core/group', 'attrs' => array())));
check('gutenberg responsive: a block without a map is returned untouched', $responsive && '<p>x</p>' === Gutenberg::responsive_style('<p>x</p>', array('blockName' => 'uniblocks/hero-header', 'attrs' => array('titleSize' => 64))) && '<p>x</p>' === Gutenberg::responsive_style('<p>x</p>', array('blockName' => 'core/group', 'attrs' => array('metadata' => array('uniblocksBlockSection' => array('gradient' => array('from' => '#ffffff', 'to' => '#000000')))))));

// Blocks registered in wp-admin.
$admin_calls = $calls(array(Gutenberg::class, 'register'), true);
$admin       = $blocks($admin_calls);
check('gutenberg: wp-admin registers the same blocks, apart from the editor script', $shared($front) === $shared($admin) && is_callable($admin[$block]['render_callback'] ?? null));
check('gutenberg: wp-admin attaches the editor script only when its compiled bundle exists', ($bundle ? array(Gutenberg::EDITOR_HANDLE) : array()) === $admin[$block]['editor_script_handles']);
check('gutenberg: wp-admin registers the editor script, its translations and its data with the bundle, nothing without it', $bundle
	? Gutenberg::EDITOR_HANDLE === ($admin_calls['wp_register_script'][0][0] ?? null) && array(array(Gutenberg::EDITOR_HANDLE, 'uniblocks', UNIBLOCKS_PATH . 'languages')) === ($admin_calls['wp_set_script_translations'] ?? null) && array(array(Gutenberg::EDITOR_HANDLE, 'window.uniblocksBlock=' . json_encode(Gutenberg::inline_data(), JSON_HEX_TAG | JSON_HEX_AMP) . ';', 'before')) === ($admin_calls['wp_add_inline_script'] ?? null)
	: array('register_block_type') === array_keys($admin_calls));

// Inline data.
$inline = Gutenberg::inline_data();
check('gutenberg inline data: the components and the URL of the icon file, nothing else', array('components', 'iconsUrl') === array_keys($inline) && Gutenberg::editor_data() === $inline['components']);
check('gutenberg inline data: iconsUrl is the icon file under the plugin URL, versioned', UNIBLOCKS_URL . 'assets/icons/icons.json?ver=' . UNIBLOCKS_VERSION === $inline['iconsUrl'] && is_file(UNIBLOCKS_PATH . 'assets/icons/icons.json'));
check('gutenberg inline data: the icons themselves are not inlined', false === strpos((string) wp_json_encode($inline), '<path'));

// Editor data.
$data = Gutenberg::editor_data();
$list = $data[$block]['properties'] ?? array();
check('gutenberg editor data: keyed by block name, one entry per Gutenberg component', $names === array_keys($data));
check('gutenberg editor data: an entry holds its property list and nothing else', array('properties') === array_keys($data[$block]));
check('gutenberg editor data: properties are an ordered list that carries each name', range(0, 10) === array_keys($list) && array('items', 'allowMultiple', 'titleTag', 'accentColor', 'textColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_column($list, 'name'));
check('gutenberg editor data: the name comes first and the definition follows unchanged', array('name' => 'allowMultiple') + $def['properties']['allowMultiple'] === $list[1] && array('name' => 'accentColor') + $def['properties']['accentColor'] === $list[3]);
check('gutenberg editor data: select options become value and label pairs, in order', array(array('value' => 'h2', 'label' => 'H2'), array('value' => 'h3', 'label' => 'H3'), array('value' => 'h4', 'label' => 'H4'), array('value' => 'h5', 'label' => 'H5'), array('value' => 'h6', 'label' => 'H6'), array('value' => 'div', 'label' => 'div')) === $list[2]['options'] && 'select' === $list[2]['type'] && 'h3' === $list[2]['default']);
check('gutenberg editor data: repeater fields become a named list as well', array(array('name' => 'title') + $def['properties']['items']['fields']['title'], array('name' => 'content') + $def['properties']['items']['fields']['content']) === $list[0]['fields'] && 'title' === $list[0]['titleField'] && $def['properties']['items']['default'] === $list[0]['default']);
check('gutenberg editor data: encodes to JSON lists for the editor script', 0 === strpos((string) wp_json_encode($data[$block]), '{"properties":[{"name":"items","type":"repeater"') && false !== strpos((string) wp_json_encode($list[2]), '"options":[{"value":"h2","label":"H2"},'));
$list = $data['uniblocks/image']['properties'] ?? array();
check('gutenberg editor data: a style number passes its unit, min, max, step and cssVar through, without a default', array('name' => 'maxWidth', 'type' => 'number', 'label' => 'Maximum width', 'unit' => 'px', 'min' => 50, 'max' => 2000, 'step' => 10, 'cssVar' => '--uniblocks-image-max-width') === ($list[4] ?? null));
check('gutenberg editor data: link and image carry their name, type and label', array('name' => 'image', 'type' => 'image', 'label' => 'Image') === ($list[0] ?? null) && array('name' => 'link', 'type' => 'link', 'label' => 'Link') === ($list[3] ?? null));
check('gutenberg editor data: the number bounds encode as JSON numbers', false !== strpos((string) wp_json_encode($list[4] ?? null), '"unit":"px","min":50,"max":2000,"step":10,"cssVar":"--uniblocks-image-max-width"}'));
$list = $data['uniblocks/info-box']['properties'] ?? array();
check('gutenberg editor data: an icon carries its name, type, label and default name', array('name' => 'icon', 'type' => 'icon', 'label' => 'Icon', 'default' => 'star') === ($list[1] ?? null));
check('gutenberg editor data: the info box properties keep their order', array('media', 'icon', 'image', 'title', 'titleTag', 'titleColor', 'titleWeight', 'titleLineHeight', 'titleGap', 'titleSize', 'text', 'textColor', 'textSize', 'link', 'linkLabel', 'alignment', 'accentColor', 'iconSize', 'variant', 'iconShape', 'iconPadding', 'iconBorderWidth', 'iconBorderColor', 'backgroundColor', 'imageHeight', 'tilePadding', 'textMobile', 'wrapperLink', 'wrapperLinkLabel', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_column($list, 'name'));
check('gutenberg editor data: cssVar marks the style properties, and only them', array(5 => '--uniblocks-info-box-title-color', 8 => '--uniblocks-info-box-title-gap', 9 => '--uniblocks-info-box-title-size', 11 => '--uniblocks-info-box-text-color', 12 => '--uniblocks-info-box-text-size', 16 => '--uniblocks-accent', 17 => '--uniblocks-info-box-icon-size', 20 => '--uniblocks-info-box-icon-padding', 21 => '--uniblocks-info-box-icon-border-width', 22 => '--uniblocks-info-box-icon-border-color', 23 => '--uniblocks-info-box-bg', 24 => '--uniblocks-info-box-image-height', 25 => '--uniblocks-info-box-tile-padding') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $list)) && array('name' => 'iconSize', 'type' => 'number', 'label' => 'Icon size', 'unit' => 'px', 'min' => 16, 'max' => 200, 'step' => 2, 'cssVar' => '--uniblocks-info-box-icon-size') === ($list[17] ?? null) && array('name' => 'accentColor', 'type' => 'color', 'label' => 'Accent color', 'default' => '', 'cssVar' => '--uniblocks-accent') === ($list[16] ?? null));
check('gutenberg editor data: the accordion accent colour carries its cssVar', '--uniblocks-accent' === ($data[$block]['properties'][3]['cssVar'] ?? null) && array(3, 4) === array_keys(array_filter($data[$block]['properties'], static fn($prop) => isset($prop['cssVar']))));

// Media: an object attribute, its kind of file handed to the editor, and the value the picker stores.
$mp3 = 'https://example.test/a.mp3';
check('gutenberg block: a media file is an object attribute without a default', array('type' => 'object') === ($front['uniblocks/audio']['attributes']['file'] ?? null) && array('type' => 'object') === ($front['uniblocks/video']['attributes']['file'] ?? null));
check('gutenberg editor data: a media file carries its name, type, label and kind of file', array('name' => 'file', 'type' => 'media', 'label' => 'Audio file', 'mime' => 'audio') === ($data['uniblocks/audio']['properties'][0] ?? null) && array('name' => 'file', 'type' => 'media', 'label' => 'Video file', 'mime' => 'video') === ($data['uniblocks/video']['properties'][1] ?? null));
check('gutenberg block: the stored media object renders, and a block without it renders nothing', false !== strpos($front['uniblocks/audio']['render_callback'](array('file' => array('id' => 0, 'url' => $mp3))), '<audio class="uniblocks-audio__player" controls preload="none" src="' . $mp3 . '"></audio>') && '' === $front['uniblocks/audio']['render_callback'](array()) && '' === $front['uniblocks/audio']['render_callback'](array('file' => array('id' => 0, 'url' => ''))));
check('gutenberg block: a component with a script has a view script handle, one without has none', array('uniblocks-video') === $front['uniblocks/video']['view_script_handles'] && array() === $front['uniblocks/audio']['view_script_handles']);
