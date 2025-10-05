<?php
/**
 * Engine features (F2, entrance): the properties, the root attributes, the clamps, the assets that load only when
 * an animation is set, the builders that replace it with their own, and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Adapters\Beaver_Module;
use Uniblocks\Adapters\Elementor_Widget;
use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Features;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$_SERVER['REQUEST_URI'] = '/blog/hello/'; // Not a builder preview, whatever an earlier test left.
$props   = Features::PROPERTIES['entrance'];
$normal  = static fn(array $raw): array => Schema::normalize($props, $raw);
$handles = static fn(string $kind): array => array_column($GLOBALS['uniblocks_calls']['wp_enqueue_' . $kind] ?? array(), 0);
$set     = static fn(array $raw = array()): array => Features::attrs($normal($raw + array('entrance' => 'fade-up')), false);

// Properties.
check('entrance: three properties with final names, a select and two numbers', array('entrance', 'entranceDelay', 'entranceDuration') === array_keys($props) && 'select' === $props['entrance']['type'] && 'number' === $props['entranceDelay']['type'] && 'number' === $props['entranceDuration']['type']);
check('entrance: the effects, none first and by default', array('none', 'fade', 'fade-up', 'fade-down', 'zoom', 'slide-left', 'slide-right') === array_keys($props['entrance']['options']) && 'none' === $props['entrance']['default']);
check('entrance: delay is 0 to 3000 ms in steps of 100, duration 200 to 2000 ms defaulting to 600', 0 === $props['entranceDelay']['min'] && 3000 === $props['entranceDelay']['max'] && 100 === $props['entranceDelay']['step'] && 0 === $props['entranceDelay']['default'] && 200 === $props['entranceDuration']['min'] && 2000 === $props['entranceDuration']['max'] && 600 === $props['entranceDuration']['default']);
check('entrance: it is on by default for a component, off for the fixed ones and for one that lists other features', isset(Registry::get('heading')['properties']['entrance']) && isset(Registry::get('badge')['properties']['entranceDuration']) && !isset(Registry::get('back-to-top')['properties']['entrance']) && !isset(Registry::get('popup')['properties']['entrance']));
check('entrance: the properties carry the feature marker', 'entrance' === Registry::get('heading')['properties']['entranceDelay']['feature']);

// Attributes.
check('entrance: no value, none and a missing property print nothing', array() === Features::attrs(array(), false) && array() === Features::attrs($normal(array()), false) && array() === Features::attrs($normal(array('entrance' => 'none', 'entranceDelay' => 500)), false));
$attrs = $set(array('entranceDelay' => 300, 'entranceDuration' => 800));
check('entrance: the classes, the in-view threshold and the timing', array('class' => 'uniblocks-entrance uniblocks-entrance--fade-up', 'data-uniblocks-in-view' => '0.2', 'style' => '--uniblocks-entrance-delay:300ms;--uniblocks-entrance-duration:800ms') === $attrs);
check('entrance: the effect is only ever an option of the select', 'fade' === $normal(array('entrance' => 'fade'))['entrance'] && 'none' === $normal(array('entrance' => 'fade;}body{display:none'))['entrance'] && 'none' === $normal(array('entrance' => array('fade')))['entrance'] && array() === Features::attrs($normal(array('entrance' => 'fade;}body{display:none')), false) && array() === Features::attrs($normal(array('entrance' => '"><script>')), false));
check('entrance: delay and duration are clamped, text is not a number', 0 === $normal(array('entranceDelay' => -5))['entranceDelay'] && 3000 === $normal(array('entranceDelay' => 99999))['entranceDelay'] && 200 === $normal(array('entranceDuration' => 0))['entranceDuration'] && 2000 === $normal(array('entranceDuration' => 99999))['entranceDuration'] && 0 === $normal(array('entranceDelay' => '10;position:fixed'))['entranceDelay'] && 600 === $normal(array('entranceDuration' => 'x'))['entranceDuration']);
check('entrance: a hostile timing prints only digits', str_contains(Features::attrs($normal(array('entrance' => 'zoom', 'entranceDelay' => '10;position:fixed', 'entranceDuration' => '1000"onmouseover="x')), false)['style'], '--uniblocks-entrance-delay:0ms;--uniblocks-entrance-duration:600ms'));
check('entrance: a builder preview prints nothing, so nothing is hidden there', array() === Features::attrs($normal(array('entrance' => 'zoom')), true));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
Features::attrs($normal(array()), false);
check('entrance: nothing loads without an animation', array() === $handles('style') && array() === $handles('script'));
Features::attrs($normal(array('entrance' => 'zoom')), true);
check('entrance: nothing loads in a preview', array() === $handles('style') && array() === $handles('script'));
$set();
check('entrance: the motion style and the in-view script load once an animation is set', array('uniblocks-helper-motion') === array_values(array_intersect($handles('style'), array('uniblocks-helper-motion'))) && in_array('uniblocks-helper-in-view', $handles('script'), true) && isset(Assets::HELPERS['motion']) && array('in-view') === Assets::HELPERS['motion'] && is_file(UNIBLOCKS_PATH . 'assets/helpers/motion.css'));
$GLOBALS['uniblocks_calls'] = array();
$plain = Renderer::render('heading', array('text' => 'Hello'));
check('entrance: a render without an animation has no marker and no helper', !str_contains($plain, 'uniblocks-entrance') && !str_contains($plain, 'data-uniblocks-in-view') && !in_array('uniblocks-helper-motion', $handles('style'), true) && !in_array('uniblocks-helper-in-view', $handles('script'), true));
$moving = Renderer::render('heading', array('text' => 'Hello', 'entrance' => 'fade-down', 'entranceDelay' => 200));
check('entrance: a render prints the classes after the root class, the marker and the timing, and loads the helpers', str_contains($moving, 'class="uniblocks-heading uniblocks-entrance uniblocks-entrance--fade-down uniblocks-heading--') && str_contains($moving, 'data-uniblocks-in-view="0.2"') && str_contains($moving, '--uniblocks-entrance-delay:200ms;--uniblocks-entrance-duration:600ms') && in_array('uniblocks-helper-motion', $handles('style'), true));
check('entrance: the component inside is the same HTML as without', preg_replace('/ class="[^"]*"| data-uniblocks-in-view="[^"]*"| style="[^"]*"/', '', $moving, 1) !== '' && substr_count($moving, "\n") === substr_count($plain, "\n"));
check('entrance: a component with the feature off by its definition ignores the values', !str_contains(Renderer::render('back-to-top', array('entrance' => 'zoom')), 'uniblocks-entrance'));
$twice = array_filter(explode(' ', 'counter animated-headline circle-progress progress-bar slider image-carousel testimonial-carousel logo-carousel'), static function ($name) {
	$own = Renderer::render($name, array());
	$now = Renderer::render($name, array('entrance' => 'fade'));
	return !str_contains($now, 'uniblocks-entrance--fade') || 1 !== substr_count($now, 'data-uniblocks-in-view=') || 1 !== preg_match('/data-uniblocks-in-view="[^"]*"/', $own, $marker) || !str_contains($now, $marker[0]);
});
check('entrance: a template that sets the in-view marker itself keeps one marker, with its own value', array() === $twice);
check('entrance: Html::attrs() replaces an attribute that is already there and still joins class and style', 'a="2" class="x y" style="p:1;q:2"' === Html::attrs('a="1" class="x" style="p:1"', array('a' => '2', 'class' => 'y', 'style' => 'q:2')));
defined('REST_REQUEST') || define('REST_REQUEST', true);
$_SERVER['REQUEST_URI'] = '/wp-json/wp/v2/block-renderer/uniblocks/heading';
check('entrance: the engine preview renders the component plainly', !str_contains(Renderer::render('heading', array('text' => 'Hello', 'entrance' => 'zoom')), 'uniblocks-entrance'));
$_SERVER['REQUEST_URI'] = '/blog/hello/';

// Builders: Elementor and Beaver Builder keep their own animation.
check('entrance: for_builder() drops the entrance properties for Elementor and Beaver Builder only', array() === array_intersect(array('entrance', 'entranceDelay', 'entranceDuration'), array_keys(Features::for_builder(Registry::get('heading')['properties'], 'elementor'))) && array() === array_intersect(array('entrance'), array_keys(Features::for_builder(Registry::get('heading')['properties'], 'beaver'))) && isset(Features::for_builder(Registry::get('heading')['properties'], 'gutenberg')['entrance']) && isset(Features::for_builder(Registry::get('heading')['properties'], 'unknown')['entrance']) && isset(Features::for_builder(Registry::get('heading')['properties'], 'elementor')['text']));
check('entrance: for_builder() keeps the link feature in every builder', isset(Features::for_builder(Registry::get('info-box')['properties'], 'elementor')['wrapperLink'], Features::for_builder(Registry::get('info-box')['properties'], 'beaver')['wrapperLinkLabel']));
$controls = (new Elementor_Widget(array('settings' => array()), array('component' => 'info-box')))->get_controls();
check('entrance: Elementor shows no entrance control, and the link ones stay in the effects section', array() === array_intersect(array('entrance', 'entranceDelay', 'entranceDuration'), array_keys($controls)) && 'uniblocks_section_effects' === $controls['wrapperLink']['section']);
$controls = (new Elementor_Widget(array('settings' => array()), array('component' => 'heading')))->get_controls();
check('entrance: an Elementor widget with no other feature has only the sticky controls in its effects section', 'uniblocks_section_effects' === $controls['sticky']['section'] && !isset($controls['wrapperLink']) && !isset($controls['entrance']));
$saved                   = FLBuilderModel::$modules;
FLBuilderModel::$modules = array();
foreach (array('info-box', 'heading') as $name) Beaver_Module::register(Registry::get($name));
$box     = FLBuilderModel::$modules['uniblocks-info-box']->form;
$heading = FLBuilderModel::$modules['uniblocks-heading']->form;
check('entrance: Beaver Builder has no entrance field, and the Effects tab keeps the link ones', array('uniblocks_wrapperLink', 'uniblocks_wrapperLinkLabel', 'uniblocks_sticky', 'uniblocks_stickyOffset', 'uniblocks_visibility') === array_keys($box['effects']['sections']['general']['fields']) && array('uniblocks_sticky', 'uniblocks_stickyOffset', 'uniblocks_visibility') === array_keys($heading['effects']['sections']['general']['fields']) && !str_contains(json_encode($heading), 'entrance'));
FLBuilderModel::$modules = $saved;
check('entrance: Gutenberg keeps the properties, in the Link & effects panel', 'entrance' === Gutenberg_editor_marker('heading', 'entrance'));
function Gutenberg_editor_marker(string $block, string $name): string {
	foreach (\Uniblocks\Adapters\Gutenberg::editor_data()["uniblocks/$block"]['properties'] ?? array() as $prop) if ($name === $prop['name']) return $prop['feature'] ?? '';
	return '';
}

// Site-wide switch and the assets themselves.
$css = (string) file_get_contents(UNIBLOCKS_PATH . 'assets/helpers/motion.css');
check('entrance: the CSS hides only after the script marks the element ready, and not for reduced motion or print', str_contains($css, '@media screen and (prefers-reduced-motion: no-preference)') && preg_match('/is-entrance-ready\s*\{[^}]*opacity: 0/', $css) && !preg_match('/\n\.uniblocks-entrance[^{]*\{[^}]*opacity: 0/', preg_replace('/\.is-entrance-ready/', '', '')) && 0 === preg_match('/^\.uniblocks-entrance[^\n]*\{[^}]*opacity: 0/m', $css));
$js = (string) file_get_contents(UNIBLOCKS_PATH . 'assets/helpers/in-view.js');
check('entrance: in-view.js adds is-entrance-ready before it observes', preg_match("/is-entrance-ready.*\n.*IntersectionObserver/s", $js) && str_contains($js, 'uniblocks-entrance'));
check('entrance: the transition is on the revealed state only, so hiding is instant and showing is animated', 1 === preg_match('/is-entrance-ready\.is-in-view\s*\{[^}]*transition:/', $css) && 1 === substr_count($css, 'transition:') && 0 === preg_match('/is-entrance-ready\s*\{[^}]*transition:/', $css));
