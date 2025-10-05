<?php
/**
 * Render baseline: the HTML of sample components, default and with values, must stay byte-identical across engine changes.
 *
 * Fixtures live in `tests/fixtures/render-baseline/<component>-<case>.html`. Rewrite them only for a deliberate change
 * (`UNIBLOCKS_UPDATE_FIXTURES=1 php run-tests.php`) and say so in the commit message.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Product;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

require_once __DIR__ . '/stand-ins/woocommerce.php';
// Stand-ins for what the product grid calls: slug cleaning and the [products] shortcode (a fixed list, the attributes echoed back).
if (!function_exists('sanitize_title')) {
	function sanitize_title($title) {
		return trim(preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) $title)), '-');
	}
}
if (!function_exists('do_shortcode')) {
	function do_shortcode($content) {
		return '<div class="woocommerce"><ul class="products" data-atts="' . esc_attr($content) . '"><li class="product">Product</li></ul></div>';
	}
}
(new ReflectionProperty(Registry::class, 'definitions'))->setValue(null, null);
(new ReflectionProperty(Product::class, 'preview'))->setValue(null, false);
$_SERVER['REQUEST_URI'] = '/blog/hello/';

$rows  = array(array('title' => 'One', 'content' => '<p>First</p>', 'text' => 'First', 'date' => '2020'), array('title' => 'Two', 'content' => '<p>Second</p>', 'text' => 'Second', 'date' => '2021'));
$link  = array('url' => 'https://example.com/a?x=1&y=2', 'newTab' => true, 'nofollow' => true);
$cases = array(
	'button'            => array('label' => 'Buy now', 'link' => $link, 'variant' => 'outline', 'size' => 'large', 'alignment' => 'center', 'backgroundColor' => '#112233', 'radius' => 8),
	'heading'           => array('text' => 'Hello world', 'tag' => 'h3', 'link' => $link, 'subheading' => 'Sub', 'separator' => true, 'alignment' => 'center', 'size' => 32),
	'info-box'          => array('title' => 'Box', 'text' => 'Body', 'link' => $link, 'linkLabel' => 'More', 'alignment' => 'left', 'accentColor' => '#ff0000'),
	'image'             => array('image' => array('url' => 'https://example.com/i.png', 'alt' => 'x'), 'caption' => 'Cap', 'link' => $link, 'alignment' => 'center', 'maxWidth' => 400),
	'tabs'              => array('items' => $rows, 'orientation' => 'vertical', 'accentColor' => '#00ff00'),
	'accordion'         => array('items' => $rows, 'allowMultiple' => true, 'titleTag' => 'h4'),
	'timeline'          => array('items' => $rows, 'layout' => 'alternating', 'gap' => 20),
	'table-of-contents' => array('title' => 'Contents', 'minLevel' => '3', 'listStyle' => 'bullets', 'collapsible' => true),
	'tooltip'           => array('text' => 'Hover', 'tip' => 'Tip text', 'position' => 'bottom', 'trigger' => 'click'),
	'ticker'            => array('label' => 'News', 'items' => array(array('text' => 'One', 'link' => $link), array('text' => 'Two')), 'speed' => 12, 'direction' => 'right', 'pauseOnHover' => false, 'accentColor' => '#ff0000'),
	'footer'            => array('brand' => 'Brand', 'text' => 'Text', 'firstTitle' => 'Menu', 'newsletterTitle' => 'News', 'newsletterText' => 'Body', 'buttonLabel' => 'Go', 'copyright' => 'C', 'backgroundColor' => '#112233', 'textColor' => '#ffffff'),
	'product-grid'      => array('preset' => 'on_sale', 'limit' => 3, 'columns' => 2, 'paginate' => true),
);
$update = (bool) getenv('UNIBLOCKS_UPDATE_FIXTURES');
foreach ($cases as $name => $values) // A bare image prints nothing, so its default case holds the one value that makes it print.
foreach (array('default' => 'image' === $name ? array('image' => array('url' => 'https://example.com/i.png')) : array(), 'values' => $values) as $case => $raw) {
	$file = __DIR__ . "/fixtures/render-baseline/$name-$case.html";
	// Ids from wp_unique_id() rise with every call in the run; the counter is not part of the markup under test.
	$html = preg_replace('/(uniblocks-' . $name . ')-\d+(?=-|"|\s)/', '$1-N', Renderer::render($name, $raw));
	if ($update) file_put_contents($file, $html);
	check("baseline: $name ($case) renders byte-identical to its fixture", is_file($file) && file_get_contents($file) === $html);
}
(new ReflectionProperty(Registry::class, 'definitions'))->setValue(null, null);
