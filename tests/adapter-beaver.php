<?php
/**
 * Beaver Builder adapter tests, against the stand-ins of `tests/stand-ins/builders.php`:
 * the settings form generated from a definition (tabs, field types, the `uniblocks_`
 * prefix, responsive and live-preview style fields, the video field and this
 * plugin's audio file field of a media file), the value translation
 * before rendering, the native style delivery and the instance CSS with its
 * colour allow-list.
 *
 * @package Uniblocks
 */

use Uniblocks\Adapters\Adapter;
use Uniblocks\Adapters\Beaver;
use Uniblocks\Adapters\Beaver_Layout;
use Uniblocks\Adapters\Beaver_Module;
use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;
use Uniblocks\Engine\Section_Style;

// A definition no real component has: plain colours and numbers next to style ones.
$fixture = array(
	'name'       => 'fixture',
	'title'      => 'Fixture',
	'properties' => array(
		'tone'  => array('type' => 'color', 'label' => 'Tone', 'default' => '336699'),
		'gap'   => array('type' => 'number', 'label' => 'Gap', 'unit' => 'px', 'min' => 0, 'max' => 10, 'default' => 2),
		'ink'   => array('type' => 'color', 'label' => 'Ink', 'cssVar' => '--uniblocks-ink'),
		'ratio' => array('type' => 'number', 'label' => 'Ratio', 'cssVar' => '--uniblocks-ratio'),
	),
);

FLBuilderModel::$modules        = array();
FLBuilderModel::$settings_forms = array();
foreach (array(Registry::get('info-box'), Registry::get('image'), Registry::get('accordion'), $fixture) as $definition) Beaver_Module::register($definition);

// One node of a registered module, as Beaver Builder builds it: a clone holding the node id and its settings.
$node   = static function (string $slug, array $settings = array(), $id = 'abc123') {
	$module           = FLBuilderModel::create_module_instance($slug);
	$module->node     = $id;
	$module->settings = (object) $settings;
	return $module;
};
$html   = static fn($module) => (string) call_user_func($module->render, $module->settings, $module);
$css    = static function ($module): string {
	ob_start();
	call_user_func($module->css_callback, $module);
	return (string) ob_get_clean();
};
$box    = static fn(array $settings, $id = 'abc123') => $css($node('uniblocks-info-box', $settings, $id));
$accent = static fn($value) => $box(array('uniblocks_accentColor' => $value));
$rule   = static fn(string $declarations, string $root = '.uniblocks-info-box') => ".fl-node-abc123 $root { $declarations; }\n";
$first  = static fn(string $html) => substr($html, 0, (int) strpos($html, "\n"));
$props  = static fn(array $properties, array $settings) => Beaver_Layout::values($properties, $settings, 'uniblocks_');
$fields = static fn(string $slug, string $tab) => FLBuilderModel::$modules[$slug]->form[$tab]['sections']['general']['fields'];
$pick   = static fn(array $list, string $key) => array_map(static fn($field) => $field[$key] ?? null, $list);

// Contract and module identity.
$module = FLBuilderModel::$modules['uniblocks-info-box'] ?? null;
check('beaver: implements the adapter contract and is listed in Engine::ADAPTERS', is_subclass_of(Beaver::class, Adapter::class) && in_array(Beaver::class, Engine::ADAPTERS, true) && 'beaver' === Beaver::slug());
check('beaver: without Beaver Builder the adapter is unavailable and has nothing to report', false === Beaver::is_available() && '' === Beaver::notice());
check('beaver module: every property type has a field type', array() === array_diff(Registry::TYPES, array_keys((new ReflectionClassConstant(Beaver_Module::class, 'FIELD_TYPES'))->getValue())));
check('beaver module: one module object per component, keyed uniblocks-<name>', array('uniblocks-info-box', 'uniblocks-image', 'uniblocks-accordion', 'uniblocks-fixture') === array_keys(FLBuilderModel::$modules) && $module instanceof Beaver_Module);
check('beaver module: name, description, category and partial refresh come from the definition', 'Info Box' === $module->name && 'Icon or image with a title, text and link.' === $module->description && 'Uniblocks' === $module->category && true === $module->partial_refresh);
check('beaver module: cloned per node, with static render and CSS callables', true === $module->clone_instance && array(Beaver_Module::class, 'render_component') === $module->render && array(Beaver_Module::class, 'render_css') === $module->css_callback && is_callable($module->render) && is_callable($module->css_callback));
$module->enqueue_scripts();
FLBuilderModel::$modules['uniblocks-accordion']->enqueue_scripts();
check('beaver module: the component style and script are added to the layout', array('uniblocks-info-box') === array_keys($module->css) && array() === $module->js && array('uniblocks-accordion') === array_keys(FLBuilderModel::$modules['uniblocks-accordion']->js));
$GLOBALS['uniblocks_beaver_active'] = true;
$open = clone $module;
$open->enqueue_scripts();
unset($GLOBALS['uniblocks_beaver_active']);
check('beaver module: in the builder the feature helper scripts and the audio file picker are added too', array('uniblocks-helper-tooltip', 'uniblocks-helper-sticky', 'uniblocks-beaver-audio-field') === array_keys($open->js) && array(UNIBLOCKS_URL . 'assets/js/beaver-audio-field.js', array('jquery'), UNIBLOCKS_VERSION, true) === $open->js['uniblocks-beaver-audio-field']);

