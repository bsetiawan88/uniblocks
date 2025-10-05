<?php
/**
 * Icon component tests: the rendered HTML for the defaults, the icon, the
 * accessible name, the link, the view, the shape, the alignment, the style
 * properties (icon colour, background colour, size), nothing to show and
 * hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$to     = 'https://example.test/go';
$star   = Icons::svg('star', 'uniblocks-icon__svg');
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('icon', $raw, $attrs);
$with   = static fn(string $modifiers = 'uniblocks-icon--center uniblocks-icon--plain uniblocks-icon--circle') => 'class="uniblocks-icon ' . $modifiers . '"';
$box    = static fn(string $inner, string $attrs = 'class="uniblocks-icon uniblocks-icon--center uniblocks-icon--plain uniblocks-icon--circle"') => "<div $attrs>\n\t$inner\n</div>\n";
$frame  = static fn(string $svg, string $attrs = '') => '<span class="uniblocks-icon__frame"' . $attrs . '>' . $svg . '</span>';
$link   = static fn(string $svg, string $attrs) => '<a class="uniblocks-icon__link"' . $attrs . '>' . $svg . '</a>';
$file   = static fn(string $name) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/icon/' . $name);

// Definition.
$properties = Registry::get('icon')['properties'] ?? array();
check('icon: the definition loads with its properties in order', array('icon', 'link', 'label', 'view', 'shape', 'alignment', 'iconColor', 'backgroundColor', 'size', 'entrance', 'entranceDelay', 'entranceDuration', 'tooltipText', 'tooltipPosition', 'sticky', 'stickyOffset', 'visibility') === array_keys($properties) && 'star' === $properties['icon']['default']);
check('icon: the style properties and their variables', array('iconColor' => '--uniblocks-icon-color', 'backgroundColor' => '--uniblocks-icon-bg', 'size' => '--uniblocks-icon-size') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $properties)) && array('unit' => 'px', 'min' => 8, 'max' => 400, 'step' => 1) === array_intersect_key($properties['size'], array('unit' => 1, 'min' => 1, 'max' => 1, 'step' => 1, 'default' => 1)));
check('icon: the definition is enabled for the three builders', isset(Registry::for_builder('gutenberg')['icon'], Registry::for_builder('elementor')['icon'], Registry::for_builder('beaver')['icon']));

// Defaults.
$html = $render();
check('icon defaults: the star in a plain frame, centred', "<div class=\"uniblocks-icon uniblocks-icon--center uniblocks-icon--plain uniblocks-icon--circle\">\n\t<span class=\"uniblocks-icon__frame\">" . $star . "</span>\n</div>\n" === $html && $box($frame($star)) === $html && 0 === strpos($star, '<svg class="uniblocks-icon uniblocks-icon__svg" viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" '));
check('icon defaults: one decorative inline svg, no link, role, name or style attribute', 1 === substr_count($html, '<svg') && 1 === substr_count($html, 'aria-hidden="true"') && array() === array_filter(array('<a', 'role=', 'aria-label', 'style='), static fn($part) => false !== strpos($html, $part)));
check('icon: the same input renders the same HTML', $html === $render());

// Icon.
check('icon: another icon of the library is printed as its inline svg', $box($frame(Icons::svg('heart', 'uniblocks-icon__svg'))) === $render(array('icon' => 'heart')) && $box($frame(Icons::svg('brand-facebook', 'uniblocks-icon__svg'))) === $render(array('icon' => 'brand-facebook')) && Icons::svg('heart') !== Icons::svg('star'));
check('icon: an unknown icon name falls back to the default icon', array() === array_filter(array('no-such-icon', 'Heart', '../icons', '<svg onload=alert(1)>', array('heart'), 5), static fn($icon) => $html !== $render(array('icon' => $icon))));

// Accessible name.
check('icon: a label makes the frame an image with that name', $box($frame($star, ' role="img" aria-label="Five stars"')) === $render(array('label' => 'Five stars')) && $box($frame($star, ' role="img" aria-label="0"')) === $render(array('label' => '0')));
check('icon: an empty or blank label leaves the icon decorative', $html === $render(array('label' => '')) && $html === $render(array('label' => "  \n ")));
check('icon: the svg stays hidden from assistive technology when the frame is named', 1 === substr_count($render(array('label' => 'Five stars')), 'aria-hidden="true"'));

// Link.
check('icon: a link wraps the icon and is named after it', $box($link($star, ' href="' . $to . '" aria-label="Star"')) === $render(array('link' => array('url' => $to))) && $box($link($star, ' href="' . $to . '" aria-label="Star"')) === $render(array('link' => $to)));
check('icon: the name of a link reads the icon name without dashes and the brand prefix', $box($link(Icons::svg('circle-check-big', 'uniblocks-icon__svg'), ' href="' . $to . '" aria-label="Circle check big"')) === $render(array('link' => $to, 'icon' => 'circle-check-big')) && $box($link(Icons::svg('brand-facebook', 'uniblocks-icon__svg'), ' href="' . $to . '" aria-label="Facebook"')) === $render(array('link' => $to, 'icon' => 'brand-facebook')));
check('icon: a label is the name of the link, which is no image', $box($link($star, ' href="' . $to . '" aria-label="Our reviews"')) === $render(array('link' => $to, 'label' => 'Our reviews')) && false === strpos($render(array('link' => $to, 'label' => 'Our reviews')), 'role='));
check('icon: the link carries target and rel', $box($link($star, ' href="' . $to . '" target="_blank" rel="noopener nofollow" aria-label="Star"')) === $render(array('link' => array('url' => $to, 'newTab' => true, 'nofollow' => 'yes'))) && $box($link($star, ' href="' . $to . '" rel="nofollow" aria-label="Star"')) === $render(array('link' => array('url' => $to, 'nofollow' => true))));
check('icon: link flags without a URL and a script link add no link and no name', $html === $render(array('link' => array('url' => '', 'newTab' => true, 'nofollow' => true))) && $html === $render(array('link' => 'javascript:alert(1)')) && $html === $render(array('link' => array('url' => 'javascript:alert(1)'))));
check('icon: the link URL is escaped', $box($link($star, ' href="' . $to . '?a=1&#038;b=2" aria-label="Star"')) === $render(array('link' => $to . '?a=1&b=2')));

// View, shape and alignment.
check('icon: every view has its class modifier', array() === array_filter(array('plain', 'framed', 'filled'), static fn($view) => $box($frame($star), $with('uniblocks-icon--center uniblocks-icon--' . $view . ' uniblocks-icon--circle')) !== $render(array('view' => $view))));
check('icon: an unlisted view falls back to plain', array() === array_filter(array('stacked', 'FRAMED', 'framed" onclick="x', array('framed')), static fn($view) => $html !== $render(array('view' => $view))));
check('icon: every shape has its class modifier', array() === array_filter(array('circle', 'square'), static fn($shape) => $box($frame($star), $with('uniblocks-icon--center uniblocks-icon--plain uniblocks-icon--' . $shape)) !== $render(array('shape' => $shape))));
check('icon: an unlisted shape falls back to circle', array() === array_filter(array('rounded', 'SQUARE', 'square" onclick="x', array('square')), static fn($shape) => $html !== $render(array('shape' => $shape))));
check('icon: every alignment has its class modifier', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $box($frame($star), $with('uniblocks-icon--' . $side . ' uniblocks-icon--plain uniblocks-icon--circle')) !== $render(array('alignment' => $side))));
check('icon: an unlisted alignment falls back to center', array() === array_filter(array('justify', 'LEFT', 'left" onclick="x', array('left')), static fn($side) => $html !== $render(array('alignment' => $side))));
check('icon: the modifiers come in the order alignment, view, shape', $box($frame($star), $with('uniblocks-icon--right uniblocks-icon--filled uniblocks-icon--square')) === $render(array('shape' => 'square', 'view' => 'filled', 'alignment' => 'right')));

// Style properties.
check('icon: the icon colour becomes the --uniblocks-icon-color variable on the root', $box($frame($star), $with() . ' style="--uniblocks-icon-color:#16a34a"') === $render(array('iconColor' => '#16a34a')));
check('icon: the background colour becomes the --uniblocks-icon-bg variable on the root', $box($frame($star), $with() . ' style="--uniblocks-icon-bg:#ABC"') === $render(array('backgroundColor' => '#ABC')));
check('icon: the size becomes the --uniblocks-icon-size variable in pixels', $box($frame($star), $with() . ' style="--uniblocks-icon-size:64px"') === $render(array('size' => 64)) && $box($frame($star), $with() . ' style="--uniblocks-icon-size:64.5px"') === $render(array('size' => '64.5')));
check('icon: an out-of-range size is clamped', $box($frame($star), $with() . ' style="--uniblocks-icon-size:8px"') === $render(array('size' => 0)) && $box($frame($star), $with() . ' style="--uniblocks-icon-size:400px"') === $render(array('size' => 999)));
check('icon: the three style properties share one style attribute, in definition order', $box($frame($star), $with('uniblocks-icon--left uniblocks-icon--filled uniblocks-icon--circle') . ' style="--uniblocks-icon-color:#fff;--uniblocks-icon-bg:#16a34a;--uniblocks-icon-size:64px"') === $render(array('size' => 64, 'backgroundColor' => '#16a34a', 'view' => 'filled', 'alignment' => 'left', 'iconColor' => '#fff')));
check('icon: no value, an emptied and an invalid one add no style attribute', array() === array_filter(array(array('iconColor' => ''), array('iconColor' => 'red'), array('backgroundColor' => '#fff;color:red'), array('backgroundColor' => '#fff" onmouseover="x'), array('iconColor' => array('#fff')), array('size' => null), array('size' => ''), array('size' => 'big'), array('size' => array(64)), array('size' => '64px;color:red')), static fn($raw) => $html !== $render($raw)));
check('icon: with native style the colours and the size are left to the builder', $box($frame($star), $with('uniblocks-icon--left uniblocks-icon--plain uniblocks-icon--circle')) === Renderer::render('icon', array('size' => 64, 'backgroundColor' => '#16a34a', 'alignment' => 'left', 'iconColor' => '#fff'), '', true));
check('icon: the class and the style join the ones the root attributes already carry', $box($frame($star), 'class="uniblocks-icon wp-block-test uniblocks-icon--right uniblocks-icon--plain uniblocks-icon--circle" style="color:red;--uniblocks-icon-size:64px" id="x"') === $render(array('alignment' => 'right', 'size' => 64), 'class="uniblocks-icon wp-block-test" style="color:red;" id="x"'));
check('icon: the template prints no variable itself and the stylesheet reads the three, without !important', false === strpos($file('render.php'), '--uniblocks-') && array() === array_filter(array('color: var(--uniblocks-icon-color, var(--uniblocks-accent, currentColor));', 'background: var(--uniblocks-icon-bg, transparent);', 'background: var(--uniblocks-icon-bg, var(--uniblocks-accent, #1f2937));', 'font-size: var(--uniblocks-icon-size, 3rem);'), static fn($rule) => false === strpos($file('style.css'), $rule)) && false === strpos($file('style.css'), '!important'));
check('icon: no rule of the stylesheet sits on the root class alone, which every inline icon of the plugin carries', 0 === preg_match('/^\.uniblocks-icon\s*[,{]/m', $file('style.css')) && 0 === preg_match('/,\s*\.uniblocks-icon\s*[,{]/', $file('style.css')) && false !== strpos(Icons::svg('star'), 'class="uniblocks-icon"'));

// Nothing to show.
check('icon: an emptied icon renders nothing', '' === $render(array('icon' => '')));
check('icon: a link, a label, a view and style values without an icon render nothing', '' === $render(array('icon' => '', 'link' => $to, 'label' => 'Name', 'view' => 'filled', 'shape' => 'square', 'alignment' => 'left', 'iconColor' => '#fff', 'backgroundColor' => '#16a34a', 'size' => 64)));

// Everything at once.
check('icon: icon, link in a new tab, label, view, shape, alignment and style', $box($link(Icons::svg('brand-facebook', 'uniblocks-icon__svg'), ' href="https://example.com/fb" target="_blank" rel="noopener" aria-label="Follow us on Facebook"'), $with('uniblocks-icon--left uniblocks-icon--filled uniblocks-icon--square') . ' style="--uniblocks-icon-color:#ffffff;--uniblocks-icon-bg:#1877f2;--uniblocks-icon-size:40px"') === $render(array('icon' => 'brand-facebook', 'link' => array('url' => 'https://example.com/fb', 'newTab' => true), 'label' => 'Follow us on Facebook', 'view' => 'filled', 'shape' => 'square', 'alignment' => 'left', 'iconColor' => '#ffffff', 'backgroundColor' => '#1877f2', 'size' => 40)));

// Hostile input.
$hostile = $render(array('icon' => '"><script>alert(1)</script>', 'link' => 'javascript:alert(2)', 'label' => '<script>alert(3)</script><b>Bold</b> & "quoted"', 'view' => 'filled" onclick="alert(4)', 'shape' => '"><script>', 'alignment' => '"><script>', 'iconColor' => 'red;background:url(x)', 'backgroundColor' => 'javascript:alert(5)', 'size' => '64px" onclick="alert(6)'));
check('icon hostile: no script tag, event handler or script protocol reaches the output', false === stripos($hostile, '<script') && false === stripos($hostile, 'onclick') && false === stripos($hostile, 'javascript:') && false === stripos($hostile, 'alert('));
check('icon hostile: markup in the label is dropped, the rest is escaped, and every other value falls back', $box($frame($star, ' role="img" aria-label="Bold &amp; &quot;quoted&quot;"')) === $hostile);
check('icon hostile: a label cannot break out of its attribute, on the frame or on the link', $box($frame($star, ' role="img" aria-label="&quot; onclick=&quot;alert(1)"')) === $render(array('label' => '" onclick="alert(1)')) && $box($link($star, ' href="' . $to . '" aria-label="&quot;&gt;"')) === $render(array('link' => $to, 'label' => '"><img src=x onerror=alert(1)>')) && $box($link($star, ' href="' . $to . '" aria-label="&#039; onfocus=&#039;alert(1)"')) === $render(array('link' => $to, 'label' => "' onfocus='alert(1)")));
check('icon hostile: a link URL cannot break out of its attribute', 1 === preg_match('@^<div class="uniblocks-icon uniblocks-icon--center uniblocks-icon--plain uniblocks-icon--circle">\n\t<a class="uniblocks-icon__link" href="[^" <>]+" aria-label="Star"><svg [^<>]+>.+</svg></a>\n</div>\n$@', $render(array('link' => $to . '"><script>alert(1)</script>'))) && 1 === preg_match('@<a class="uniblocks-icon__link" href="[^" <>]+" aria-label="Star"><svg @', $render(array('link' => $to . '" onclick="alert(1)'))));
check('icon hostile: wrong types everywhere render the defaults', $html === $render(array('icon' => new stdClass(), 'link' => true, 'label' => array('x'), 'view' => array('filled'), 'shape' => array('square'), 'alignment' => array('left'), 'iconColor' => array('#fff'), 'backgroundColor' => 5, 'size' => array(64))));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('icon: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-icon'))) === $GLOBALS['uniblocks_calls']);
