<?php
/**
 * Pricing table component tests: the definition, the rendered HTML for the
 * defaults, the ribbon, the title and its tag, the description, the price with
 * its currency and period, the features with their check or cross, the button
 * it takes from the Button component, the style properties, nothing to show
 * and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$root    = 'class="uniblocks-pricing-table"';
$four    = array('10 projects', 'Unlimited members', 'Email support', 'Cancel anytime');
$render  = static fn(array $raw = array(), string $attrs = '') => Renderer::render('pricing-table', $raw, $attrs);
$button  = static fn(array $raw = array()) => Renderer::render('button', $raw + array('label' => 'Choose plan', 'alignment' => 'stretch'));
$ribbon  = static fn(string $text) => "\t<div class=\"uniblocks-pricing-table__ribbon\">$text</div>\n";
$title   = static fn(string $text = 'Standard', string $tag = 'h3') => "\t<$tag class=\"uniblocks-pricing-table__title\">$text</$tag>\n";
$summary = static fn(string $text = 'Everything a growing team needs.') => "\t<div class=\"uniblocks-pricing-table__summary\">$text</div>\n";
$price   = static fn(string $inner = '<span class="uniblocks-pricing-table__currency">$</span><span class="uniblocks-pricing-table__amount">29</span> <span class="uniblocks-pricing-table__period">/ month</span>') => "\t<div class=\"uniblocks-pricing-table__price\">$inner</div>\n";
$yes     = static fn(string $text) => '<li class="uniblocks-pricing-table__feature">' . Icons::svg('check', 'uniblocks-pricing-table__mark') . '<span class="uniblocks-pricing-table__text">' . $text . '</span></li>';
$no      = static fn(string $text) => '<li class="uniblocks-pricing-table__feature uniblocks-pricing-table__feature--excluded">' . Icons::svg('x', 'uniblocks-pricing-table__mark') . '<span class="uniblocks-pricing-table__text"><span class="uniblocks-pricing-table__hidden">Not included: </span>' . $text . '</span></li>';
$list    = static fn(?array $items = null) => "\t<ul class=\"uniblocks-pricing-table__features\" role=\"list\">\n\t\t" . implode("\n\t\t", $items ?? array_map($yes, $four)) . "\n\t</ul>\n";
$plan    = static fn(string $inner, string $attrs = '') => '<div ' . ($attrs ?: $root) . ">\n" . $inner . "</div>\n";
$top     = $title() . $summary() . $price();
$files   = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/pricing-table/' . $file);
$none    = array('title' => '', 'summary' => '', 'price' => '', 'features' => array(), 'buttonLabel' => '');

// Definition.
$def = Registry::get('pricing-table');
check('pricing table: the definition loads with its properties in order, one plan with features of a text and an on/off', is_array($def) && array('ribbon', 'title', 'titleTag', 'summary', 'currency', 'price', 'period', 'features', 'buttonLabel', 'buttonLink', 'accentColor', 'backgroundColor', 'textColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('text' => 'text', 'excluded' => 'boolean') === array_map(static fn($field) => $field['type'], $def['properties']['features']['fields']) && false === $def['properties']['features']['fields']['excluded']['default'] && 'text' === $def['properties']['features']['titleField']);
check('pricing table: no default row sets the on/off, so every builder starts from its own unchecked value', array_map(static fn($text) => array('text' => $text), $four) === $def['properties']['features']['default']);
check('pricing table: the style properties feed their variables, the accent colour the shared one the button falls back on', array('accentColor' => '--uniblocks-accent', 'backgroundColor' => '--uniblocks-pricing-table-bg', 'textColor' => '--uniblocks-pricing-table-color') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && false !== strpos((string) file_get_contents(UNIBLOCKS_PATH . 'components/button/style.css'), 'background: var(--uniblocks-button-bg, var(--uniblocks-accent, '));
check('pricing table: the definition is a content component for the three builders that requires Button', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('button') === $def['requires']);

// Defaults.
$html = $render();
check('pricing table defaults: the title in an h3, the description, the price, four checked features and a stretched button', $plan($top . $list() . $button()) === $html && 4 === substr_count($html, '<li class="uniblocks-pricing-table__feature"><svg class="uniblocks-icon uniblocks-pricing-table__mark" ') && false !== strpos($html, '<div class="uniblocks-button uniblocks-button--stretch">') && '' !== Icons::svg('check') && '' !== Icons::svg('x'));
check('pricing table defaults: no ribbon, no cross, no link and no style attribute', false === strpos($html, 'ribbon') && false === strpos($html, 'excluded') && false === strpos($html, 'href') && false === strpos($html, 'style='));
check('pricing table defaults: the list names its role', 1 === substr_count($html, '<ul class="uniblocks-pricing-table__features" role="list">'));
check('pricing table: the same input renders the same HTML', $html === $render());

// Ribbon, title and description.
check('pricing table: a ribbon comes first, as text', $plan($ribbon('Most &amp; best') . $top . $list() . $button()) === $render(array('ribbon' => 'Most & best')));
check('pricing table: the title takes every listed tag and an unlisted tag falls back to h3', array() === array_filter(array('h2', 'h3', 'h4', 'h5', 'h6', 'div'), static fn($tag) => $plan($title('Standard', $tag) . $summary() . $price() . $list() . $button()) !== $render(array('titleTag' => $tag))) && array() === array_filter(array('script', 'H2', 'h1', array('h2')), static fn($tag) => $render() !== $render(array('titleTag' => $tag))));
check('pricing table: the title and the description are printed as text, each on its own', $plan($title('A &amp; B') . $price() . $list() . $button()) === $render(array('title' => 'A & B', 'summary' => '')) && $plan($summary('C &amp; D') . $price() . $list() . $button()) === $render(array('title' => '', 'summary' => 'C & D')));

// Price.
check('pricing table: the price is the currency, the amount and the period, as text', $plan($title() . $summary() . $price('<span class="uniblocks-pricing-table__currency">&euro;</span><span class="uniblocks-pricing-table__amount">1.200,50</span> <span class="uniblocks-pricing-table__period">per year &amp; seat</span>') . $list() . $button()) === str_replace('€', '&euro;', $render(array('currency' => '€', 'price' => '1.200,50', 'period' => 'per year & seat'))));
check('pricing table: a price without a currency or a period shows the amount alone, zero and words included', $plan($title() . $summary() . $price('<span class="uniblocks-pricing-table__amount">0</span>') . $list() . $button()) === $render(array('currency' => '', 'price' => '0', 'period' => '')) && $plan($title() . $summary() . $price('<span class="uniblocks-pricing-table__amount">Free</span> <span class="uniblocks-pricing-table__period">/ month</span>') . $list() . $button()) === $render(array('currency' => '', 'price' => 'Free')));
check('pricing table: without a price the currency and the period are not shown', $plan($title() . $summary() . $list() . $button()) === $render(array('price' => '')) && false === strpos($render(array('price' => '')), '/ month'));

// Features.
$rows = array(array('text' => 'A & B'), array('text' => 'Left out', 'excluded' => true), array('text' => '', 'excluded' => true), array('text' => '0', 'excluded' => false));
check('pricing table: a feature is its text after a check, or after a cross when it is left out; a feature without text is left out', $plan($top . $list(array($yes('A &amp; B'), $no('Left out'), $yes('0'))) . $button()) === $render(array('features' => $rows)));
check('pricing table: the on/off of a feature reads what each builder stores', array() === array_filter(array(true, 1, '1', 'yes', 'on', 'true'), static fn($on) => $plan($top . $list(array($no('X'))) . $button()) !== $render(array('features' => array(array('text' => 'X', 'excluded' => $on))))) && array() === array_filter(array(false, 0, '', 'no', 'off', null, array('yes')), static fn($off) => $plan($top . $list(array($yes('X'))) . $button()) !== $render(array('features' => array(array('text' => 'X', 'excluded' => $off))))));
$GLOBALS['uniblocks_mark_i18n'] = true;
$html = $render(array('features' => array(array('text' => 'X', 'excluded' => true))));
$GLOBALS['uniblocks_mark_i18n'] = false;
check('pricing table: a feature that is left out says so in a translatable text for assistive technology, as its icon is hidden from it', false !== strpos($html, '<span class="uniblocks-pricing-table__hidden">[uniblocks]Not included: </span>X') && false !== strpos(Icons::svg('x'), 'aria-hidden="true"') && false !== strpos($files('style.css'), "\n.uniblocks-pricing-table__hidden {\n\tposition: absolute;\n\twidth: 1px;\n\theight: 1px;\n\toverflow: hidden;\n"));
check('pricing table: without features there is no list', $plan($top . $button()) === $render(array('features' => array())) && $plan($top . $button()) === $render(array('features' => array(array('text' => ' '), array('text' => '', 'excluded' => true)))));
check('pricing table: the list and its items lose the markers, the indents and the bullets of a theme, with two classes', false !== strpos($files('style.css'), "\n.uniblocks-pricing-table .uniblocks-pricing-table__features {\n\tdisplay: grid;\n\tgap: 0.5em;\n\tmargin: 0;\n\tpadding: 0;\n\tlist-style: none;\n") && false !== strpos($files('style.css'), "\n.uniblocks-pricing-table .uniblocks-pricing-table__feature::before {\n\tcontent: none;\n}"));

// Button.
$to = array('url' => 'https://example.test/buy', 'newTab' => true, 'nofollow' => true);
check('pricing table: the button is the markup of the Button component, stretched, with its label and its link', $plan($top . $list() . $button(array('label' => 'Buy now', 'link' => $to))) === $render(array('buttonLabel' => 'Buy now', 'buttonLink' => $to)) && false !== strpos($button(array('label' => 'Buy now', 'link' => $to)), 'href="https://example.test/buy" target="_blank" rel="noopener nofollow"><span class="uniblocks-button__label">Buy now</span></a>'));
check('pricing table: without a label there is no button', $plan($top . $list()) === $render(array('buttonLabel' => '', 'buttonLink' => $to)));
check('pricing table: each part stands alone, and a ribbon, a currency and a period alone are nothing to show', $plan($title()) === $render(array('title' => 'Standard') + $none) && $plan($list(array($yes('X')))) === $render(array('features' => array(array('text' => 'X'))) + $none) && $plan($button()) === $render(array('buttonLabel' => 'Choose plan') + $none) && '' === $render($none) && '' === $render(array('ribbon' => 'New', 'currency' => '$', 'period' => '/ month', 'accentColor' => '#f00') + $none));

// Style properties.
check('pricing table: the colours become their variables on the root, in definition order', $plan($top . $list() . $button(), $root . ' style="--uniblocks-accent:#f00;--uniblocks-pricing-table-bg:#fff;--uniblocks-pricing-table-color:#111"') === $render(array('textColor' => '#111', 'backgroundColor' => '#fff', 'accentColor' => '#f00')));
check('pricing table: the button carries no style of its own', false === strpos($button(), 'style=') && 1 === substr_count($render(array('accentColor' => '#f00')), 'style='));
check('pricing table: an invalid colour adds no style attribute', array() === array_filter(array(array('accentColor' => 'red'), array('backgroundColor' => '#fff;color:red'), array('textColor' => array('#000'))), static fn($raw) => $render() !== $render($raw)));
check('pricing table: with native style the variables are left to the builder', $render() === Renderer::render('pricing-table', array('accentColor' => '#f00', 'backgroundColor' => '#fff'), '', true));
check('pricing table: the style joins the root attributes already there', $plan($top . $list() . $button(), 'class="uniblocks-pricing-table wp-block-test" style="color:red;--uniblocks-accent:#000" id="x"') === $render(array('accentColor' => '#000'), 'class="uniblocks-pricing-table wp-block-test" style="color:red;" id="x"'));
check('pricing table: the template prints no variable itself and the stylesheet reads its own two and the accent, without !important and without button rules', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('pricing-table-bg', 'pricing-table-color', 'accent'), static fn($part) => false === strpos($files('style.css'), "var(--uniblocks-$part, ")) && false === strpos($files('style.css'), '!important') && false === strpos($files('style.css'), '.uniblocks-button'));
check('pricing table: the title is styled with two classes and every selector of the stylesheet starts with the root class', false !== strpos($files('style.css'), "\n.uniblocks-pricing-table .uniblocks-pricing-table__title {\n") && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-pricing-table(?![a-z0-9]))\S/m', $files('style.css')));

// Hostile input.
$html = $render(array('ribbon' => '<script>alert(1)</script>Hot', 'title' => '<script>alert(2)</script><b>Bold</b> & "quoted"', 'titleTag' => 'script', 'summary' => '"><img src=x onerror=alert(3)>', 'currency' => '<i onclick="alert(4)">$</i>', 'price' => '"><script>alert(5)</script>9', 'period' => '" onmouseover="alert(6)', 'features' => array('x', array('text' => '<script>alert(7)</script>One', 'excluded' => '"><script>'), array('text' => array('y'), 'excluded' => new stdClass())), 'buttonLabel' => '<b>Buy</b>', 'buttonLink' => 'javascript:alert(8)', 'accentColor' => 'red;background:url(x)', 'backgroundColor' => '#fff" onmouseover="x', 'textColor' => '<i>'));
check('pricing table hostile: no script tag, element, link or style attribute reaches the output, and a quote cannot open an attribute', false === stripos($html, '<script') && false === strpos($html, 'onclick') && false === strpos($html, 'onerror') && false === strpos($html, '<img') && false === strpos($html, '<i') && false === stripos($html, 'javascript:') && false === strpos($html, 'href') && false === strpos($html, 'style=') && false !== strpos($html, '<span class="uniblocks-pricing-table__period">&quot; onmouseover=&quot;alert(6)</span>'));
check('pricing table hostile: markup in the texts is dropped, the rest is escaped, and the other values fall back', $plan($ribbon('Hot') . $title('Bold &amp; &quot;quoted&quot;') . $summary('&quot;&gt;') . $price('<span class="uniblocks-pricing-table__currency">$</span><span class="uniblocks-pricing-table__amount">&quot;&gt;9</span> <span class="uniblocks-pricing-table__period">&quot; onmouseover=&quot;alert(6)</span>') . $list(array($yes('One'), $yes('Feature'))) . $button(array('label' => 'Buy'))) === $html);
check('pricing table hostile: wrong types everywhere render the defaults', $render() === $render(array('ribbon' => array('x'), 'title' => new stdClass(), 'titleTag' => array('h2'), 'summary' => array('y'), 'currency' => new stdClass(), 'price' => array(9), 'period' => array('z'), 'features' => 'x', 'buttonLabel' => new stdClass(), 'buttonLink' => true, 'accentColor' => array('#000'), 'backgroundColor' => new stdClass(), 'textColor' => 5)));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('pricing table: rendering enqueues its style and that of the Button component, and no script', array('wp_enqueue_style' => array(array('uniblocks-pricing-table'), array('uniblocks-button'))) === $GLOBALS['uniblocks_calls']);