// A new plugin version drops Beaver Builder's cached CSS.
$GLOBALS['uniblocks_hooks'] = array();
$GLOBALS['uniblocks_calls'] = array();
Beaver::init();
check('beaver: init() hooks module registration, the audio file field, the upgrade listener, the row section CSS, the UI CSS and its legacy footer fallback, the template library and its reload, the breakpoint defaults, and calls nothing by itself', array('uniblocks_upgraded', 'fl_builder_custom_fields', 'fl_builder_module_attributes', 'fl_builder_before_render_rows', 'fl_builder_ui_enqueue_scripts', 'wp_enqueue_scripts', 'wp_footer', 'init', 'fl_builder_get_templates', 'fl_builder_override_apply_template', 'fl_builder_settings_form_defaults') === array_keys($GLOBALS['uniblocks_hooks']) && 1 === count($GLOBALS['uniblocks_hooks']['uniblocks_upgraded'][10]) && array() === $GLOBALS['uniblocks_calls']);
$section_design = array('overlay' => array('image' => array('id' => 4, 'url' => 'https://x.test/o.png')));
$section_class  = Section_Style::class_name($section_design);
$section_row    = (object) array('settings' => (object) array('class' => 'my-row ' . $section_class, 'uniblocks_section' => $section_design));
ob_start();
do_action('fl_builder_before_render_rows', array($section_row));
$section_css = (string) ob_get_clean();
check('beaver: the rows render prints the generated section CSS on the row content wrap, from the design not the row class', str_contains($section_css, '.' . $section_class . ' .fl-row-content-wrap::before{') && !str_contains($section_css, 'my-row') && str_contains($section_css, 'url("https://x.test/o.png")'));
$GLOBALS['uniblocks_calls'] = array();
$custom = $GLOBALS['uniblocks_hooks']['fl_builder_custom_fields'][10][0](array('flex' => '/flex.php'));
check('beaver: the audio file field is a custom field type whose template file exists, next to the other custom fields', array('uniblocks_audio_file', 'flex') === array_keys($custom) && Beaver::AUDIO_FIELD === 'uniblocks_audio_file' && is_file($custom[Beaver::AUDIO_FIELD]) && false !== strpos((string) file_get_contents($custom[Beaver::AUDIO_FIELD]), '<input name="{{data.name}}" type="hidden" value="{{id}}" />'));
$bp = $GLOBALS['uniblocks_hooks']['fl_builder_settings_form_defaults'][10][0];
check('beaver: the global medium and small breakpoints default to the engine\'s, other defaults and forms are kept', (object) array('medium_breakpoint' => 1024, 'responsive_breakpoint' => 767, 'large_breakpoint' => '1200') == $bp((object) array('large_breakpoint' => '1200', 'medium_breakpoint' => '992', 'responsive_breakpoint' => '768'), 'global') && (object) array('medium_breakpoint' => '992') == $bp((object) array('medium_breakpoint' => '992'), 'row'));
$picker = (string) file_get_contents(UNIBLOCKS_PATH . 'assets/js/beaver-audio-field.js');
check('beaver: the audio file picker opens the media library on audio files, one at a time, and has a Remove link', false !== strpos($picker, "library: { type: 'audio' }, multiple: false") && false !== strpos($picker, '.uniblocks-audio-field-remove'));
do_action('uniblocks_upgraded', '0.1.0', '0.2.0');
check('beaver: a new plugin version deletes the cached layout CSS and JS of every post', array(array('*')) === ($GLOBALS['uniblocks_calls']['FLBuilderModel::delete_asset_cache_for_all_posts'] ?? null) && array('do_action', 'FLBuilderModel::delete_asset_cache_for_all_posts') === array_keys($GLOBALS['uniblocks_calls']));

// The builder UI stylesheet carries the category cube only; nothing is hidden.
require_once __DIR__ . '/stand-ins/http.php';
$GLOBALS['uniblocks_calls'] = array();
do_action('fl_builder_ui_enqueue_scripts');
check('beaver: the builder UI stylesheet is the category cube only, nothing is hidden', array(array('fl-builder-system', Beaver::css())) === ($GLOBALS['uniblocks_calls']['wp_add_inline_style'] ?? null) && false === strpos(Beaver::css(), 'display: none'));
$legacy = static function (): string {
	ob_start();
	Beaver::style_ui_legacy();
	return (string) ob_get_clean();
};
FLBuilderUIIFrame::$enabled = false;
$GLOBALS['uniblocks_beaver_active'] = true;
$GLOBALS['uniblocks_calls'] = array();
check('beaver: with the iframe UI switched off the footer carries the UI CSS', '<style id="uniblocks-builder-ui">' . Beaver::css() . "</style>\n" === $legacy() && array() === $GLOBALS['uniblocks_calls']);
FLBuilderUIIFrame::$enabled = true;
check('beaver: with the iframe UI the footer adds nothing, the UI action already carried the CSS', '' === $legacy() && array() === $GLOBALS['uniblocks_calls']);
unset($GLOBALS['uniblocks_beaver_active']);
check('beaver: outside the builder the footer adds nothing', '' === $legacy() && array() === $GLOBALS['uniblocks_calls']);
$GLOBALS['uniblocks_calls'] = array();
$GLOBALS['uniblocks_hooks'] = array();

