<?php
/**
 * Elementor adapter tests, against the stand-ins of `tests/stand-ins/builders.php`:
 * the controls generated from a definition (types, tabs and sections, the
 * `selectors` of style properties, Global Colors, responsive registration,
 * the media library control of a media file), the value translation before
 * rendering and the native style delivery.
 *
 * @package Uniblocks
 */

use Elementor\Controls_Manager;
use Elementor\Plugin;
use Uniblocks\Adapters\Adapter;
use Uniblocks\Adapters\Elementor;
use Uniblocks\Adapters\Elementor_Widget;
use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

check('elementor widget: every property type has a control type', array() === array_diff(Registry::TYPES, array_keys((new ReflectionClassConstant(Elementor_Widget::class, 'CONTROL_TYPES'))->getValue())));
$widget = static fn(string $name, array $settings = array()) => new Elementor_Widget(array('settings' => $settings), array('component' => $name));
$output = static function (Elementor_Widget $widget): string {
	ob_start();
	$widget->render_content();
	return (string) ob_get_clean();
};
$first  = static fn(string $html) => substr($html, 0, (int) strpos($html, "\n"));
$pick   = static fn(array $controls, string $key) => array_map(static fn($control) => $control[$key] ?? null, $controls);

// A definition no real component has: plain colours and numbers next to style ones, and a repeater.
$fixture = array(
	'name'       => 'fixture',
	'title'      => 'Fixture',
	'properties' => array(
		'tone'  => array('type' => 'color', 'label' => 'Tone', 'default' => '#336699'),
		'gap'   => array('type' => 'number', 'label' => 'Gap', 'unit' => 'px', 'min' => 0, 'max' => 10, 'default' => 2),
		'ink'   => array('type' => 'color', 'label' => 'Ink', 'default' => '#000000', 'cssVar' => '--uniblocks-ink'),
		'ratio' => array('type' => 'number', 'label' => 'Ratio', 'step' => 0.1, 'cssVar' => '--uniblocks-ratio'),
		'rows'  => array('type' => 'repeater', 'label' => 'Rows', 'titleField' => 'name', 'fields' => array('name' => array('type' => 'text', 'label' => 'Name'), 'shade' => array('type' => 'color', 'label' => 'Shade'))),
		'wide'  => array('type' => 'boolean', 'label' => 'Wide', 'default' => true),
		'more'  => array('type' => 'link', 'label' => 'More', 'default' => array('url' => 'https://example.test/', 'newTab' => true)),
	),
);
$fixed   = $widget('accordion');
(function () use ($fixture) {
	$this->definition = $fixture;
})->call($fixed);

// Contract and widget identity.
$box      = $widget('info-box');
$controls = $box->get_controls();
check('elementor: implements the adapter contract and is listed in Engine::ADAPTERS', is_subclass_of(Elementor::class, Adapter::class) && in_array(Elementor::class, Engine::ADAPTERS, true) && 'elementor' === Elementor::slug());
check('elementor: without Elementor the adapter is unavailable and has nothing to report', false === Elementor::is_available() && '' === Elementor::notice());
check('elementor widget: name, title and category come from the definition, the icon is the plugin cube', 'uniblocks-info-box' === $box->get_name() && 'Info Box' === $box->get_title() && Elementor::ICON === $box->get_icon() && array('uniblocks') === $box->get_categories());
check('elementor widget: style and script handles are the component assets', array('uniblocks-info-box') === $box->get_style_depends() && array() === $box->get_script_depends() && array('uniblocks-accordion') === $widget('accordion')->get_script_depends());
$thrown = '';
try {
	$widget('nope');
} catch (\Exception $e) {
	$thrown = $e->getMessage();
}
check('elementor widget: an unknown component throws, so Elementor skips the element', 'Unknown Uniblocks component.' === $thrown);

