<?php
/**
 * Alert component tests: the definition, the rendered HTML for the defaults,
 * the variant and its icon, the title and the text, the dismiss button and its
 * script, the style properties, nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$root    = 'class="uniblocks-alert uniblocks-alert--info"';
$render  = static fn(array $raw = array(), string $attrs = '') => Renderer::render('alert', $raw, $attrs);
$icon    = static fn(string $name = 'info') => "\t" . Icons::svg($name, 'uniblocks-alert__icon') . "\n";
$title   = static fn(string $text = 'Heads up') => "\t\t<div class=\"uniblocks-alert__title\">$text</div>\n";
$text    = static fn(string $html = "<p>This is a message that deserves attention.</p>\n") => "\t\t<div class=\"uniblocks-alert__text\">$html</div>\n";
$dismiss = "\t<button class=\"uniblocks-alert__dismiss\" type=\"button\" aria-label=\"Dismiss\">" . Icons::svg('x') . "</button>\n";
$box     = static fn(string $before, string $body, string $after = '', string $attrs = '') => '<div ' . ($attrs ?: $root) . " role=\"note\">\n" . $before . "\t<div class=\"uniblocks-alert__body\">\n" . $body . "\t</div>\n" . $after . "</div>\n";
$icons   = array('info' => 'info', 'success' => 'circle-check', 'warning' => 'triangle-exclamation-point', 'danger' => 'octagon-exclamation-point');
$files   = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/alert/' . $file);

// Definition.
$def = Registry::get('alert');
check('alert: the definition loads with its properties in order', is_array($def) && array('variant', 'title', 'text', 'showIcon', 'icon', 'dismissible', 'backgroundColor', 'textColor', 'accentColor', 'radius', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array_keys($icons) === array_keys($def['properties']['variant']['options']));
check('alert: the style properties feed their variables', array('backgroundColor' => '--uniblocks-alert-bg', 'textColor' => '--uniblocks-alert-color', 'accentColor' => '--uniblocks-alert-accent', 'radius' => '--uniblocks-alert-radius') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && !isset($def['properties']['radius']['default']));
check('alert: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);

// Defaults.
$html = $render();
check('alert defaults: an info note with its icon, the title and the text', $box($icon(), $title() . $text()) === $html && '' !== Icons::svg('info'));
check('alert defaults: no dismiss button and no style attribute', false === strpos($html, '<button') && false === strpos($html, 'style='));
check('alert: the same input renders the same HTML', $html === $render());

// Variant and icon.
check('alert: every variant has its class modifier and its own icon', array() === array_filter(array_keys($icons), static fn($variant) => '' === Icons::svg($icons[$variant]) || $box($icon($icons[$variant]), $title() . $text(), '', 'class="uniblocks-alert uniblocks-alert--' . $variant . '"') !== $render(array('variant' => $variant))));
check('alert: an unlisted variant falls back to info', array() === array_filter(array('primary', 'DANGER', 'danger" onclick="x', array('danger')), static fn($variant) => $render() !== $render(array('variant' => $variant))));
check('alert: an icon of its own replaces that of the variant', $box($icon('flame'), $title() . $text(), '', 'class="uniblocks-alert uniblocks-alert--danger"') === $render(array('variant' => 'danger', 'icon' => 'flame')));
check('alert: an unknown icon name leaves the icon of the variant', array() === array_filter(array('no-such-icon', '<svg onload=alert(1)>', array('flame'), 5), static fn($name) => $render() !== $render(array('icon' => $name))));
check('alert: the icon can be switched off', $box('', $title() . $text()) === $render(array('showIcon' => false)) && $box('', $title() . $text()) === $render(array('showIcon' => '', 'icon' => 'flame')));
check('alert: the stylesheet has a rule for every variant', array() === array_filter(array_keys($icons), static fn($variant) => false === strpos($files('style.css'), "\n.uniblocks-alert--$variant {\n")));

// Title and text.
check('alert: the title is printed as text and the text keeps its paragraphs and its inline markup', $box($icon(), $title('A &amp; B') . $text("<p>One</p>\n<p>Two <strong>bold</strong></p>\n")) === $render(array('title' => 'A & B', 'text' => "One\n\nTwo <strong>bold</strong>")));
check('alert: a title alone and a text alone', $box($icon(), $title()) === $render(array('text' => '')) && $box($icon(), $text()) === $render(array('title' => '')));
check('alert: without a title and a text nothing is rendered', '' === $render(array('title' => '', 'text' => '')) && '' === $render(array('title' => ' ', 'text' => " \n ", 'icon' => 'flame', 'dismissible' => true, 'backgroundColor' => '#000')));

// Dismiss button.
check('alert: a dismissible box ends with a named button holding the close icon', $box($icon(), $title() . $text(), $dismiss) === $render(array('dismissible' => true)) && '' !== Icons::svg('x') && $box('', $text(), $dismiss) === $render(array('dismissible' => 'yes', 'showIcon' => false, 'title' => '')));
$GLOBALS['uniblocks_mark_i18n'] = true;
$html = $render(array('dismissible' => true));
$GLOBALS['uniblocks_mark_i18n'] = false;
check('alert: the name of the button is translatable', false !== strpos($html, 'aria-label="[uniblocks]Dismiss"'));
check('alert: the script hides the box of a clicked button and the stylesheet lets a hidden box go', false !== strpos($files('script.js'), ".closest('.uniblocks-alert__dismiss')?.closest('.uniblocks-alert')") && false !== strpos($files('script.js'), 'alert.hidden = true') && false !== strpos($files('style.css'), ".uniblocks-alert[hidden] {\n\tdisplay: none;\n}"));
check('alert: the button loses the look of a theme button at rest (two classes) and on hover and focus (three), and keeps a focus ring', false !== strpos($files('style.css'), ".uniblocks-alert .uniblocks-alert__dismiss,\n.uniblocks-alert .uniblocks-alert__dismiss:is(:hover, :focus) {\n\tborder: 0;\n\tbackground: none;\n") && false !== strpos($files('style.css'), ".uniblocks-alert .uniblocks-alert__dismiss:focus-visible {\n\toutline: 2px solid currentColor;\n"));

// Style properties.
check('alert: the colours and the radius become their variables on the root, in definition order, before the role', $box($icon(), $title() . $text(), '', $root . ' style="--uniblocks-alert-bg:#000;--uniblocks-alert-color:#fff;--uniblocks-alert-accent:#f00;--uniblocks-alert-radius:12px"') === $render(array('radius' => 12, 'accentColor' => '#f00', 'textColor' => '#fff', 'backgroundColor' => '#000')));
check('alert: an invalid colour or radius adds no style attribute', array() === array_filter(array(array('backgroundColor' => 'red'), array('textColor' => '#fff;color:red'), array('accentColor' => array('#000')), array('radius' => 'round')), static fn($raw) => $render() !== $render($raw)));
check('alert: with native style the variables are left to the builder', $render() === Renderer::render('alert', array('backgroundColor' => '#000', 'radius' => 12), '', true));
check('alert: the class, the style and the role join the root attributes already there', $box($icon(), $title() . $text(), '', 'class="uniblocks-alert wp-block-test uniblocks-alert--info" style="color:red;--uniblocks-alert-bg:#000" id="x"') === $render(array('backgroundColor' => '#000'), 'class="uniblocks-alert wp-block-test" style="color:red;" id="x"'));
check('alert: the template prints no variable itself and the stylesheet reads all four, without !important', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('bg', 'color', 'accent', 'radius'), static fn($name) => false === strpos($files('style.css'), "var(--uniblocks-alert-$name, ")) && false === strpos($files('style.css'), '!important'));
check('alert: every selector of the stylesheet starts with the root class', 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-alert(?![a-z0-9]))\S/m', $files('style.css')));

// Hostile input.
$html = $render(array('variant' => '"><script>', 'title' => '<script>alert(1)</script><b>Bold</b> & "quoted"', 'text' => '<script>alert(2)</script>Fine <b onclick="alert(3)">text</b>', 'showIcon' => '<b>', 'icon' => '"><script>alert(4)</script>', 'dismissible' => array('yes'), 'backgroundColor' => 'red;background:url(x)', 'textColor' => '#fff" onmouseover="x', 'accentColor' => '<i>', 'radius' => '1;color:red'));
check('alert hostile: no script tag, event handler attribute or style attribute reaches the output', false === stripos($html, '<script') && false === strpos($html, 'onclick') && false === strpos($html, 'onmouseover') && false === strpos($html, 'style='));
check('alert hostile: markup in the title is dropped, the rest is escaped, and the other values fall back', $box('', $title('Bold &amp; &quot;quoted&quot;') . $text("<p>Fine <b>text</b></p>\n")) === $html);
check('alert hostile: a title cannot add an element or an attribute', $box($icon(), $title('&quot;&gt;') . $text()) === $render(array('title' => '"><img src=x onerror=alert(1)>')) && $box($icon(), $title('&quot; onclick=&quot;alert(1)') . $text()) === $render(array('title' => '" onclick="alert(1)')));
check('alert hostile: wrong types everywhere render the defaults', $render() === $render(array('variant' => array('danger'), 'title' => array('x'), 'text' => new stdClass(), 'showIcon' => 'yes', 'icon' => new stdClass(), 'dismissible' => new stdClass(), 'backgroundColor' => array('#000'), 'textColor' => new stdClass(), 'accentColor' => 5, 'radius' => array(1))));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('alert: rendering enqueues the component style and script', array('wp_enqueue_style' => array(array('uniblocks-alert')), 'wp_enqueue_script' => array(array('uniblocks-alert'))) === $GLOBALS['uniblocks_calls']);