// Settings form: tabs and fields.
$general = $fields('uniblocks-info-box', 'general');
$style   = $fields('uniblocks-info-box', 'style');
check('beaver form: a tab under the module name, then a Style tab for the style properties and an Effects tab for the features', array('general', 'style', 'effects') === array_keys($module->form) && 'Info Box' === $module->form['general']['title'] && 'Style' === $module->form['style']['title'] && 'Effects' === $module->form['effects']['title']);
check('beaver form: each tab holds one untitled section', array('general') === array_keys($module->form['general']['sections']) && array('general') === array_keys($module->form['style']['sections']) && '' === $module->form['style']['sections']['general']['title']);
check('beaver form: content fields keep their order, style fields move to the Style tab', array('uniblocks_media', 'uniblocks_icon', 'uniblocks_image', 'uniblocks_title', 'uniblocks_titleTag', 'uniblocks_titleWeight', 'uniblocks_titleLineHeight', 'uniblocks_text', 'uniblocks_link', 'uniblocks_linkLabel', 'uniblocks_alignment', 'uniblocks_variant', 'uniblocks_iconShape', 'uniblocks_textMobile') === array_keys($general) && array('uniblocks_titleColor', 'uniblocks_titleGap', 'uniblocks_titleSize', 'uniblocks_textColor', 'uniblocks_textSize', 'uniblocks_accentColor', 'uniblocks_iconSize', 'uniblocks_iconPadding', 'uniblocks_iconBorderWidth', 'uniblocks_iconBorderColor', 'uniblocks_backgroundColor', 'uniblocks_imageHeight', 'uniblocks_tilePadding') === array_keys($style));
check('beaver form: every top-level setting of every module keeps the uniblocks_ prefix', array() === array_filter(FLBuilderModel::$modules, static fn($module) => array() !== array_filter(array_merge(...array_values(array_map(static fn($tab) => array_keys($tab['sections']['general']['fields']), $module->form))), static fn($name) => 0 !== strpos($name, 'uniblocks_'))));
check('beaver form: the field type of each property type', array('uniblocks_media' => 'select', 'uniblocks_icon' => 'select', 'uniblocks_image' => 'photo', 'uniblocks_title' => 'text', 'uniblocks_titleTag' => 'select', 'uniblocks_titleWeight' => 'select', 'uniblocks_titleLineHeight' => 'select', 'uniblocks_text' => 'editor', 'uniblocks_link' => 'link', 'uniblocks_linkLabel' => 'text', 'uniblocks_alignment' => 'select', 'uniblocks_variant' => 'select', 'uniblocks_iconShape' => 'select', 'uniblocks_textMobile' => 'select') === $pick($general, 'type') && array('uniblocks_titleColor' => 'color', 'uniblocks_titleGap' => 'unit', 'uniblocks_titleSize' => 'unit', 'uniblocks_textColor' => 'color', 'uniblocks_textSize' => 'unit', 'uniblocks_accentColor' => 'color', 'uniblocks_iconSize' => 'unit', 'uniblocks_iconPadding' => 'unit', 'uniblocks_iconBorderWidth' => 'unit', 'uniblocks_iconBorderColor' => 'color', 'uniblocks_backgroundColor' => 'color', 'uniblocks_imageHeight' => 'unit', 'uniblocks_tilePadding' => 'unit') === $pick($style, 'type'));
check('beaver form: labels, defaults and options come from the definition', 'Title' === $general['uniblocks_title']['label'] && 'Info box title' === $general['uniblocks_title']['default'] && array('icon' => 'Icon', 'image' => 'Image', 'none' => 'None') === $general['uniblocks_media']['options'] && Icons::options() === $general['uniblocks_icon']['options'] && array('show_target' => true, 'show_nofollow' => true, 'default' => '', 'type' => 'link', 'label' => 'Link') === $general['uniblocks_link']);
check('beaver form: content fields have no live CSS preview and no responsive variants', array() === array_filter($general, static fn($field) => isset($field['preview']) || isset($field['responsive'])));

