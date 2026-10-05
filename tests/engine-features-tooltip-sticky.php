<?php
/**
 * Engine features (F3, tooltip and sticky): the properties, the tooltip box and its accessible name, the cut to 200
 * characters, the sticky classes and offset, the wrapper of Elementor and Beaver Builder, the assets that load only
 * when used, and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Adapters\Beaver_Module;
use Uniblocks\Adapters\Elementor_Widget;
use Uniblocks\Engine\Features;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$_SERVER['REQUEST_URI'] = '/blog/hello/'; // Not a builder preview, whatever an earlier test left.
$tooltip = Features::PROPERTIES['tooltip'];
$sticky  = Features::PROPERTIES['sticky'];
$normal  = static fn(array $raw): array => Schema::normalize($tooltip + $sticky, $raw);
$styles  = static fn() => array_column($GLOBALS['uniblocks_calls']['wp_enqueue_style'] ?? array(), 0);
$scripts = static fn() => array_column($GLOBALS['uniblocks_calls']['wp_enqueue_script'] ?? array(), 0);
$reset   = static function () { $GLOBALS['uniblocks_calls'] = array(); };
$wrap    = static fn(array $raw, string $html = '<p>x</p>', bool $root = true) => Features::wrap($html, $normal($raw), false, $root);

// Properties.
check('tooltip: two properties with final names, a text and a select of four positions, top by default', array('tooltipText', 'tooltipPosition') === array_keys($tooltip) && 'text' === $tooltip['tooltipText']['type'] && '' === $tooltip['tooltipText']['default'] && array('top', 'right', 'bottom', 'left') === array_keys($tooltip['tooltipPosition']['options']) && 'top' === $tooltip['tooltipPosition']['default']);
check('sticky: two properties with final names, none, top or bottom and an offset of 0 to 300 px', array('sticky', 'stickyOffset') === array_keys($sticky) && array('none', 'top', 'bottom') === array_keys($sticky['sticky']['options']) && 0 === $sticky['stickyOffset']['min'] && 300 === $sticky['stickyOffset']['max'] && 'none' === $sticky['sticky']['default']);
check('sticky: it is on by default for a component, off for the fixed ones, and the tooltip is opt-in', isset(Registry::get('heading')['properties']['sticky']) && !isset(Registry::get('heading')['properties']['tooltipText']) && !isset(Registry::get('back-to-top')['properties']['sticky']) && !isset(Registry::get('announcement-bar')['properties']['stickyOffset']));
check('tooltip: the five candidates opt in', array() === array_filter(explode(' ', 'icon badge button image star-rating'), static fn($name) => !isset(Registry::get($name)['properties']['tooltipText'], Registry::get($name)['properties']['tooltipPosition'])));
check('sticky: the announcement bar keeps its own property of that name, a boolean', 'boolean' === Registry::get('announcement-bar')['properties']['sticky']['type'] && !isset(Registry::get('announcement-bar')['properties']['sticky']['feature']) && array() === Registry::get('announcement-bar')['features']);
check('tooltip and sticky: the properties carry the feature marker', 'tooltip' === Registry::get('badge')['properties']['tooltipText']['feature'] && 'sticky' === Registry::get('badge')['properties']['stickyOffset']['feature']);

// Tooltip markup.
$html = $wrap(array('tooltipText' => 'More info'));
check('tooltip: no text, no wrapper', '<p>x</p>' === $wrap(array()) && '<p>x</p>' === $wrap(array('tooltipText' => '  ')) && '' === $wrap(array('tooltipText' => 'Hi'), ''));
check('tooltip: a focusable box holds the component and the bubble, which the box describes', 1 === preg_match('~^<div class="uniblocks-has-tip uniblocks-has-tip--top" tabindex="0" aria-describedby="(uniblocks-tip-\d+)"><p>x</p><span class="uniblocks-tip" role="tooltip" id="\1">More info</span></div>$~', $html));
preg_match_all('~uniblocks-tip-(\d+)~', $html . $wrap(array('tooltipText' => 'Two')), $ids);
check('tooltip: every render has its own id, the box and its bubble share one', 4 === count($ids[1]) && $ids[1][0] === $ids[1][1] && $ids[1][2] === $ids[1][3] && $ids[1][0] !== $ids[1][2]);
check('tooltip: the text is plain, tags are dropped and the rest is escaped', str_contains($wrap(array('tooltipText' => '<b onmouseover="x">A & B</b>')), '>A &amp; B</span>') && !str_contains($wrap(array('tooltipText' => '<script>x</script>')), '<script>') && str_contains(Features::wrap('<p>x</p>', array('tooltipText' => '<i>"q"</i>'), false), '&lt;i&gt;&quot;q&quot;&lt;/i&gt;'));
check('tooltip: the text is cut to 200 characters, multibyte ones included', str_contains($wrap(array('tooltipText' => str_repeat('a', 300))), '>' . str_repeat('a', 200) . '<') && str_contains($wrap(array('tooltipText' => str_repeat('é', 300))), '>' . str_repeat('é', 200) . '<'));
check('tooltip: the position comes from the options only', array('top', 'right', 'bottom', 'left', 'top', 'top') === array_map(static fn($position) => $normal(array('tooltipText' => 'Hi', 'tooltipPosition' => $position))['tooltipPosition'], array('top', 'right', 'bottom', 'left', 'diagonal', '"><script>')) && str_contains($wrap(array('tooltipText' => 'Hi', 'tooltipPosition' => 'left')), 'uniblocks-has-tip--left') && !str_contains($wrap(array('tooltipText' => 'Hi', 'tooltipPosition' => '"><x')), '"><x'));
$both = Features::wrap('<p>x</p>', $normal(array('tooltipText' => 'Hi')) + array('wrapperLink' => array('url' => 'https://example.com/')), false);
check('tooltip: with a link the tooltip box is the outer one and holds the linked box', str_starts_with($both, '<div class="uniblocks-has-tip') && str_contains($both, '><div class="uniblocks-linked"><p>x</p><a class="uniblocks-linked__overlay"') && str_ends_with($both, '</a></div><span class="uniblocks-tip" role="tooltip" id="' . ($both ? preg_replace('~^.*id="([^"]+)">Hi</span></div>$~s', '$1', $both) : '') . '">Hi</span></div>'));

// Sticky.
check('sticky: no value, none and a wrong value give nothing', array() === Features::wrapper(array()) && array() === Features::wrapper($normal(array())) && array() === Features::wrapper(array('sticky' => 'none')) && array() === Features::wrapper(array('sticky' => 'left', 'stickyOffset' => 20)));
check('sticky: top and bottom give the class and, with an offset, the distance', array('class' => 'uniblocks-sticky uniblocks-sticky--top', 'style' => '') === Features::wrapper(array('sticky' => 'top')) && array('class' => 'uniblocks-sticky uniblocks-sticky--bottom', 'style' => '--uniblocks-sticky-offset:40px') === Features::wrapper(array('sticky' => 'bottom', 'stickyOffset' => 40)));
check('sticky: the offset is clamped to 0 to 300 and only digits print', 0 === $normal(array('stickyOffset' => -5))['stickyOffset'] && 300 === $normal(array('stickyOffset' => 99999))['stickyOffset'] && '--uniblocks-sticky-offset:300px' === Features::wrapper(array('sticky' => 'top', 'stickyOffset' => '9999'))['style'] && '' === Features::wrapper(array('sticky' => 'top', 'stickyOffset' => '10;position:fixed'))['style']);
check('sticky: raw builder values are read through the normalizer, the other properties are ignored', 'uniblocks-sticky uniblocks-sticky--top' === Features::wrapper(array('sticky' => 'top', 'entrance' => 'zoom', 'title' => 'x'))['class']);
$root = Features::attrs($normal(array('sticky' => 'top', 'stickyOffset' => 30)), false);
check('sticky: the root carries it when nothing wraps the component, in a preview too', 'uniblocks-sticky uniblocks-sticky--top' === $root['class'] && '--uniblocks-sticky-offset:30px' === $root['style'] && $root === Features::attrs($normal(array('sticky' => 'top', 'stickyOffset' => 30)), true) && array() === Features::attrs($normal(array('sticky' => 'top')), false, false));
check('sticky: the root and the entrance attributes join without a second class or style attribute', array('class' => 'uniblocks-sticky uniblocks-sticky--top uniblocks-entrance uniblocks-entrance--fade', 'style' => '--uniblocks-sticky-offset:30px;--uniblocks-entrance-delay:0ms;--uniblocks-entrance-duration:600ms') === array_intersect_key(Features::attrs(Schema::normalize(Registry::get('heading')['properties'], array('sticky' => 'top', 'stickyOffset' => 30, 'entrance' => 'fade')), false), array('class' => 1, 'style' => 1)));
$stuck = $wrap(array('tooltipText' => 'Hi', 'sticky' => 'top'));
check('sticky: with a wrapper the outer box carries it and the root does not', array() === Features::attrs($normal(array('tooltipText' => 'Hi', 'sticky' => 'top')), false) && str_starts_with($stuck, '<div class="uniblocks-has-tip uniblocks-has-tip--top uniblocks-sticky uniblocks-sticky--top"') && !str_contains($wrap(array('tooltipText' => 'Hi', 'sticky' => 'top'), '<p>x</p>', false), 'uniblocks-sticky'));
check('sticky: with a link only, the linked box carries it', str_starts_with(Features::wrap('<p>x</p>', $normal(array('sticky' => 'bottom')) + array('wrapperLink' => array('url' => 'https://example.com/')), false), '<div class="uniblocks-linked uniblocks-sticky uniblocks-sticky--bottom">'));

// Assets: each helper loads once its feature prints.
$reset();
$wrap(array());
Features::wrapper(array('sticky' => 'none'));
check('tooltip and sticky: nothing is enqueued without a value', array() === $styles() && array() === $scripts());
$wrap(array('tooltipText' => 'Hi'));
check('tooltip: the tooltip helper loads with its style and script once a text is printed', array('uniblocks-helper-tooltip') === $styles() && array('uniblocks-helper-tooltip') === $scripts() && is_file(UNIBLOCKS_PATH . 'assets/helpers/tooltip.css') && is_file(UNIBLOCKS_PATH . 'assets/helpers/tooltip.js'));
$reset();
Features::wrapper(array('sticky' => 'top'));
check('sticky: the sticky helper loads with its style and its script', array('uniblocks-helper-sticky') === $styles() && array('uniblocks-helper-sticky') === $scripts() && is_file(UNIBLOCKS_PATH . 'assets/helpers/sticky.css') && is_file(UNIBLOCKS_PATH . 'assets/helpers/sticky.js'));
$tipCss = (string) file_get_contents(UNIBLOCKS_PATH . 'assets/helpers/tooltip.css');
check('tooltip and sticky: the tooltip style never sets position on a sticky box (source check only, no browser cascade)', 1 === preg_match('~\.uniblocks-has-tip:not\(\.uniblocks-sticky\)[^{]*\{[^}]*position:\s*relative~', $tipCss) && 0 === preg_match('~\.uniblocks-has-tip\s*\{[^}]*position:~', $tipCss));
$reset();
Renderer::render('badge', array('label' => 'New'));
check('tooltip and sticky: a render without values loads neither helper', array() === array_filter($styles(), static fn($handle) => str_contains($handle, 'helper-tooltip') || str_contains($handle, 'helper-sticky')));

// The render path.
$plain = Renderer::render('badge', array('label' => 'New'));
$tip   = Renderer::render('badge', array('label' => 'New', 'tooltipText' => 'A & B', 'tooltipPosition' => 'bottom'));
check('tooltip: the renderer wraps the unchanged component', 1 === preg_match('~^<div class="uniblocks-has-tip uniblocks-has-tip--bottom" tabindex="0" aria-describedby="uniblocks-tip-\d+">' . preg_quote($plain, '~') . '<span class="uniblocks-tip" role="tooltip" id="uniblocks-tip-\d+">A &amp; B</span></div>$~', $tip));
$stick = Renderer::render('badge', array('label' => 'New', 'sticky' => 'top', 'stickyOffset' => 20));
$open  = strstr($stick, '>', true);
check('sticky: the renderer adds the class and the distance to the root, once', 1 === substr_count($stick, 'uniblocks-sticky--top') && 1 === substr_count($open, 'style=') && 1 === substr_count($open, 'class=') && str_contains($stick, '--uniblocks-sticky-offset:20px'));
check('sticky: a native style delivery moves it to the builder wrapper, so the root has none', !str_contains(Renderer::render('badge', array('label' => 'New', 'sticky' => 'top'), '', true), 'uniblocks-sticky'));
check('tooltip: a component with the feature off by its definition ignores the values', !str_contains(Renderer::render('heading', array('text' => 'Hi', 'tooltipText' => 'Hi')), 'uniblocks-has-tip'));
check('sticky: the fixed components ignore the values', !str_contains(Renderer::render('back-to-top', array('sticky' => 'top')), 'uniblocks-sticky'));

// Elementor: the wrapper of the widget.
$widget = static fn(string $name, array $settings) => new Elementor_Widget(array('settings' => $settings), array('component' => $name));
$sticky_widget = $widget('heading', array('text' => 'Hi', 'sticky' => 'top', 'stickyOffset' => 30));
ob_start();
$sticky_widget->render_content();
$printed = (string) ob_get_clean();
check('elementor: the sticky class and the distance go to the wrapper of the widget', array('class' => array('uniblocks-sticky uniblocks-sticky--top'), 'style' => array('--uniblocks-sticky-offset:30px')) === $sticky_widget->get_render_attributes('_wrapper') && !str_contains($printed, 'uniblocks-sticky'));
$plain_widget = $widget('heading', array('text' => 'Hi'));
ob_start();
$plain_widget->render_content();
ob_end_clean();
check('elementor: without sticky the wrapper gets nothing', array() === $plain_widget->get_render_attributes('_wrapper'));
check('elementor: the tooltip controls sit in the effects section of the five candidates', 'uniblocks_section_effects' === $widget('badge', array())->get_controls()['tooltipText']['section'] && 'select' === $widget('badge', array())->get_controls()['tooltipPosition']['type'] && !isset($widget('heading', array())->get_controls()['tooltipText']));

// Beaver Builder: the wrapper of the module.
$saved                   = FLBuilderModel::$modules;
FLBuilderModel::$modules = array();
Beaver_Module::register(Registry::get('heading'));
Beaver_Module::register(Registry::get('badge'));
$heading = FLBuilderModel::create_module_instance('uniblocks-heading');
$fields  = FLBuilderModel::$modules['uniblocks-badge']->form['effects']['sections']['general']['fields'];
check('beaver: the effects tab of the candidates has the tooltip fields, a select and a text, stored with the prefix', array('uniblocks_tooltipText', 'uniblocks_tooltipPosition', 'uniblocks_sticky', 'uniblocks_stickyOffset', 'uniblocks_visibility') === array_keys($fields) && 'text' === $fields['uniblocks_tooltipText']['type'] && 'select' === $fields['uniblocks_tooltipPosition']['type']);
$heading->settings = (object) array('uniblocks_sticky' => 'top', 'uniblocks_stickyOffset' => '25');
$attrs             = Beaver_Module::wrapper_attributes(array('class' => array('fl-module', 'fl-module-uniblocks-heading'), 'style' => 'margin:0'), $heading);
check('beaver: the module wrapper gets the class and the distance, next to its own', array('fl-module', 'fl-module-uniblocks-heading', 'uniblocks-sticky', 'uniblocks-sticky--top') === $attrs['class'] && 'margin:0;--uniblocks-sticky-offset:25px' === $attrs['style']);
$heading->settings = (object) array('uniblocks_sticky' => 'none');
check('beaver: without sticky, or for a module that is not ours, the attributes stay as they are', array('class' => array('fl-module')) === Beaver_Module::wrapper_attributes(array('class' => array('fl-module')), $heading) && array('class' => array('x')) === Beaver_Module::wrapper_attributes(array('class' => array('x')), new stdClass()));
FLBuilderModel::$modules = $saved;