// A new plugin version clears Elementor's generated CSS.
$GLOBALS['uniblocks_hooks'] = array();
$GLOBALS['uniblocks_calls'] = array();
Elementor::init();
check('elementor: init() hooks the category, the widgets, the upgrade listener, the editor icon CSS, the slot editor script, the layouts panel and the feature notice, and calls nothing by itself', array('uniblocks_upgraded', 'elementor/elements/categories_registered', 'elementor/widgets/register', 'elementor/editor/after_enqueue_styles', 'elementor/editor/before_enqueue_scripts', 'elementor/editor/after_enqueue_scripts', 'uniblocks_layout_slots', 'admin_notices') === array_keys($GLOBALS['uniblocks_hooks']) && 1 === count($GLOBALS['uniblocks_hooks']['uniblocks_upgraded'][10]) && array() === $GLOBALS['uniblocks_calls']);
check('elementor: without nested elements layouts with a slot item are kept off Elementor only', false === apply_filters('uniblocks_layout_slots', true, 'elementor') && true === apply_filters('uniblocks_layout_slots', true, 'gutenberg'));
do_action('uniblocks_upgraded', '0.1.0', '0.2.0');
check('elementor: the upgrade listener does nothing while Elementor has no plugin instance', null === Plugin::$instance && array('do_action') === array_keys($GLOBALS['uniblocks_calls']));
Plugin::instance();
do_action('uniblocks_upgraded', '0.1.0', '0.2.0');
check('elementor: a new plugin version clears the generated CSS through the files manager', array(array()) === ($GLOBALS['uniblocks_calls']['Elementor\\Files_Manager_Stand_In::clear_cache'] ?? null));
Plugin::$instance              = null;

// The category shows the full brand; the editor keeps its promos.
check('elementor: the category of the components is titled with the full brand name', array('title' => 'Uniblocks', 'icon' => Elementor::ICON) === Elementor::category());
$manager = new \Elementor\Elements_Manager();
do_action('elementor/elements/categories_registered', $manager);
check('elementor: the category hook registers the brand under the slug the widgets declare', array('uniblocks' => array('title' => 'Uniblocks', 'icon' => Elementor::ICON)) === $manager->categories && array_keys($manager->categories) === $box->get_categories());
$can                              = $GLOBALS['uniblocks_user_can'];
$asked                            = array();
$GLOBALS['uniblocks_user_can'] = static function ($cap, ...$args) use (&$asked) { $asked[] = array($cap, ...$args); return 12 === ($args[0] ?? 0); };
Plugin::$instance                 = (object) array('editor' => new class { public function get_post_id() { return 12; } });
$GLOBALS['uniblocks_calls']    = array();
do_action('elementor/editor/after_enqueue_scripts');
$enqueued = $GLOBALS['uniblocks_calls'];
Plugin::$instance->editor         = new class { public function get_post_id() { return 13; } };
$GLOBALS['uniblocks_calls']    = array();
Elementor::layouts_script();
check('elementor: the editor of a post the user can edit gets the layouts panel script (after the top bar package, with wp-api-fetch) and its style; any other post nothing', array(array('edit_post', 12), array('edit_post', 13)) === $asked && 'uniblocks-elementor-layouts' === $enqueued['wp_enqueue_script'][0][0] && str_ends_with($enqueued['wp_enqueue_script'][0][1], 'assets/js/elementor-layouts.js') && array('elementor-v2-editor-app-bar', 'wp-api-fetch', 'wp-i18n') === $enqueued['wp_enqueue_script'][0][2] && str_ends_with($enqueued['wp_enqueue_style'][0][1], 'assets/css/elementor-layouts.css') && is_file(UNIBLOCKS_PATH . 'assets/js/elementor-layouts.js') && is_file(UNIBLOCKS_PATH . 'assets/css/elementor-layouts.css') && array() === $GLOBALS['uniblocks_calls']);
Plugin::$instance                 = null;
$GLOBALS['uniblocks_user_can'] = $can;
$GLOBALS['uniblocks_calls']    = array();
$GLOBALS['uniblocks_hooks']    = array();