// Style fields.
check('beaver style colour: a colour picker with reset and alpha, previewed live as the variable on the component root', array('show_reset' => true, 'show_alpha' => true, 'type' => 'color', 'label' => 'Accent color', 'default' => '', 'preview' => array('type' => 'css', 'selector' => '.uniblocks-info-box', 'property' => '--uniblocks-accent')) === $style['uniblocks_accentColor']);
check('beaver style number: a unit field with its unit, slider and responsive variants, previewed live', array('units' => array('px'), 'slider' => array('min' => 16, 'max' => 200, 'step' => 2), 'responsive' => true, 'type' => 'unit', 'label' => 'Icon size', 'default' => '', 'preview' => array('type' => 'css', 'selector' => '.uniblocks-info-box', 'property' => '--uniblocks-info-box-icon-size')) === $style['uniblocks_iconSize']);
check('beaver style number: a variable name holding "image" keeps the refresh preview', array('units' => array('px'), 'slider' => array('min' => 50, 'max' => 2000, 'step' => 10), 'responsive' => true, 'type' => 'unit', 'label' => 'Maximum width', 'default' => '') === $fields('uniblocks-image', 'style')['uniblocks_maxWidth'] && array('uniblocks_image', 'uniblocks_alt', 'uniblocks_caption', 'uniblocks_link', 'uniblocks_alignment') === array_keys($fields('uniblocks-image', 'general')));
check('beaver style colour: the accordion accent colour sits in the Style tab on its own root', array('uniblocks_accentColor', 'uniblocks_textColor') === array_keys($fields('uniblocks-accordion', 'style')) && '.uniblocks-accordion' === $fields('uniblocks-accordion', 'style')['uniblocks_accentColor']['preview']['selector'] && array('uniblocks_items', 'uniblocks_allowMultiple', 'uniblocks_titleTag') === array_keys($fields('uniblocks-accordion', 'general')));
check('beaver form: a colour and a number without a cssVar keep today\'s fields, in the first tab', array('uniblocks_tone' => array('show_reset' => true, 'type' => 'color', 'label' => 'Tone', 'default' => '336699'), 'uniblocks_gap' => array('units' => array('px'), 'slider' => array('min' => 0, 'max' => 10), 'type' => 'unit', 'label' => 'Gap', 'default' => 2)) === $fields('uniblocks-fixture', 'general'));
check('beaver form: a style number without a unit or bounds is a bare responsive unit field', array('responsive' => true, 'type' => 'unit', 'label' => 'Ratio', 'default' => '', 'preview' => array('type' => 'css', 'selector' => '.uniblocks-fixture', 'property' => '--uniblocks-ratio')) === $fields('uniblocks-fixture', 'style')['uniblocks_ratio']);
check('beaver form: a repeater registers its own form, whose fields are not prefixed', array('uniblocks-accordion_items') === array_keys(FLBuilderModel::$settings_forms) && array('title', 'content') === array_keys(FLBuilderModel::$settings_forms['uniblocks-accordion_items']['tabs']['general']['sections']['general']['fields']) && 'uniblocks-accordion_items' === $fields('uniblocks-accordion', 'general')['uniblocks_items']['form'] && 'form' === $fields('uniblocks-accordion', 'general')['uniblocks_items']['type']);
check('beaver form: a boolean is a yes/no select', array('options' => array('yes' => 'Yes', 'no' => 'No'), 'default' => 'no', 'type' => 'select', 'label' => 'Allow multiple open items') === $fields('uniblocks-accordion', 'general')['uniblocks_allowMultiple']);

// A tab only when it has properties.
$tabs = static function (array $properties): array {
	Beaver_Module::register(array('name' => 'lone', 'title' => 'Lone', 'properties' => $properties));
	return array_map(static fn($tab) => array($tab['title'], array_keys($tab['sections']['general']['fields'])), array_pop(FLBuilderModel::$modules)->form);
};
check('beaver form: a definition with only style properties registers exactly the Style tab', array('style' => array('Style', array('uniblocks_height'))) === $tabs(array('height' => array('type' => 'number', 'label' => 'Height', 'unit' => 'px', 'cssVar' => '--uniblocks-lone-height'))));
check('beaver form: a definition with only content properties registers exactly the tab under the module name', array('general' => array('Lone', array('uniblocks_label'))) === $tabs(array('label' => array('type' => 'text', 'label' => 'Label'))));

// Value translation.
$info = Registry::get('info-box')['properties'];
$raw  = $props($info, array('uniblocks_link' => 'https://example.test/go', 'uniblocks_link_target' => '_blank', 'uniblocks_link_nofollow' => 'yes', 'uniblocks_image' => 12, 'uniblocks_image_src' => 'https://example.test/a.jpg', 'uniblocks_accentColor' => '16a34a', 'uniblocks_iconSize' => '64', 'uniblocks_title' => 'Fast setup', 'title' => 'unprefixed'));
check('beaver props: one raw value per property, read from the prefixed settings only', array_keys($info) === array_keys($raw) && 'Fast setup' === $raw['title'] && null === $raw['text']);
check('beaver props: a link gathers its target and nofollow settings', array('url' => 'https://example.test/go', 'newTab' => true, 'nofollow' => 'yes') === $raw['link'] && array('url' => 'https://example.test/go', 'newTab' => false, 'nofollow' => '') === $props($info, array('uniblocks_link' => 'https://example.test/go'))['link'] && null === $props($info, array())['link']);
check('beaver props: a photo gathers its id and its src setting', array('id' => 12, 'url' => 'https://example.test/a.jpg') === $raw['image'] && null === $props($info, array())['image']);
check('beaver props: a hex colour gets its "#", with or without one stored', '#16a34a' === $raw['accentColor'] && '#16a34a' === $props($info, array('uniblocks_accentColor' => '#16a34a'))['accentColor'] && null === $props($info, array())['accentColor']);
check('beaver props: numbers and yes/no selects pass as stored, for the normalizer to read', '64' === $raw['iconSize'] && 'yes' === $props(Registry::get('accordion')['properties'], array('uniblocks_allowMultiple' => 'yes'))['allowMultiple']);
check('beaver props: repeater rows that arrive as objects become arrays, unprefixed', array(array('title' => 'A', 'content' => 'x'), array('title' => 'B', 'content' => null)) === $props(Registry::get('accordion')['properties'], array('uniblocks_items' => array((object) array('title' => 'A', 'content' => 'x'), (object) array('title' => 'B'))))['items']);

