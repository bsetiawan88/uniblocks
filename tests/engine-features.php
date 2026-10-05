<?php
/**
 * Engine features (F1): the `features` key of a definition, the merged properties, and the link
 * feature's markup: href, rel, accessible name, preview, assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Features;
use Uniblocks\Engine\Layouts;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$definitions = new ReflectionProperty(Registry::class, 'definitions');
$uri         = $_SERVER['REQUEST_URI'] ?? null;
$_SERVER['REQUEST_URI'] = '/blog/hello/'; // Not a builder preview, whatever an earlier test left.
$scratch     = static function (array $definition): array {
	$dir = sys_get_temp_dir() . '/zz-features-scratch/';
	is_dir($dir) || mkdir($dir);
	file_put_contents($dir . 'render.php', '<?php');
	file_put_contents($dir . 'component.json', json_encode($definition + array('name' => 'zz-features-scratch', 'properties' => array('a' => array('type' => 'text')))));
	$GLOBALS['uniblocks_calls'] = array();
	$loaded = Registry::load($dir . 'component.json');
	$wrong  = $GLOBALS['uniblocks_calls']['_doing_it_wrong'] ?? array();
	array_map('unlink', glob($dir . '*'));
	rmdir($dir);
	return array($loaded, $wrong ? $wrong[0][1] : '');
};
$error  = static fn(array $definition): string => $scratch($definition)[1];
$names  = static fn(array $definition): array => array_keys(($scratch($definition)[0] ?? array('properties' => array()))['properties']);
$wrap   = static fn(array $props, string $html = '<p>x</p>', ?bool $preview = false) => Features::wrap($html, $props, $preview);
$link   = static fn(array $url = array()) => array('wrapperLink' => $url + array('url' => 'https://example.com/a?x=1&y=2', 'newTab' => false, 'nofollow' => false));
$styles = static fn() => array_column($GLOBALS['uniblocks_calls']['wp_enqueue_style'] ?? array(), 0);

// The key, the merge and the name collision.
check('features: a valid list loads without a report', '' === $error(array('features' => array('link', 'sticky'))) && '' === $error(array('features' => array())) && '' === $error(array()));
check('features: a value that is not a list of known names is reported', array_filter(array('link', array('link' => true), array('nope'), array('link', 'link'), array(5), array(1 => 'link'), true), static fn($value) => !str_contains($error(array('features' => $value)), 'features is not a list of feature names')) === array());
check('features: a definition without the key gets the defaults, whose properties are the entrance and sticky ones', array('entrance', 'sticky', 'visibility') === Features::DEFAULT && array('a', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === $names(array()));
check('features: an empty list turns every feature off', array('a') === $names(array('features' => array())));
check('features: link merges its two properties after the definition\'s own, marked with the feature', array('a', 'wrapperLink', 'wrapperLinkLabel') === $names(array('features' => array('link'))) && 'link' === $scratch(array('features' => array('link')))[0]['properties']['wrapperLink']['feature'] && !isset($scratch(array())[0]['properties']['a']['feature']));
check('features: the property types and labels of link', 'link' === Features::PROPERTIES['link']['wrapperLink']['type'] && 'text' === Features::PROPERTIES['link']['wrapperLinkLabel']['type'] && '' === Features::PROPERTIES['link']['wrapperLinkLabel']['default']);
check('features: the link label has a help text that advises a descriptive name', str_contains(Features::PROPERTIES['link']['wrapperLinkLabel']['help'], 'Describe where the link goes') && isset(Registry::get('info-box')['properties']['wrapperLinkLabel']['help']));
check('features: a property named like a property of an active feature is an error', str_contains($error(array('features' => array('link'), 'properties' => array('wrapperLink' => array('type' => 'link')))), 'the feature "link"') && str_contains($error(array('features' => array('tooltip'), 'properties' => array('tooltipText' => array('type' => 'text')))), 'tooltipText'));
check('features: a property named like one of a feature that is off is no error', '' === $error(array('features' => array(), 'properties' => array('sticky' => array('type' => 'boolean'), 'wrapperLinkLabel' => array('type' => 'text')))) && '' === $error(array('features' => array('link'), 'properties' => array('sticky' => array('type' => 'boolean')))));
check('features: merge() keeps the properties to add and adds the link properties', array('a', 'wrapperLink', 'wrapperLinkLabel') === array_keys(Features::merge(array('features' => array('link'), 'properties' => array('a' => array())))['properties']));
check('features: attrs() adds nothing for the link feature', array() === Features::attrs(array()) && array() === Features::attrs($link()));

// The components that opt in, and the fixed ones that opt out.
$definitions->setValue(null, null);
$opt   = explode(' ', 'info-box team-member testimonial review-box counter');
$fixed = explode(' ', 'back-to-top floating-contact-button popup modal off-canvas announcement-bar reading-progress');
check('features: the five candidates carry the link, the other defaults and the two properties', array() === array_filter($opt, static fn($name) => array('link', 'entrance', 'sticky', 'visibility') !== (Registry::get($name)['features'] ?? null) || !isset(Registry::get($name)['properties']['wrapperLink'], Registry::get($name)['properties']['wrapperLinkLabel'])));
check('features: the fixed components turn every feature off and have no feature property', array() === array_filter($fixed, static fn($name) => array() !== (Registry::get($name)['features'] ?? null) || array() !== array_filter(Registry::get($name)['properties'], static fn($prop) => isset($prop['feature']))));
check('features: no other component has a link feature property', array() === array_filter(array_diff(array_keys(Registry::all()), $opt), static fn($name) => isset(Registry::get($name)['properties']['wrapperLink'])));
check('features: no candidate holds a form, a carousel or an accordion', array() === array_filter($opt, static fn($name) => (bool) preg_match('/<form|carousel|<details/', (string) file_get_contents(Registry::dir($name) . 'render.php'))));

// Link markup.
$html = $wrap($link());
check('link: no value, no wrapper', '<p>x</p>' === $wrap(array()) && '<p>x</p>' === $wrap(array('wrapperLink' => array('url' => '', 'newTab' => false, 'nofollow' => false))) && '<p>x</p>' === $wrap(array('wrapperLink' => null)));
check('link: an empty component is not wrapped', '' === $wrap($link(), '') && "\n " === $wrap($link(), "\n "));
check('link: the component sits in a box with an overlay link after it, named after the host', '<div class="uniblocks-linked"><p>x</p><a class="uniblocks-linked__overlay" href="https://example.com/a?x=1&#038;y=2" aria-label="example.com"></a></div>' === $html);
check('link: a new tab adds target and noopener, nofollow adds nofollow', str_contains($wrap($link(array('newTab' => true))), ' target="_blank" rel="noopener"') && str_contains($wrap($link(array('nofollow' => true))), ' rel="nofollow"') && str_contains($wrap($link(array('newTab' => true, 'nofollow' => true))), ' rel="noopener nofollow"') && !str_contains($html, 'target') && !str_contains($html, 'rel='));
check('link: the given label is the accessible name, escaped', str_contains($wrap($link() + array('wrapperLinkLabel' => 'Read "more" <b>')), 'aria-label="Read &quot;more&quot; &lt;b&gt;"') && str_contains($wrap($link() + array('wrapperLinkLabel' => 'Read')), 'aria-label="Read"'));
check('link: a relative address is its own name', str_contains($wrap($link(array('url' => '/contact/'))), 'aria-label="/contact/"') && str_contains($wrap($link(array('url' => '/contact/'))), 'href="/contact/"'));
check('link: in a preview the overlay has no href, target or rel and keeps its name', '<div class="uniblocks-linked"><p>x</p><a class="uniblocks-linked__overlay" aria-label="example.com"></a></div>' === $wrap($link(array('newTab' => true, 'nofollow' => true)), '<p>x</p>', true));
$bad = $wrap($link(array('url' => 'https://example.com/"onmouseover="x')) + array('wrapperLinkLabel' => '" onfocus="x'));
check('link: a hostile address and label print nothing that runs', '<p>x</p>' === $wrap($link(array('url' => 'javascript:alert(1)'))) && '<p>x</p>' === $wrap($link(array('url' => ' vbscript:x'))) && !str_contains($bad, '" onfocus') && !preg_match('/<a [^>]*\sonmouseover/', $bad));

// Assets and the render path.
$GLOBALS['uniblocks_calls'] = array();
$wrap(array());
check('link: nothing is enqueued without a link', array() === $styles());
$wrap($link());
check('link: the link helper loads once a link is printed', array('uniblocks-helper-link') === $styles() && isset(\Uniblocks\Engine\Assets::HELPERS['link']) && is_file(UNIBLOCKS_PATH . 'assets/helpers/link.css'));
$GLOBALS['uniblocks_calls'] = array();
$plain = Renderer::render('info-box', array('title' => 'New'));
check('link: a render without a link has no wrapper and no helper', !str_contains($plain, 'uniblocks-linked') && !in_array('uniblocks-helper-link', $styles(), true));
$linked = Renderer::render('info-box', array('title' => 'New', 'wrapperLink' => array('url' => 'https://example.com/')));
check('link: the renderer wraps the unchanged component and enqueues the helper', '<div class="uniblocks-linked">' . $plain . '<a class="uniblocks-linked__overlay" href="https://example.com/" aria-label="example.com"></a></div>' === $linked && in_array('uniblocks-helper-link', $styles(), true));
check('link: hostile raw values are normalized before they print', !str_contains(Renderer::render('info-box', array('wrapperLink' => array('url' => 'javascript:alert(1)'))), 'uniblocks-linked') && !str_contains(Renderer::render('info-box', array('wrapperLink' => array('url' => 'https://a.test/'), 'wrapperLinkLabel' => '"><script>alert(1)</script>')), '<script'));
check('link: a component with the feature off by its definition ignores the values', !str_contains(Renderer::render('back-to-top', array('wrapperLink' => array('url' => 'https://example.com/'))), 'uniblocks-linked'));


// Visibility: a default feature of four values that prints the hide classes on the element owning the space.
$visibility = Features::PROPERTIES['visibility']['visibility'] ?? array();
check('visibility: a default feature with one select of four values, always by default', in_array('visibility', Features::NAMES, true) && in_array('visibility', Features::DEFAULT, true) && in_array('visibility', Features::HELPERS, true) && array('visibility') === array_keys(Features::PROPERTIES['visibility'] ?? array()) && 'select' === ($visibility['type'] ?? '') && array('always', 'hide-tablet', 'hide-mobile', 'hide-tablet-mobile') === array_keys($visibility['options'] ?? array()) && 'always' === ($visibility['default'] ?? ''));
check('visibility: every component with features has the control in its effects, the fixed ones none', array() === array_filter(array_keys(Registry::all()), static fn($name) => (array() === (Registry::get($name)['features'] ?? null)) === ('visibility' === (Registry::get($name)['properties']['visibility']['feature'] ?? ''))));
check('visibility: hide() maps each value to its classes and always or an unknown value to none', method_exists(Features::class, 'hide') && array('', 'uniblocks-hide-tablet', 'uniblocks-hide-mobile', 'uniblocks-hide-tablet uniblocks-hide-mobile', '', '') === array_map(array(Features::class, 'hide'), array('always', 'hide-tablet', 'hide-mobile', 'hide-tablet-mobile', 'hide', '" onclick="x')));
$GLOBALS['uniblocks_calls'] = array();
check('visibility: always prints nothing and loads nothing', array() === Features::attrs(array('visibility' => 'always')) && array() === Features::wrapper(array('visibility' => 'always')) && $plain === Renderer::render('info-box', array('title' => 'New', 'visibility' => 'always')) && !in_array('uniblocks-helper-visibility', $styles(), true));
check('visibility: the root carries the class, which loads the helper', str_contains(Renderer::render('info-box', array('title' => 'New', 'visibility' => 'hide-mobile')), 'class="uniblocks-info-box uniblocks-hide-mobile') && in_array('uniblocks-helper-visibility', $styles(), true) && isset(\Uniblocks\Engine\Assets::HELPERS['visibility']));
$hidden = Renderer::render('info-box', array('title' => 'New', 'visibility' => 'hide-tablet', 'wrapperLink' => array('url' => 'https://example.com/')));
check('visibility: with a wrapper the outer box carries the class, not the root', str_starts_with($hidden, '<div class="uniblocks-linked uniblocks-hide-tablet">') && 1 === substr_count($hidden, 'uniblocks-hide-tablet'));
check('visibility: wrapper() joins the sticky classes and the hide classes', array('class' => 'uniblocks-sticky uniblocks-sticky--top uniblocks-hide-tablet uniblocks-hide-mobile', 'style' => '') === Features::wrapper(array('sticky' => 'top', 'visibility' => 'hide-tablet-mobile')) && array('class' => 'uniblocks-hide-mobile') === Features::wrapper(array('visibility' => 'hide-mobile')));
check('visibility: a native style delivery leaves the class to the builder wrapper', !str_contains(Renderer::render('info-box', array('title' => 'New', 'visibility' => 'hide-mobile'), '', true), 'uniblocks-hide'));
check('visibility: the fixed components ignore the value', !str_contains(Renderer::render('back-to-top', array('visibility' => 'hide-mobile')), 'uniblocks-hide'));
$hide_css = (string) @file_get_contents(UNIBLOCKS_PATH . 'assets/helpers/visibility.css');
check('visibility: the helper hides the tablet class between the engine breakpoints and the mobile class below the mobile one', 1 === preg_match('/@media \(min-width: ' . (Layouts::BREAKPOINTS['mobile'] + 1) . 'px\) and \(max-width: ' . Layouts::BREAKPOINTS['tablet'] . 'px\) \{\n\t\.uniblocks-hide-tablet \{\n\t\tdisplay: none !important;\n\t\}\n\}/', $hide_css) && 1 === preg_match('/@media \(max-width: ' . Layouts::BREAKPOINTS['mobile'] . 'px\) \{\n\t\.uniblocks-hide-mobile \{\n\t\tdisplay: none !important;\n\t\}\n\}/', $hide_css));
$_SERVER['REQUEST_URI'] = $uri;
