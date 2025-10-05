<?php
/**
 * Star rating component tests: the definition, the rendered HTML for the
 * defaults, the stars (full, half, empty, number of stars), the accessible
 * name, the number and the review count, the alignment, the style properties
 * and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$root   = 'class="uniblocks-star-rating uniblocks-star-rating--left"';
$full   = Icons::svg('star', 'uniblocks-star-rating__star uniblocks-star-rating__star--full');
$empty  = Icons::svg('star', 'uniblocks-star-rating__star');
$half   = '<span class="uniblocks-star-rating__half">' . $empty . Icons::svg('star-half', 'uniblocks-star-rating__star uniblocks-star-rating__star--full') . '</span>';
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('star-rating', $raw, $attrs);
$stars  = static fn(int $fulls, int $halves, int $empties) => str_repeat($full, $fulls) . str_repeat($half, $halves) . str_repeat($empty, $empties);
$box    = static fn(string $row, string $name = 'Rated 4 out of 5', string $rest = '', string $attrs = '') => '<div ' . ($attrs ?: $root) . ' role="img" aria-label="' . $name . "\">\n\t<span class=\"uniblocks-star-rating__stars\" aria-hidden=\"true\">" . $row . "</span>\n" . $rest . "</div>\n";
$label  = static fn(string $text) => "\t<span class=\"uniblocks-star-rating__label\">$text</span>\n";
$count  = static fn(string $text) => "\t<span class=\"uniblocks-star-rating__count\">($text)</span>\n";
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/star-rating/' . $file);

// Definition.
$def = Registry::get('star-rating');
check('star rating: the definition loads with its properties in order', is_array($def) && array('rating', 'max', 'showLabel', 'count', 'alignment', 'starColor', 'emptyColor', 'size', 'gap', 'entrance', 'entranceDelay', 'entranceDuration', 'tooltipText', 'tooltipPosition', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']));
check('star rating: the style properties feed their variables', array('starColor' => '--uniblocks-star-rating-color', 'emptyColor' => '--uniblocks-star-rating-empty', 'size' => '--uniblocks-star-rating-size', 'gap' => '--uniblocks-star-rating-gap') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && !isset($def['properties']['size']['default'], $def['properties']['gap']['default']));
check('star rating: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);

// Defaults.
$html = $render();
check('star rating defaults: four full stars and an empty one in a block-level root that is one image named after the rating', $box($stars(4, 0, 1)) === $html && '' !== $full && $full !== $empty);
check('star rating defaults: the stars are hidden from assistive technology, and there is no number, no count and no style attribute', 1 === substr_count($html, 'aria-hidden="true"><svg') && 5 === substr_count($html, '<svg ') && false === strpos($html, '__label') && false === strpos($html, '__count') && false === strpos($html, 'style='));
check('star rating: the same input renders the same HTML', $html === $render());

// Stars.
check('star rating: the stars show the rating rounded to a half', $box($stars(3, 1, 1), 'Rated 3.4 out of 5') === $render(array('rating' => 3.4)) && $box($stars(3, 0, 2), 'Rated 3.2 out of 5') === $render(array('rating' => 3.2)) && $box($stars(4, 0, 1), 'Rated 3.8 out of 5') === $render(array('rating' => 3.8)) && $box($stars(4, 1, 0), 'Rated 4.5 out of 5') === $render(array('rating' => '4.5')));
check('star rating: a half star is an empty star under the filled half of one', '' !== Icons::svg('star-half') && 2 === substr_count($half, '<svg '));
check('star rating: no rating is all stars empty, the full rating all stars full', $box($stars(0, 0, 5), 'Rated 0 out of 5') === $render(array('rating' => 0)) && $box($stars(5, 0, 0), 'Rated 5 out of 5') === $render(array('rating' => 5)));
check('star rating: the number of stars follows the maximum, between one and ten', $box($stars(4, 0, 3), 'Rated 4 out of 7') === $render(array('max' => 7)) && $box($stars(1, 0, 0), 'Rated 1 out of 1') === $render(array('max' => 0)) && $box($stars(4, 0, 6), 'Rated 4 out of 10') === $render(array('max' => 99)) && $box($stars(4, 0, 2), 'Rated 4 out of 6') === $render(array('max' => 6.9)));
check('star rating: a rating outside its range is brought back into it', $box($stars(5, 0, 0), 'Rated 5 out of 5') === $render(array('rating' => 9)) && $box($stars(0, 0, 5), 'Rated 0 out of 5') === $render(array('rating' => -2)) && $box($stars(3, 0, 0), 'Rated 3 out of 3') === $render(array('rating' => 4, 'max' => 3)));

// Number, review count and accessible name.
check('star rating: the number is the rating over the maximum', $box($stars(4, 0, 1), 'Rated 4 out of 5', $label('4/5')) === $render(array('showLabel' => true)) && $box($stars(4, 1, 0), 'Rated 4.3 out of 5', $label('4.3/5')) === $render(array('showLabel' => 'yes', 'rating' => 4.3)));
check('star rating: a review count follows in brackets and joins the accessible name', $box($stars(4, 0, 1), 'Rated 4 out of 5, 1,280 reviews', $count('1,280')) === $render(array('count' => 1280)) && $box($stars(4, 0, 1), 'Rated 4 out of 5, 1 review', $label('4/5') . $count('1')) === $render(array('count' => 1, 'showLabel' => true)));
check('star rating: no count, a negative one and one that is not a number show none', array() === array_filter(array(0, -5, 'many', '1e999', array(3)), static fn($value) => $box($stars(4, 0, 1)) !== $render(array('count' => $value))));
$GLOBALS['uniblocks_mark_i18n'] = true;
$html = $render(array('count' => 2));
$GLOBALS['uniblocks_mark_i18n'] = false;
check('star rating: the accessible name is translatable', false !== strpos($html, 'aria-label="[uniblocks]Rated 4 out of 5, [uniblocks]2 reviews"'));

// Alignment.
check('star rating: every alignment has its class modifier', array() === array_filter(array('left', 'center', 'right'), static fn($side) => $box($stars(4, 0, 1), 'Rated 4 out of 5', '', 'class="uniblocks-star-rating uniblocks-star-rating--' . $side . '"') !== $render(array('alignment' => $side))));
check('star rating: an unlisted alignment falls back to left', array() === array_filter(array('justify', 'RIGHT', 'right" onclick="x', array('right')), static fn($side) => $box($stars(4, 0, 1)) !== $render(array('alignment' => $side))));

// Style properties.
check('star rating: the colours and sizes become their variables on the root, in definition order', $box($stars(4, 0, 1), 'Rated 4 out of 5', '', $root . ' style="--uniblocks-star-rating-color:#f00;--uniblocks-star-rating-empty:#ccc;--uniblocks-star-rating-size:30px;--uniblocks-star-rating-gap:4px"') === $render(array('gap' => 4, 'size' => 30, 'emptyColor' => '#ccc', 'starColor' => '#f00')));
check('star rating: an invalid colour or size adds no style attribute', array() === array_filter(array(array('starColor' => 'red'), array('emptyColor' => '#fff;color:red'), array('size' => 'big'), array('gap' => array(4))), static fn($raw) => $box($stars(4, 0, 1)) !== $render($raw)));
check('star rating: with native style the variables are left to the builder', $box($stars(4, 0, 1)) === Renderer::render('star-rating', array('starColor' => '#f00', 'size' => 30), '', true));
check('star rating: the classes, the role and the name join the root attributes already there', $box($stars(4, 0, 1), 'Rated 4 out of 5', '', 'class="uniblocks-star-rating wp-block-test uniblocks-star-rating--left" id="x"') === $render(array(), 'class="uniblocks-star-rating wp-block-test" id="x"'));
check('star rating: the template prints no variable itself and the stylesheet reads all four, without !important', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('color', 'empty', 'size', 'gap'), static fn($name) => false === strpos($files('style.css'), "var(--uniblocks-star-rating-$name, ")) && false === strpos($files('style.css'), '!important'));
check('star rating: every star is filled with its colour and every selector of the stylesheet starts with the root class', false !== strpos($files('style.css'), "\tfill: currentColor;\n") && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-star-rating(?![a-z0-9]))\S/m', $files('style.css')));

// Hostile input.
$html = $render(array('rating' => '<script>alert(1)</script>', 'max' => '"><script>', 'showLabel' => '<b>', 'count' => '" onclick="x', 'alignment' => '"><script>', 'starColor' => 'red;background:url(x)', 'emptyColor' => '#fff" onmouseover="x', 'size' => '1;color:red', 'gap' => '<i>'));
check('star rating hostile: nothing but the defaults reaches the output', $box($stars(4, 0, 1)) === $html);
check('star rating hostile: wrong types everywhere render the defaults', $render() === $render(array('rating' => array(3), 'max' => new stdClass(), 'showLabel' => array(), 'count' => array(9), 'alignment' => array('right'), 'starColor' => array('#000'), 'emptyColor' => new stdClass(), 'size' => array(1), 'gap' => true)));
check('star rating hostile: a very large count is printed as a number', 1 === preg_match('@<span class="uniblocks-star-rating__count">\([0-9,]+\)</span>@', $render(array('count' => 1e300))));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('star rating: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-star-rating'))) === $GLOBALS['uniblocks_calls']);