// Rendering.
$settings = array('uniblocks_media' => 'image', 'uniblocks_image' => '', 'uniblocks_image_src' => 'https://example.test/a.jpg', 'uniblocks_title' => 'Fast setup', 'uniblocks_text' => '', 'uniblocks_link' => 'https://example.test/go', 'uniblocks_link_target' => '_blank', 'uniblocks_link_nofollow' => 'yes', 'uniblocks_linkLabel' => 'Learn more', 'uniblocks_alignment' => 'left', 'uniblocks_accentColor' => '16a34a', 'uniblocks_iconSize' => '64', 'uniblocks_iconSize_medium' => '48');
$markup   = $html($node('uniblocks-info-box', $settings));
check('beaver render: the photo and link settings become the image and the link', false !== strpos($markup, '<div class="uniblocks-info-box__media"><img src="https://example.test/a.jpg" alt="" class="uniblocks-info-box__image" loading="lazy"></div>') && false !== strpos($markup, '<a class="uniblocks-info-box__link" href="https://example.test/go" target="_blank" rel="noopener nofollow">Learn more</a>'));
check('beaver render: a yes/no select becomes the boolean', '<div class="uniblocks-accordion" data-uniblocks-multiple>' === $first($html($node('uniblocks-accordion', array('uniblocks_allowMultiple' => 'yes')))) && '<div class="uniblocks-accordion">' === $first($html($node('uniblocks-accordion', array('uniblocks_allowMultiple' => 'no')))));
check('beaver render: the style values are left to the instance CSS, the root carries no style attribute', '<div class="uniblocks-info-box uniblocks-info-box--left">' === $first($markup) && false === strpos($markup, 'style=') && false === strpos($markup, '--uniblocks-') && false === strpos($markup, '16a34a'));
check('beaver render: the output is the engine\'s, with native style', Renderer::render('info-box', $props($info, $settings), '', true) === $markup && Renderer::render('info-box', $props($info, $settings)) !== $markup);
check('beaver render: a node without settings renders the defaults', Renderer::render('info-box', array(), '', true) === $html($node('uniblocks-info-box')));

// Instance CSS.
check('beaver css: the style values are variables on the component root of the node', $rule('--uniblocks-accent:#16a34a; --uniblocks-info-box-icon-size:64px') === $box(array('uniblocks_accentColor' => '16a34a', 'uniblocks_iconSize' => '64')));
check('beaver css: only the properties that have a value are written', $rule('--uniblocks-accent:#16a34a') === $box(array('uniblocks_accentColor' => '16a34a', 'uniblocks_iconSize' => '')) && $rule('--uniblocks-info-box-icon-size:64px') === $box(array('uniblocks_accentColor' => '', 'uniblocks_iconSize' => 64)));
check('beaver css: nothing set writes nothing', '' === $box(array()) && '' === $box(array('uniblocks_accentColor' => '', 'uniblocks_iconSize' => '', 'uniblocks_iconSize_medium' => '', 'uniblocks_title' => 'x')));
check('beaver css: a breakpoint value goes inside that breakpoint\'s media query, in Beaver Builder\'s order', $rule('--uniblocks-accent:#16a34a; --uniblocks-info-box-icon-size:64px') . '@media(max-width: 1200px) { ' . trim($rule('--uniblocks-info-box-icon-size:56px')) . " }\n" . '@media(max-width: 992px) { ' . trim($rule('--uniblocks-info-box-icon-size:48px')) . " }\n" . '@media(max-width: 768px) { ' . trim($rule('--uniblocks-info-box-icon-size:32px')) . " }\n" === $box(array('uniblocks_accentColor' => '16a34a', 'uniblocks_iconSize' => '64', 'uniblocks_iconSize_responsive' => '32', 'uniblocks_iconSize_medium' => '48', 'uniblocks_iconSize_large' => '56')));
check('beaver css: a breakpoint value alone needs no base value', '@media(max-width: 768px) { ' . trim($rule('--uniblocks-info-box-icon-size:32px')) . " }\n" === $box(array('uniblocks_iconSize_responsive' => '32')));
$GLOBALS['uniblocks_beaver_responsive'] = false;
check('beaver css: with responsive CSS switched off only the base value is written', $rule('--uniblocks-info-box-icon-size:64px') === $box(array('uniblocks_iconSize' => '64', 'uniblocks_iconSize_medium' => '48', 'uniblocks_iconSize_responsive' => '32')));
unset($GLOBALS['uniblocks_beaver_responsive']);
check('beaver css: a number is normalized: clamped to the range, with the unit of the property', $rule('--uniblocks-info-box-icon-size:200px') === $box(array('uniblocks_iconSize' => '999')) && $rule('--uniblocks-info-box-icon-size:16px') === $box(array('uniblocks_iconSize' => '0')) && $rule('--uniblocks-info-box-icon-size:64.5px') === $box(array('uniblocks_iconSize' => '64.5')));
check('beaver css: the image width is clamped to the range of the definition', $rule('--uniblocks-image-max-width:50px', '.uniblocks-image') === $css($node('uniblocks-image', array('uniblocks_maxWidth' => '0'))));
check('beaver css: each module writes on its own root, a number without a unit as the bare value', $rule('--uniblocks-image-max-width:400px', '.uniblocks-image') === $css($node('uniblocks-image', array('uniblocks_maxWidth' => '400'))) && $rule('--uniblocks-accent:#fff', '.uniblocks-accordion') === $css($node('uniblocks-accordion', array('uniblocks_accentColor' => 'fff'))) && $rule('--uniblocks-ink:#000; --uniblocks-ratio:1.5', '.uniblocks-fixture') === $css($node('uniblocks-fixture', array('uniblocks_tone' => 'ff0000', 'uniblocks_gap' => '4', 'uniblocks_ink' => '000', 'uniblocks_ratio' => '1.5'))));
check('beaver css: properties without a cssVar are never written', '' === $css($node('uniblocks-fixture', array('uniblocks_tone' => 'ff0000', 'uniblocks_gap' => '4'))));