// Sections and tabs.
check('elementor controls: a content section, then a Style section for the style properties', array('section_content', 'media', 'icon', 'image', 'title', 'titleTag', 'titleWeight', 'titleLineHeight', 'text', 'link', 'linkLabel', 'alignment', 'variant', 'iconShape', 'textMobile', 'section_style', 'titleColor', 'titleGap', 'titleGap_tablet', 'titleGap_mobile', 'titleSize', 'titleSize_tablet', 'titleSize_mobile', 'textColor', 'textSize', 'textSize_tablet', 'textSize_mobile', 'accentColor', 'iconSize', 'iconSize_tablet', 'iconSize_mobile', 'iconPadding', 'iconPadding_tablet', 'iconPadding_mobile', 'iconBorderWidth', 'iconBorderWidth_tablet', 'iconBorderWidth_mobile', 'iconBorderColor', 'backgroundColor', 'imageHeight', 'imageHeight_tablet', 'imageHeight_mobile', 'tilePadding', 'tilePadding_tablet', 'tilePadding_mobile', 'uniblocks_section_effects', 'wrapperLink', 'wrapperLinkLabel', 'sticky', 'stickyOffset', 'visibility') === array_keys($controls));
check('elementor controls: the content section sits in the content tab under the widget title', array('type' => Controls_Manager::SECTION, 'label' => 'Info Box', 'tab' => Controls_Manager::TAB_CONTENT, 'name' => 'section_content') === $controls['section_content']);
check('elementor controls: the Style section sits in the style tab', array('type' => Controls_Manager::SECTION, 'label' => 'Style', 'tab' => Controls_Manager::TAB_STYLE, 'name' => 'section_style') === $controls['section_style']);
check('elementor controls: content properties are in the content tab, style properties in the style tab', array('content' => array('section_content', 'media', 'icon', 'image', 'title', 'titleTag', 'titleWeight', 'titleLineHeight', 'text', 'link', 'linkLabel', 'alignment', 'variant', 'iconShape', 'textMobile'), 'style' => array('section_style', 'titleColor', 'titleGap', 'titleGap_tablet', 'titleGap_mobile', 'titleSize', 'titleSize_tablet', 'titleSize_mobile', 'textColor', 'textSize', 'textSize_tablet', 'textSize_mobile', 'accentColor', 'iconSize', 'iconSize_tablet', 'iconSize_mobile', 'iconPadding', 'iconPadding_tablet', 'iconPadding_mobile', 'iconBorderWidth', 'iconBorderWidth_tablet', 'iconBorderWidth_mobile', 'iconBorderColor', 'backgroundColor', 'imageHeight', 'imageHeight_tablet', 'imageHeight_mobile', 'tilePadding', 'tilePadding_tablet', 'tilePadding_mobile')) === array_map('array_keys', array('content' => array_filter($controls, static fn($control) => 'content' === $control['tab']), 'style' => array_filter($controls, static fn($control) => 'style' === $control['tab']))));
check('elementor controls: each control belongs to the section it was added in', array('section_content' => 14, 'section_style' => 29, 'uniblocks_section_effects' => 5) === array_count_values(array_filter($pick($controls, 'section'))));
check('elementor controls: control ids are the property names', array() === array_diff(array_keys(without_entrance(Registry::get('info-box')['properties'])), array_keys($controls)) && array_keys($controls) === array_values($pick($controls, 'name')));
check('elementor controls: the control type of each property type', array('media' => 'select', 'icon' => 'select2', 'image' => 'media', 'title' => 'text', 'titleTag' => 'select', 'titleWeight' => 'select', 'titleLineHeight' => 'select', 'text' => 'wysiwyg', 'link' => 'url', 'linkLabel' => 'text', 'alignment' => 'select', 'variant' => 'select', 'iconShape' => 'select', 'textMobile' => 'select', 'titleColor' => 'color', 'titleGap' => 'number', 'titleGap_tablet' => 'number', 'titleGap_mobile' => 'number', 'titleSize' => 'number', 'titleSize_tablet' => 'number', 'titleSize_mobile' => 'number', 'textColor' => 'color', 'textSize' => 'number', 'textSize_tablet' => 'number', 'textSize_mobile' => 'number', 'accentColor' => 'color', 'iconSize' => 'number', 'iconSize_tablet' => 'number', 'iconSize_mobile' => 'number', 'iconPadding' => 'number', 'iconPadding_tablet' => 'number', 'iconPadding_mobile' => 'number', 'iconBorderWidth' => 'number', 'iconBorderWidth_tablet' => 'number', 'iconBorderWidth_mobile' => 'number', 'iconBorderColor' => 'color', 'backgroundColor' => 'color', 'imageHeight' => 'number', 'imageHeight_tablet' => 'number', 'imageHeight_mobile' => 'number', 'tilePadding' => 'number', 'tilePadding_tablet' => 'number', 'tilePadding_mobile' => 'number', 'wrapperLink' => 'url', 'wrapperLinkLabel' => 'text', 'sticky' => 'select', 'stickyOffset' => 'number', 'visibility' => 'select') === array_diff($pick($controls, 'type'), array('section')));
check('elementor controls: labels, defaults and options come from the definition', 'Title' === $controls['title']['label'] && 'Info box title' === $controls['title']['default'] && array('icon' => 'Icon', 'image' => 'Image', 'none' => 'None') === $controls['media']['options'] && 'icon' === $controls['media']['default'] && Icons::options() === $controls['icon']['options'] && 'star' === $controls['icon']['default']);
check('elementor controls: content controls carry no selectors', array() === array_filter($controls, static fn($control) => 'content' === $control['tab'] && isset($control['selectors'])));

