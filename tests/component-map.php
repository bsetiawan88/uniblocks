<?php
/**
 * Map component tests: the definition, nothing to show, the placeholder with
 * its button and link (no map frame and no embed address before a click), the
 * title and button label, the script that loads the map, the style property
 * and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$address = '1600 Amphitheatre Pkwy, Mountain View, CA';
$query   = '1600%20Amphitheatre%20Pkwy%2C%20Mountain%20View%2C%20CA';
$render  = static fn(array $raw = array(), string $attrs = '') => Renderer::render('map', $raw, $attrs);
$files   = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/map/' . $file);
$box     = static fn(string $title = '', string $name = '1600 Amphitheatre Pkwy, Mountain View, CA', string $label = 'Show map', string $root = 'class="uniblocks-map" style="--uniblocks-map-height:400px"', string $link = 'Open in Google Maps') => "<div $root>\n\t<div class=\"uniblocks-map__frame\">\n\t\t<div class=\"uniblocks-map__placeholder\">\n\t\t\t" . ('' === $title ? '' : '<p class="uniblocks-map__title">' . $title . "</p>\n") . "\t\t\t<p class=\"uniblocks-map__address\">1600 Amphitheatre Pkwy, Mountain View, CA</p>\n\t\t\t<button class=\"uniblocks-map__load\" type=\"button\" data-uniblocks-map=\"1600%20Amphitheatre%20Pkwy%2C%20Mountain%20View%2C%20CA\" data-uniblocks-title=\"$name\" aria-label=\"$label: $name\">$label</button>\n\t\t</div>\n\t</div>\n\t<a class=\"uniblocks-map__link\" href=\"https://www.google.com/maps/search/?api=1&#038;query=1600%20Amphitheatre%20Pkwy%2C%20Mountain%20View%2C%20CA\" target=\"_blank\" rel=\"noopener noreferrer\">$link</a>\n</div>\n";

// Definition.
$def = Registry::get('map');
check('map: the definition loads with its properties in order', is_array($def) && array('address', 'title', 'buttonLabel', 'height', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']));
check('map: the address, title and button label are texts, the label "Show map" by default', array('text', 'text', 'text') === array_column(array_slice($def['properties'], 0, 3), 'type') && '' === $def['properties']['address']['default'] && '' === $def['properties']['title']['default'] && 'Show map' === $def['properties']['buttonLabel']['default']);
check('map: the height is a style number of 150 to 1000 px, 400 by default', array('height' => '--uniblocks-map-height') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && array(400, 150, 1000, 'px') === array($def['properties']['height']['default'], $def['properties']['height']['min'], $def['properties']['height']['max'], $def['properties']['height']['unit']));
check('map: the definition is a media component for the three builders', 'media' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && !isset($def['requires']));

// Nothing to show.
check('map: no address renders nothing', '' === $render() && '' === $render(array('title' => 'Office', 'buttonLabel' => 'Go', 'height' => 300)));
check('map: an address of blanks, of markup only or of another type renders nothing', array() === array_filter(array('', " \n\t ", '<b></b>', null, array($address), new stdClass()), static fn($value) => '' !== $render(array('address' => $value))));

// Placeholder: the address, the button and the link.
$html = $render(array('address' => $address));
check('map: an address is a block box holding the address and the button, with the link below', $box() === $html && 0 === strpos($html, '<div '));
check('map: the page prints no map frame and no embed address before a click', false === stripos($html, '<iframe') && false === stripos($html, 'output=embed') && false === stripos($html, 'google.com/maps?') && false === stripos($html, 'src=') && false === stripos($html, '<script'));
check('map: the only outside address printed is the Google Maps search link', array('https://www.google.com/maps/search/?api=1&#038;query=' . $query) === (preg_match_all('#(?:https?:)?//[^"\s<>]+#', $html, $urls) ? $urls[0] : array()));
check('map: the link opens in a new tab without referrer and the button is a real button', false !== strpos($html, ' target="_blank" rel="noopener noreferrer">Open in Google Maps</a>') && false !== strpos($html, '<button class="uniblocks-map__load" type="button" '));
check('map: the address is encoded once for the button and the link', 1 === substr_count($html, 'data-uniblocks-map="' . $query . '"') && false !== strpos($html, 'query=' . $query . '"') && $query === rawurlencode($address));

// Title and button label.
check('map: a title is the caption and names the button and the map to come', $box('Our office', 'Our office') === $render(array('address' => $address, 'title' => 'Our office')));
check('map: a button label replaces "Show map", an empty one falls back to it', $box('', $address, 'View the map') === $render(array('address' => $address, 'buttonLabel' => 'View the map')) && $html === $render(array('address' => $address, 'buttonLabel' => ' ')));
$GLOBALS['uniblocks_mark_i18n'] = true;
$marked = $render(array('address' => $address, 'buttonLabel' => ''));
$GLOBALS['uniblocks_mark_i18n'] = false;
check('map: the fallback label and the link text are translatable', $box('', $address, '[uniblocks]Show map', 'class="uniblocks-map" style="--uniblocks-map-height:400px"', '[uniblocks]Open in Google Maps') === $marked);

// The script: the only place the embed address exists, on one fixed host.
$script = $files('script.js');
check('map script: the only address is the keyless embed on www.google.com', array('https://www.google.com/maps?q=') === (preg_match_all('#https?://[^\'"`\s]+#', $script, $urls) ? $urls[0] : array()) && 1 === preg_match_all('/[a-z0-9-]+(?:\.[a-z0-9-]+)+\.(?:com|net|org|io)/i', $script) && false !== strpos($script, "'&output=embed'"));
check('map script: the map is made on a click of the button, from an encoded address of a fixed form', 1 === substr_count($script, "document.addEventListener('click',") && 1 === substr_count($script, "document.createElement('iframe')") && strpos($script, "document.addEventListener('click',") < strpos($script, "document.createElement('iframe')") && false !== strpos($script, "target.closest('.uniblocks-map__load')") && false !== strpos($script, "if (!/^[\\w.~%-]+$/.test(query)) return;"));
check('map script: what the template prints fits the form the script accepts, hostile addresses too', array() === array_filter(array($address, '"><script>x</script>', "javascript:alert(1) 'x' & y", 'Straße 5, Köln'), static fn($value) => 1 !== preg_match('/^[\w.~%-]+$/D', rawurlencode($value))));
check('map script: the map replaces the placeholder, is lazy, keeps the referrer policy, takes the focus and carries a title', false !== strpos($script, "button.closest('.uniblocks-map__placeholder').replaceWith(map)") && false !== strpos($script, "loading: 'lazy'") && false !== strpos($script, "referrerPolicy: 'no-referrer-when-downgrade'") && false !== strpos($script, 'map.focus()') && false !== strpos($script, 'title: button.dataset.uniblocksBlockTitle'));
check('map script: nothing runs before a click and nothing is written as markup', 0 === preg_match('/innerHTML|insertAdjacentHTML|document\.write|eval\(|fetch\(|XMLHttpRequest|new Image|DOMContentLoaded|IntersectionObserver/', $script));

// Style property.
check('map: the height becomes its variable on the root, clamped to its range', $box('', $address, 'Show map', 'class="uniblocks-map" style="--uniblocks-map-height:250px"') === $render(array('address' => $address, 'height' => 250)) && $box('', $address, 'Show map', 'class="uniblocks-map" style="--uniblocks-map-height:1000px"') === $render(array('address' => $address, 'height' => 99999)) && $box('', $address, 'Show map', 'class="uniblocks-map" style="--uniblocks-map-height:150px"') === $render(array('address' => $address, 'height' => 0)));
check('map: with native style the height is left to the builder', $box('', $address, 'Show map', 'class="uniblocks-map"') === Renderer::render('map', array('address' => $address, 'height' => 250), '', true));
check('map: the template prints no style variable itself and the stylesheet reads it, without !important', false === strpos($files('render.php'), '--uniblocks-') && false !== strpos($files('style.css'), 'height: var(--uniblocks-map-height, 400px);') && false === strpos($files('style.css'), '!important'));

// Hostile input.
$evil = $render(array('address' => "\" onmouseover=\"alert(1)\"><script>alert(2)</script> javascript:alert(3) 'x' & y", 'title' => '"><img src=x onerror=alert(4)>', 'buttonLabel' => '" onclick="x', 'height' => '9;color:red'));
check('map hostile: no script tag, no image and no new attribute reach the output', false === stripos($evil, '<script') && false === stripos($evil, '<img') && 0 === preg_match('/\son\w+="/', $evil) && 1 === substr_count($evil, '<button ') && 1 === substr_count($evil, '<a '));
check('map hostile: every attribute value is free of raw quotes and angle brackets', 0 === preg_match('/="[^"]*[<>][^"]*"/', $evil) && 0 === substr_count($evil, '"') % 2);
check('map hostile: the address reaches the button and the link encoded, so javascript: stays inside the Google query', 1 === preg_match('/ data-uniblocks-map="([^"]*)"/', $evil, $match) && 1 === preg_match('/^[\w.~%-]+$/D', $match[1]) && 1 === preg_match('@ href="https://www\.google\.com/maps/search/\?api=1&#038;query=[\w.~%-]+" target="_blank"@', $evil) && false !== strpos($evil, '<p class="uniblocks-map__address">&quot; onmouseover=&quot;alert(1)&quot;&gt; javascript:alert(3) &#039;x&#039; &amp; y</p>'));
check('map hostile: wrong types fall back to the defaults', $html === $render(array('address' => $address, 'title' => array('x'), 'buttonLabel' => new stdClass(), 'height' => array(1))));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render(array('address' => $address));
check('map: rendering enqueues the component style and script', array('wp_enqueue_style' => array(array('uniblocks-map')), 'wp_enqueue_script' => array(array('uniblocks-map'))) === $GLOBALS['uniblocks_calls']);