// Colour allow-list.
$allowed = array('16a34a' => '#16a34a', '#16a34a' => '#16a34a', '16A34A' => '#16A34A', 'abc' => '#abc', '#abcd' => '#abcd', '11223344' => '#11223344', ' 16a34a ' => '#16a34a', 'rgb(22, 163, 74)' => 'rgb(22, 163, 74)', 'rgba(22,163,74,0.5)' => 'rgba(22,163,74,0.5)', 'rgba(22, 163, 74, .5)' => 'rgba(22, 163, 74, .5)', 'rgba(10%, 20%, 30%, 50%)' => 'rgba(10%, 20%, 30%, 50%)', 'RGBA(1,2,3,1)' => 'RGBA(1,2,3,1)', 'var(--fl-global-primary)' => 'var(--fl-global-primary)', 'var(--wp--preset--color--accent_2)' => 'var(--wp--preset--color--accent_2)', 'var( --fl-global-primary )' => 'var( --fl-global-primary )');
check('beaver css colour: hex with or without "#", rgb(), rgba() and var() of a custom property are written', array() === array_filter($allowed, static fn($expected, $value) => $rule('--uniblocks-accent:' . $expected) !== $accent((string) $value), ARRAY_FILTER_USE_BOTH));
$hostile = array(
	'red', 'transparent', 'currentColor', '#12345', '#ggg', '1234567', 'hsl(120, 50%, 50%)',
	'red;background:url(x)', '#fff;color:red', '16a34a;color:red', '#fff}body{display:none', '16a34a}body{display:none}', "16a34a\n}body{display:none}", '#fff/**/', '#fff !important',
	'url(javascript:alert(1))', 'url(https://example.test/x.png)', 'expression(alert(1))', '</style><script>alert(1)</script>', '#fff" onmouseover="x',
	'rgba(1,2,3,0.5);color:red', 'rgba(1,2,3', 'rgba(1,2,3,0.5)}', 'rgba(1,2,3,url(x))', 'rgb(var(--x),2,3)', 'rgba(1,2,3,0.5) ;', 'rgb(1,2)', 'rgb(1,2,3,4,5)', 'rgb()',
	'var(--x);}', 'var(--x)}body{display:none', 'var(--x, url(x))', 'var(--x, red)', 'var(x)', 'var(--)', 'var(--x)var(--y)', "var(--x)\n", 'var(--x;y)', 'var(--é)',
);
check('beaver css colour: anything else never reaches the stylesheet', array() === array_filter($hostile, static fn($value) => '' !== $accent($value)));
check('beaver css colour: a value that is not a string is not written', array() === array_filter(array(array('16a34a'), new stdClass(), 123456, 1.5, true, null), static fn($value) => '' !== $accent($value)));
check('beaver css colour: a rejected colour does not drop the other properties', $rule('--uniblocks-info-box-icon-size:64px') === $box(array('uniblocks_accentColor' => 'red;x:y', 'uniblocks_iconSize' => '64')));
check('beaver css number: only a number is written', array() === array_filter(array('64px', '64px;color:red', '64;}', '64}body{display:none', 'calc(1px)', 'var(--x)', 'abc', '', array(64), new stdClass(), true, null), static fn($value) => '' !== $box(array('uniblocks_iconSize' => $value))));
check('beaver css: a hostile breakpoint value is not written either', '' === $box(array('uniblocks_iconSize_medium' => '48px;}body{display:none', 'uniblocks_iconSize_responsive' => array(32))));
check('beaver css: no output holds a character that could close the rule or open another', array() === array_filter(array_merge(array_keys($allowed), $hostile), static fn($value) => 1 !== preg_match('/^(\.fl-node-abc123 \.uniblocks-info-box \{ --uniblocks-accent:[#\w(),.% -]+; \}\n)?$/D', $accent((string) $value))));
check('beaver css: a node id that is missing or not a plain id writes nothing', array() === array_filter(array(null, '', 'abc} body{display:none', 'a b', array('abc'), 5), static fn($id) => '' !== $box(array('uniblocks_accentColor' => '16a34a', 'uniblocks_iconSize' => '64'), $id)) && $rule('--uniblocks-accent:#16a34a') === $box(array('uniblocks_accentColor' => '16a34a'), 'abc123'));