// Style colour.
$accent = $controls['accentColor'];
check('elementor style colour: selectors write the variable on the component root inside the widget wrapper', array('{{WRAPPER}} .uniblocks-info-box' => '--uniblocks-accent: {{VALUE}};') === $accent['selectors']);
check('elementor style colour: Global Colors and alpha stay on (no override of Elementor\'s defaults)', !array_key_exists('global', $accent) && !array_key_exists('alpha', $accent));
check('elementor style colour: one plain control with the label and the default of the property', array('type' => 'color', 'label' => 'Accent color', 'default' => '', 'selectors' => array('{{WRAPPER}} .uniblocks-info-box' => '--uniblocks-accent: {{VALUE}};'), 'tab' => 'style', 'section' => 'section_style', 'name' => 'accentColor') === $accent && !isset($accent['responsive'], $controls['accentColor_tablet']));
check('elementor style colour: the accordion accent colour is a style control on its own root', array('{{WRAPPER}} .uniblocks-accordion' => '--uniblocks-accent: {{VALUE}};') === $widget('accordion')->get_controls('accentColor')['selectors'] && 'style' === $widget('accordion')->get_controls('accentColor')['tab'] && array('section_content', 'items', 'allowMultiple', 'titleTag', 'section_style', 'accentColor', 'textColor', 'uniblocks_section_effects', 'sticky', 'stickyOffset', 'visibility') === array_keys($widget('accordion')->get_controls()));

