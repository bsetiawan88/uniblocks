<?php
/**
 * Engine feature controls (F1, link) in each builder: where the controls sit, their names and types, the translation
 * of the builder's stored link before rendering, and the editor data of Gutenberg.
 *
 * @package Uniblocks
 */

use Elementor\Controls_Manager;
use Uniblocks\Adapters\Beaver_Module;
use Uniblocks\Adapters\Elementor_Widget;
use Uniblocks\Adapters\Gutenberg;
use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;

$_SERVER['REQUEST_URI'] = '/blog/hello/';
$feature = array('wrapperLink', 'wrapperLinkLabel');

// Elementor: a section of its own in the Advanced tab, only for a component with a feature.
$widget   = static fn(string $name, array $settings = array()) => new Elementor_Widget(array('settings' => $settings), array('component' => $name));
$output   = static function (Elementor_Widget $widget): string {
	ob_start();
	$widget->render_content();
	return (string) ob_get_clean();
};
$controls = $widget('info-box')->get_controls();
check('elementor features: a Uniblocks Effects section in the Advanced tab', array('type' => Controls_Manager::SECTION, 'label' => 'Uniblocks Effects', 'tab' => Controls_Manager::TAB_ADVANCED, 'name' => 'uniblocks_section_effects') === $controls['uniblocks_section_effects']);
check('elementor features: the link controls are the last ones, a URL and a text control, in that section', array_merge(array('uniblocks_section_effects'), $feature, array('sticky', 'stickyOffset', 'visibility')) === array_slice(array_keys($controls), -6) && 'url' === $controls['wrapperLink']['type'] && 'text' === $controls['wrapperLinkLabel']['type'] && array_fill_keys(array_merge($feature, array('sticky', 'stickyOffset', 'visibility')), 'uniblocks_section_effects') === array_intersect_key(array_map(static fn($control) => $control['section'] ?? null, $controls), array_flip(array_merge($feature, array('sticky', 'stickyOffset', 'visibility')))));
check('elementor features: the content section does not hold them', array() === array_intersect($feature, array_keys(array_filter($controls, static fn($control) => 'section_content' === ($control['section'] ?? null)))));
check('elementor features: a component without a feature has no empty section', array() === array_intersect(array_keys($widget('back-to-top')->get_controls()), array_merge($feature, array('uniblocks_section_effects'))));
$html = $output($widget('info-box', array('title' => 'New', 'wrapperLink' => array('url' => 'https://example.test/go', 'is_external' => 'on', 'nofollow' => 'on'), 'wrapperLinkLabel' => 'Go')));
check('elementor features: the stored link wraps the widget, a new tab and nofollow included', str_contains($html, '<div class="uniblocks-linked">') && str_contains($html, '<a class="uniblocks-linked__overlay" href="https://example.test/go" target="_blank" rel="noopener nofollow" aria-label="Go"></a>'));
check('elementor features: without a link the widget renders as before', !str_contains($output($widget('info-box', array('title' => 'New', 'wrapperLink' => array('url' => '', 'is_external' => '')))), 'uniblocks-linked'));
$hidden = $widget('info-box', array('title' => 'New', 'visibility' => 'hide-tablet-mobile', 'sticky' => 'top'));
$html   = $output($hidden);
check('elementor features: the hide classes go to the widget wrapper after sticky, the component root has none', array('class' => array('uniblocks-sticky uniblocks-sticky--top uniblocks-hide-tablet uniblocks-hide-mobile')) === $hidden->get_render_attributes('_wrapper') && !str_contains($html, 'uniblocks-hide'));
$shown = $widget('info-box', array('title' => 'New', 'visibility' => 'always'));
$output($shown);
check('elementor features: always gives the wrapper nothing', array() === $shown->get_render_attributes('_wrapper'));