// Media: Beaver Builder's video field, or this plugin's audio file field; both store an id only, older audio modules a playlist.
foreach (array(Registry::get('audio'), Registry::get('video')) as $definition) Beaver_Module::register($definition);
$mp3   = 'https://example.test/library.mp3';
$audio = Registry::get('audio')['properties'];
$video = Registry::get('video')['properties'];
$file  = static fn($value) => Schema::normalize($audio, $props($audio, array('uniblocks_file' => $value)))['file'];
check('beaver form: a video file is a video field that can be emptied', array('default' => '', 'show_remove' => true, 'type' => 'video', 'label' => 'Video file') === $fields('uniblocks-video', 'general')['uniblocks_file']);
check('beaver form: an audio file is this plugin\'s single audio file field', array('default' => '', 'type' => Beaver::AUDIO_FIELD, 'label' => 'Audio file') === $fields('uniblocks-audio', 'general')['uniblocks_file']);
check('beaver form: the audio and video modules keep the definition order, style properties in the Style tab', array('uniblocks_file', 'uniblocks_title', 'uniblocks_cover') === array_keys($fields('uniblocks-audio', 'general')) && array('uniblocks_coverSize') === array_keys($fields('uniblocks-audio', 'style')) && array('uniblocks_source', 'uniblocks_file', 'uniblocks_externalUrl', 'uniblocks_poster', 'uniblocks_title', 'uniblocks_ratio') === array_keys($fields('uniblocks-video', 'general')) && array('uniblocks_accentColor', 'uniblocks_maxWidth') === array_keys($fields('uniblocks-video', 'style')));
check('beaver form: a media default of the definition is not passed on (the fields store ids of this site)', '' === (static function () {
	Beaver_Module::register(array('name' => 'lone', 'title' => 'Lone', 'properties' => array('song' => array('type' => 'media', 'mime' => 'audio', 'default' => array('id' => 0, 'url' => 'https://example.test/a.mp3')))));
	return array_pop(FLBuilderModel::$modules)->form['general']['sections']['general']['fields']['uniblocks_song']['default'];
})());
check('beaver props: a video field value is the id of the file', array('id' => 15) === $props($video, array('uniblocks_file' => '15'))['file'] && array('id' => 15) === $props($video, array('uniblocks_file' => 15))['file'] && array('id' => '') === $props($video, array('uniblocks_file' => ''))['file'] && null === $props($video, array())['file']);
check('beaver props: an audio file field value is the id of the file, a former playlist value a list of ids of which the first is the file', array('id' => 15) === $props($audio, array('uniblocks_file' => array(15, 16)))['file'] && array('id' => 15) === $props($audio, array('uniblocks_file' => '[15,16]'))['file'] && array('id' => 15) === $props($audio, array('uniblocks_file' => (object) array(15, 16)))['file'] && array('id' => 15) === $props($audio, array('uniblocks_file' => 15))['file']);
check('beaver props: every stored shape of one file normalizes to its id', array() === array_filter(array('15', 15, array(15), array('15', '16'), '[15]', '["15",16]', (object) array(15)), static fn($value) => array('id' => 15, 'url' => '') !== $file($value)));
check('beaver props: an emptied field, an emptied playlist and a value that is no list of ids normalize to no file', array() === array_filter(array('', array(), '[]', 'abc', '{"a":{"b":1}}', '[[15]]', 'true', '"x"', array(array(15)), array('x' => 'y'), true, false, 1.5, '-15', '0'), static fn($value) => array('id' => 0, 'url' => '') !== $file($value)) && null === $props($audio, array())['file']);
$GLOBALS['uniblocks_attachment_url'] = $mp3;
$GLOBALS['uniblocks_calls']          = array();
$markup = $html($node('uniblocks-audio', array('uniblocks_file' => array(15, 16), 'uniblocks_title' => 'Episode')));
check('beaver render: the first file of a former playlist is the audio file, its URL read from the id', false !== strpos($markup, '<audio class="uniblocks-audio__player" controls preload="none" src="' . $mp3 . '" aria-label="Episode"></audio>') && array(array(15)) === ($GLOBALS['uniblocks_calls']['wp_get_attachment_url'] ?? null));
$single = static fn($value) => $html($node('uniblocks-audio', array('uniblocks_file' => $value)));
check('beaver render: a single audio file id renders one player of that file, an emptied field nothing', 1 === substr_count($single('15'), '<audio ') && false !== strpos($single('15'), ' src="' . $mp3 . '"') && $single('15') === $single(15) && '' === $single('') && '' === $single('[]'));
check('beaver render: a former playlist saved as JSON renders one player of its first file', $single('15') === $single('[15,16]') && 1 === substr_count($single('[15,16]'), '<audio '));
$markup = $html($node('uniblocks-video', array('uniblocks_source' => 'hosted', 'uniblocks_file' => '15', 'uniblocks_ratio' => '4-3', 'uniblocks_maxWidth' => '640')));
check('beaver render: the video field value is the video file, the style values left to the instance CSS', '<div class="uniblocks-video uniblocks-video--4-3">' === $first($markup) && false !== strpos($markup, '<video class="uniblocks-video__player" controls preload="none" playsinline src="' . $mp3 . '"></video>') && false === strpos($markup, 'style=') && $rule('--uniblocks-video-max-width:640px', '.uniblocks-video') === $css($node('uniblocks-video', array('uniblocks_maxWidth' => '640'))));
$GLOBALS['uniblocks_attachment_url'] = '';
check('beaver render: an id that does not resolve, an emptied field and a node without settings render nothing', '' === $html($node('uniblocks-audio', array('uniblocks_file' => array(15)))) && '' === $html($node('uniblocks-audio', array('uniblocks_file' => ''))) && '' === $html($node('uniblocks-audio')) && '' === $html($node('uniblocks-video', array('uniblocks_file' => ''))));
check('beaver render: an external video needs no file', false !== strpos($html($node('uniblocks-video', array('uniblocks_source' => 'external', 'uniblocks_externalUrl' => 'https://youtu.be/dQw4w9WgXcQ', 'uniblocks_file' => ''))), ' data-uniblocks-video="youtube:dQw4w9WgXcQ" '));