// Style number.
$size = $controls['iconSize'];
check('elementor style number: registered as a responsive control, one per device, the desktop one under the property name', array('titleGap' => array('max' => 'desktop'), 'titleGap_tablet' => array('max' => 'tablet'), 'titleGap_mobile' => array('max' => 'mobile'), 'titleSize' => array('max' => 'desktop'), 'titleSize_tablet' => array('max' => 'tablet'), 'titleSize_mobile' => array('max' => 'mobile'), 'textSize' => array('max' => 'desktop'), 'textSize_tablet' => array('max' => 'tablet'), 'textSize_mobile' => array('max' => 'mobile'), 'iconSize' => array('max' => 'desktop'), 'iconSize_tablet' => array('max' => 'tablet'), 'iconSize_mobile' => array('max' => 'mobile'), 'iconPadding' => array('max' => 'desktop'), 'iconPadding_tablet' => array('max' => 'tablet'), 'iconPadding_mobile' => array('max' => 'mobile'), 'iconBorderWidth' => array('max' => 'desktop'), 'iconBorderWidth_tablet' => array('max' => 'tablet'), 'iconBorderWidth_mobile' => array('max' => 'mobile'), 'imageHeight' => array('max' => 'desktop'), 'imageHeight_tablet' => array('max' => 'tablet'), 'imageHeight_mobile' => array('max' => 'mobile'), 'tilePadding' => array('max' => 'desktop'), 'tilePadding_tablet' => array('max' => 'tablet'), 'tilePadding_mobile' => array('max' => 'mobile')) === array_filter($pick($controls, 'responsive')));
check('elementor style number: selectors write the value followed by the unit', array('{{WRAPPER}} .uniblocks-info-box' => '--uniblocks-info-box-icon-size: {{VALUE}}px;') === $size['selectors'] && $size['selectors'] === $controls['iconSize_mobile']['selectors']);
check('elementor style number: bounds, step, the unit in the label and an empty default', array('responsive' => array('max' => 'desktop'), 'min' => 16, 'max' => 200, 'step' => 2, 'label' => 'Icon size (px)', 'type' => 'number', 'default' => '', 'selectors' => array('{{WRAPPER}} .uniblocks-info-box' => '--uniblocks-info-box-icon-size: {{VALUE}}px;'), 'tab' => 'style', 'section' => 'section_style', 'name' => 'iconSize') === $size);
$image = $widget('image')->get_controls();
check('elementor style number: the image maximum width moves to the style tab, unset by default', array('section_content', 'image', 'alt', 'caption', 'link', 'alignment', 'section_style', 'maxWidth', 'maxWidth_tablet', 'maxWidth_mobile', 'height', 'height_tablet', 'height_mobile', 'radius', 'radius_tablet', 'radius_mobile', 'frameColor', 'uniblocks_section_effects', 'tooltipText', 'tooltipPosition', 'sticky', 'stickyOffset', 'visibility') === array_keys($image) && array('{{WRAPPER}} .uniblocks-image' => '--uniblocks-image-max-width: {{VALUE}}px;') === $image['maxWidth']['selectors'] && '' === $image['maxWidth']['default'] && 50 === $image['maxWidth']['min']);

// Plain colours and numbers keep today's behaviour.
$plain = $fixed->get_controls();
check('elementor controls: a colour without a cssVar keeps Global Colors and alpha off, in the content tab, without selectors', array('alpha' => false, 'global' => array('active' => false), 'type' => 'color', 'label' => 'Tone', 'default' => '#336699', 'tab' => 'content', 'section' => 'section_content', 'name' => 'tone') === $plain['tone']);
check('elementor controls: a number without a cssVar is one plain content control', array('min' => 0, 'max' => 10, 'label' => 'Gap (px)', 'type' => 'number', 'default' => 2, 'tab' => 'content', 'section' => 'section_content', 'name' => 'gap') === $plain['gap'] && !isset($plain['gap_tablet']));
check('elementor controls: a style colour with a default keeps it, a style number without a unit writes the bare value', '#000000' === $plain['ink']['default'] && array('{{WRAPPER}} .uniblocks-fixture' => '--uniblocks-ink: {{VALUE}};') === $plain['ink']['selectors'] && array('{{WRAPPER}} .uniblocks-fixture' => '--uniblocks-ratio: {{VALUE}};') === $plain['ratio']['selectors'] && 'Ratio' === $plain['ratio']['label'] && 0.1 === $plain['ratio']['step']);
check('elementor controls: style properties leave the content order, wherever the definition lists them', array('section_content', 'tone', 'gap', 'rows', 'wide', 'more', 'section_style', 'ink', 'ratio', 'ratio_tablet', 'ratio_mobile') === array_keys($plain));
check('elementor controls: a repeater holds one control per field, a colour field without Global Colors or selectors', array('name', 'shade') === array_keys($plain['rows']['fields']) && 'text' === $plain['rows']['fields']['name']['type'] && array('alpha' => false, 'global' => array('active' => false), 'type' => 'color', 'label' => 'Shade', 'default' => '', 'name' => 'shade') === $plain['rows']['fields']['shade'] && '{{{ name }}}' === $plain['rows']['title_field'] && array() === $plain['rows']['default']);
check('elementor controls: a switcher returns yes, a link default carries Elementor\'s new-tab flag', 'yes' === $plain['wide']['return_value'] && 'yes' === $plain['wide']['default'] && array('url' => 'https://example.test/', 'newTab' => true, 'is_external' => 'on') === $plain['more']['default']);