// Beaver Builder: an Effects tab, settings named uniblocks_<property>.
$saved                          = FLBuilderModel::$modules;
FLBuilderModel::$modules        = array();
foreach (array('info-box', 'accordion', 'back-to-top') as $name) Beaver_Module::register(Registry::get($name));
$form = FLBuilderModel::$modules['uniblocks-info-box']->form;
check('beaver features: an Effects tab after the Style tab', array('general', 'style', 'effects') === array_keys($form) && 'Effects' === $form['effects']['title']);
check('beaver features: uniblocks_wrapperLink is a link field with target and nofollow, the label a text field', array('uniblocks_wrapperLink', 'uniblocks_wrapperLinkLabel', 'uniblocks_sticky', 'uniblocks_stickyOffset', 'uniblocks_visibility') === array_keys($form['effects']['sections']['general']['fields']) && 'link' === $form['effects']['sections']['general']['fields']['uniblocks_wrapperLink']['type'] && true === $form['effects']['sections']['general']['fields']['uniblocks_wrapperLink']['show_target'] && true === $form['effects']['sections']['general']['fields']['uniblocks_wrapperLink']['show_nofollow'] && 'text' === $form['effects']['sections']['general']['fields']['uniblocks_wrapperLinkLabel']['type']);
check('beaver features: the General tab does not hold them', array() === array_intersect(array('uniblocks_wrapperLink', 'uniblocks_wrapperLinkLabel'), array_keys($form['general']['sections']['general']['fields'])));
check('beaver features: a component without a feature has no Effects tab', !isset(FLBuilderModel::$modules['uniblocks-back-to-top']->form['effects']));
$module           = FLBuilderModel::create_module_instance('uniblocks-info-box');
$module->node     = 'abc123';
$module->settings = (object) array('uniblocks_title' => 'New', 'uniblocks_wrapperLink' => 'https://example.test/go', 'uniblocks_wrapperLink_target' => '_blank', 'uniblocks_wrapperLink_nofollow' => 'yes', 'uniblocks_wrapperLinkLabel' => 'Go');
$html             = (string) call_user_func($module->render, $module->settings, $module);
check('beaver features: the stored link, target and nofollow wrap the module', str_contains($html, '<a class="uniblocks-linked__overlay" href="https://example.test/go" target="_blank" rel="noopener nofollow" aria-label="Go"></a>'));
$module->settings = (object) array('uniblocks_title' => 'New', 'uniblocks_visibility' => 'hide-mobile');
check('beaver features: the hide class goes to the .fl-module wrapper next to its own classes, the module root has none', array('fl-module', 'uniblocks-hide-mobile') === Beaver_Module::wrapper_attributes(array('class' => array('fl-module')), $module)['class'] && !str_contains((string) call_user_func($module->render, $module->settings, $module), 'uniblocks-hide'));
$module->settings = (object) array('uniblocks_title' => 'New', 'uniblocks_visibility' => 'always');
check('beaver features: always leaves the wrapper as it is', array('class' => array('fl-module')) === Beaver_Module::wrapper_attributes(array('class' => array('fl-module')), $module));
$module->enqueue_scripts();
check('beaver features: the helper joins the module only in the builder, for the preview', array('uniblocks-info-box') === array_keys($module->css));
$GLOBALS['uniblocks_beaver_active'] = true;
$module->enqueue_scripts();
unset($GLOBALS['uniblocks_beaver_active']);
check('beaver features: in the builder the link helper style is added too', array('uniblocks-info-box', 'uniblocks-helper-link', 'uniblocks-helper-tooltip', 'uniblocks-helper-sticky', 'uniblocks-helper-visibility') === array_keys($module->css));
FLBuilderModel::$modules = $saved;

// Gutenberg: ordinary attributes, a `feature` marker for the panel, the helper style in the editor.
$GLOBALS['uniblocks_calls'] = array();
Gutenberg::register();
$blocks = array_column($GLOBALS['uniblocks_calls']['register_block_type'] ?? array(), 1, 0);
check('gutenberg features: the link properties are block attributes', array('type' => 'object') === ($blocks['uniblocks/info-box']['attributes']['wrapperLink'] ?? null) && array('type' => 'string', 'default' => '') === ($blocks['uniblocks/info-box']['attributes']['wrapperLinkLabel'] ?? null) && !isset($blocks['uniblocks/back-to-top']['attributes']['wrapperLink']));
$list = array_column(Gutenberg::editor_data()['uniblocks/info-box']['properties'], null, 'name');
check('gutenberg features: the editor data marks them with their feature and only them', 'link' === $list['wrapperLink']['feature'] && 'link' === $list['wrapperLinkLabel']['feature'] && array_merge($feature, array('entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility')) === array_keys(array_filter($list, static fn($prop) => isset($prop['feature']))));
$GLOBALS['uniblocks_hooks'] = array();
Gutenberg::init();
$GLOBALS['uniblocks_calls'] = array();
do_action('enqueue_block_assets');
$page = $GLOBALS['uniblocks_calls']['wp_enqueue_style'] ?? array();
$GLOBALS['uniblocks_calls']    = array();
$GLOBALS['uniblocks_is_admin'] = true;
do_action('enqueue_block_assets');
$GLOBALS['uniblocks_is_admin'] = false;
check('gutenberg features: the editor loads the helper style, the page does not, and no section stylesheet without a section design', array() === $page && array(array('uniblocks-helper-link'), array('uniblocks-helper-tooltip'), array('uniblocks-helper-sticky'), array('uniblocks-helper-visibility')) === ($GLOBALS['uniblocks_calls']['wp_enqueue_style'] ?? null) && isset(Assets::HELPERS['link']));
$GLOBALS['uniblocks_hooks'] = array();