// Template library: the Uniblocks layouts in Beaver Builder's layout templates, nodes only for the picked one; a catalog served by the HTTP stand-in.
require_once __DIR__ . '/stand-ins/http.php';
require_once __DIR__ . '/stand-ins/layouts.php';
uniblocks_shipped(array('zz-plain' => array('name' => 'zz-plain', 'title' => 'Plain', 'sections' => array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'Hi')))))))));
$hooks   = $GLOBALS['uniblocks_hooks'];
$options = $GLOBALS['uniblocks_options'];
$base    = 'https://pack.test/beaver/';
$doc     = json_encode(array('name' => 'p0001', 'title' => 'Page 0001', 'sections' => array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'Hi'))))))));
$served  = array($base . 'catalog.json' => json_encode(array('layouts' => array(array('name' => 'p0001', 'title' => 'Page 0001', 'category' => 'services', 'components' => array('heading'), 'thumbnail' => 'thumbs/p0001.webp', 'document' => 'layouts/p0001.json', 'sha256' => hash('sha256', $doc))))), $base . 'layouts/p0001.json' => $doc);
$GLOBALS['uniblocks_hooks']['pre_http_request']          = array(10 => array(static fn($preempt, $args, $url) => isset($served[$url]) ? array('response' => array('code' => 200), 'body' => $served[$url]) : array('response' => array('code' => 404), 'body' => '')));
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => $base));
$GLOBALS['uniblocks_calls']                              = array();
Layouts::flush();
$nodes = Beaver::fragment(Layouts::sections(json_decode($doc, true)));
$types = array_map(static fn($node) => 'module' === $node->type ? $node->settings->type : $node->type, array_values($nodes));
check('beaver fragment: the sections as new Beaver Builder nodes, nothing saved', array('row', 'column-group', 'column', 'uniblocks-heading') === $types && array() === ($GLOBALS['uniblocks_calls']['FLBuilderModel'] ?? array()));
$listed = Beaver::templates(array('core' => (object) array('name' => 'Core')), 'layout');
$entry  = $listed[Beaver::TEMPLATE . 'p0001'] ?? null;
check('beaver templates: shipped and catalog layouts join the layout templates in the group "Import template", with the catalog thumbnail and category and no nodes; other types are untouched', isset($listed['core'], $listed[Beaver::TEMPLATE . 'zz-plain']) && $entry && 'Import template' === $entry->group && $base . 'thumbs/p0001.webp' === $entry->image && array('services' => 'Services') === $entry->category && array() === array_filter($listed, static fn($template) => isset($template->nodes)) && array() === Beaver::templates(array(), 'row'));
$picked  = Beaver::pick(false, array('index' => Beaver::TEMPLATE . 'p0001', 'append' => '1'));
$applied = array_filter(Beaver::templates(array(), 'layout'), static fn($template) => isset($template->nodes));
check('beaver pick: a picked Uniblocks template returns false and only its entry gets its nodes; any other template passes through', false === $picked && array(Beaver::TEMPLATE . 'p0001') === array_keys($applied) && $types === array_map(static fn($node) => 'module' === $node->type ? $node->settings->type : $node->type, array_values(reset($applied)->nodes)) && 'x' === Beaver::pick('x', array('index' => Beaver::TEMPLATE . 'p0001')) && false === Beaver::pick(false, array('index' => 3)));
check('beaver pick: a layout with the theme chrome leaves the page template alone', !isset($GLOBALS['uniblocks_meta']['_wp_page_template']));
uniblocks_shipped(array('zz-whole' => array('name' => 'zz-whole', 'title' => 'Whole', 'chrome' => 'none', 'sections' => array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'Hi')))))))));
$GLOBALS['uniblocks_post_type'] = 'post';
Beaver::pick(false, array('index' => Beaver::TEMPLATE . 'zz-whole', 'append' => '1'));
$post = $GLOBALS['uniblocks_meta']['_wp_page_template'] ?? null;
$GLOBALS['uniblocks_calls'] = array();
Beaver::reload();
$GLOBALS['uniblocks_beaver_active'] = true;
Beaver::reload();
$quiet = $GLOBALS['uniblocks_calls']['wp_add_inline_script'] ?? null;
unset($GLOBALS['uniblocks_post_type']);
Beaver::pick(false, array('index' => Beaver::TEMPLATE . 'zz-whole', 'append' => '1'));
Beaver::reload();
$script = $GLOBALS['uniblocks_calls']['wp_add_inline_script'][0] ?? array();
unset($GLOBALS['uniblocks_beaver_active']);
check('beaver pick: a whole-page layout (chrome none) puts a page, not a post, on the canvas template, and the builder reloads after applying it to a page', null === $post && null === $quiet && 'uniblocks-canvas' === ($GLOBALS['uniblocks_meta']['_wp_page_template'] ?? '') && 'fl-builder-system' === ($script[0] ?? '') && str_contains($script[1] ?? '', '["' . Beaver::TEMPLATE . 'zz-whole"]') && str_contains($script[1], 'window.top.location.reload()'));
unset($GLOBALS['uniblocks_meta']['_wp_page_template']);
$GLOBALS['uniblocks_hooks']   = $hooks;
$GLOBALS['uniblocks_options'] = $options;
Layouts::flush();
uniblocks_shipped(null);