// A section only when it has properties.
$tabs = static function (array $properties) use ($widget, $pick): array {
	$lone = $widget('accordion');
	(fn() => $this->definition = array('name' => 'lone', 'title' => 'Lone', 'properties' => $properties))->call($lone);
	return $pick($lone->get_controls(), 'tab');
};
check('elementor controls: a definition with only style properties registers exactly the style section', array('section_style' => 'style', 'height' => 'style', 'height_tablet' => 'style', 'height_mobile' => 'style') === $tabs(array('height' => array('type' => 'number', 'label' => 'Height', 'unit' => 'px', 'cssVar' => '--uniblocks-lone-height'))));
check('elementor controls: a definition with only content properties registers exactly the content section', array('section_content' => 'content', 'label' => 'content') === $tabs(array('label' => array('type' => 'text', 'label' => 'Label'))));

// Value translation and rendering.
$settings = array(
	'media'       => 'image',
	'image'       => array('url' => 'https://example.test/a.jpg', 'id' => '', 'size' => '', 'alt' => 'Stored', 'source' => 'library'),
	'title'       => 'Fast setup',
	'text'        => '',
	'link'        => array('url' => 'https://example.test/go', 'is_external' => 'on', 'nofollow' => 'on', 'custom_attributes' => ''),
	'linkLabel'   => 'Learn more',
	'alignment'   => 'left',
	'accentColor' => '#16a34a',
	'iconSize'    => 64,
	'__globals__' => array('accentColor' => 'globals/colors?id=primary'),
);
$html     = $output($widget('info-box', $settings));
check('elementor render: a media control value becomes the image', false !== strpos($html, '<div class="uniblocks-info-box__media"><img src="https://example.test/a.jpg" alt="" class="uniblocks-info-box__image" loading="lazy"></div>'));
check('elementor render: a URL control value becomes the link, is_external opening a new tab', false !== strpos($html, '<a class="uniblocks-info-box__link" href="https://example.test/go" target="_blank" rel="noopener nofollow">Learn more</a>'));
check('elementor render: a link that is not external stays in the same tab', false !== strpos($output($widget('info-box', array('link' => array('url' => 'https://example.test/go', 'is_external' => '', 'nofollow' => '')) + $settings)), '<a class="uniblocks-info-box__link" href="https://example.test/go">Learn more</a>'));
check('elementor render: a switcher value becomes the boolean', '<div class="uniblocks-accordion" data-uniblocks-multiple>' === $first($output($widget('accordion', array('allowMultiple' => 'yes')))) && '<div class="uniblocks-accordion">' === $first($output($widget('accordion', array('allowMultiple' => '')))));
check('elementor render: repeater rows are translated and rendered', 2 === substr_count($output($widget('accordion', array('items' => array(array('_id' => 'a1', 'title' => 'A', 'content' => 'x'), array('_id' => 'b2', 'title' => 'B', 'content' => 'y'))))), '<details') && false === strpos($output($widget('accordion', array('items' => array(array('_id' => 'a1', 'title' => 'A'))))), 'a1'));
check('elementor render: the style values are left to Elementor\'s CSS, the root carries no style attribute', '<div class="uniblocks-info-box uniblocks-info-box--left">' === $first($html) && false === strpos($html, 'style=') && false === strpos($html, '--uniblocks-') && false === strpos($html, '16a34a'));
check('elementor render: the output is the engine\'s, with native style', Renderer::render('info-box', array('link' => array('url' => 'https://example.test/go', 'newTab' => true, 'nofollow' => true)) + $settings, '', true) === $html && Renderer::render('info-box', array('link' => array('url' => 'https://example.test/go', 'newTab' => true, 'nofollow' => true)) + $settings) !== $html);
check('elementor render: a colour is passed on as stored and a widget without settings renders the defaults', '<div class="uniblocks-accordion">' === $first($output($widget('accordion', array('accentColor' => '#16a34a')))) && Renderer::render('info-box', array(), '', true) === $output($widget('info-box')));
$GLOBALS['uniblocks_elementor_globals'] = array('globals/colors?id=primary' => array('value' => '#6EC1E4CC'));
check('elementor render: a Global Color resolves to its hex through Elementor\'s globals endpoint', false !== strpos($output($widget('info-box', array('title' => 'T', 'titleColor' => '', '__globals__' => array('titleColor' => 'globals/colors?id=primary')))), 'uniblocks-info-box--title-custom'));

// Media: Elementor's media control, opened on the kind of file; its stored value needs no translation.
$mp3   = 'https://example.test/a.mp3';
$audio = $widget('audio')->get_controls();
$video = $widget('video')->get_controls();
check('elementor controls: a media file is a media control limited to its kind of file, in the content tab', array('media_types' => array('audio'), 'default' => array(), 'type' => Controls_Manager::MEDIA, 'label' => 'Audio file', 'tab' => 'content', 'section' => 'section_content', 'name' => 'file') === $audio['file'] && array('video') === $video['file']['media_types'] && 'media' === $video['file']['type']);
check('elementor controls: an image keeps the media control without a kind of file (Elementor\'s default: image)', 'media' === $audio['cover']['type'] && !isset($audio['cover']['media_types'], $video['poster']['media_types']));
check('elementor controls: the audio and video widgets keep the definition order, style properties in the style tab', array('section_content', 'file', 'title', 'cover', 'section_style', 'coverSize', 'coverSize_tablet', 'coverSize_mobile', 'uniblocks_section_effects', 'sticky', 'stickyOffset', 'visibility') === array_keys($audio) && array('section_content', 'source', 'file', 'externalUrl', 'poster', 'title', 'ratio', 'section_style', 'accentColor', 'maxWidth', 'maxWidth_tablet', 'maxWidth_mobile', 'uniblocks_section_effects', 'sticky', 'stickyOffset', 'visibility') === array_keys($video));
check('elementor controls: a media default of the definition is passed on', array('id' => 0, 'url' => $mp3) === (function () use ($mp3) {
	$this->definition = array('name' => 'lone', 'title' => 'Lone', 'properties' => array('song' => array('type' => 'media', 'mime' => 'audio', 'default' => array('id' => 0, 'url' => $mp3))));
	return $this->get_controls('song')['default'];
})->call($widget('accordion')));
$stored = array('url' => $mp3, 'id' => '', 'size' => '', 'alt' => '', 'source' => 'library');
check('elementor render: a media control value becomes the file', false !== strpos($output($widget('audio', array('file' => $stored, 'title' => 'Episode'))), '<audio class="uniblocks-audio__player" controls preload="none" src="' . $mp3 . '" aria-label="Episode"></audio>') && Renderer::render('audio', array('file' => array('id' => 0, 'url' => $mp3)), '', true) === $output($widget('audio', array('file' => $stored))));
$GLOBALS['uniblocks_attachment_url'] = 'https://example.test/library.mp3';
check('elementor render: a file of the media library is read from its id', false !== strpos($output($widget('audio', array('file' => array('id' => 15) + $stored))), ' src="https://example.test/library.mp3"'));
$GLOBALS['uniblocks_attachment_url'] = '';
check('elementor render: an emptied media control renders nothing', '' === $output($widget('audio', array('file' => array('url' => '', 'id' => '', 'size' => '')))) && '' === $output($widget('audio')) && '' === $output($widget('video', array('source' => 'hosted', 'file' => array('url' => '', 'id' => '')))));

