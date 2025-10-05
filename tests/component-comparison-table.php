<?php
/**
 * Comparison table component tests: the definition, nothing to show without
 * plans, the table for a small input against the exact markup, the defaults,
 * the first four plans only, the cell of each plan, the fallback of a cell
 * kind, the escaping of names and texts, hostile input, the accent colour
 * and the assets.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), bool $native = false) => Renderer::render('comparison-table', $raw, '', $native);
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/comparison-table/' . $file);
$flat   = static fn(string $html) => preg_replace('/>\s+</', '><', trim($html));
$same   = static fn(string $html, string $expected) => $flat($html) === $flat($expected);

// Expected markup, built the way the template prints it; whitespace between tags is ignored by $same.
$svg_check = Icons::svg('check', 'uniblocks-comparison-table__mark') . '<span class="uniblocks-comparison-table__hidden">Included</span>';
$svg_cross = Icons::svg('x', 'uniblocks-comparison-table__mark uniblocks-comparison-table__mark--no') . '<span class="uniblocks-comparison-table__hidden">Not included</span>';
$th        = static fn(string $name, string $price = '', bool $high = false) => '<th scope="col" class="uniblocks-comparison-table__plan' . ($high ? ' uniblocks-comparison-table__plan--highlighted' : '') . '"><span class="uniblocks-comparison-table__name">' . $name . '</span>' . ('' === $price ? '' : '<span class="uniblocks-comparison-table__price">' . $price . '</span>') . '</th>';
$td        = static fn(string $inner, bool $high = false) => '<td class="uniblocks-comparison-table__cell' . ($high ? ' uniblocks-comparison-table__cell--highlighted' : '') . '">' . $inner . '</td>';
$cell      = static fn(string $kind, string $text, bool $high = false) => $td('check' === $kind ? $svg_check : ('cross' === $kind ? $svg_cross : $text), $high);
$row       = static fn(string $label, string $cells) => '<tr><th scope="row" class="uniblocks-comparison-table__feature">' . $label . '</th>' . $cells . '</tr>';
$table     = static fn(string $head, string $body) => '<div class="uniblocks-comparison-table"><div class="uniblocks-comparison-table__scroll"><table class="uniblocks-comparison-table__table"><thead><tr><td></td>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table></div></div>';

// Definition.
$def = Registry::get('comparison-table');
$props = is_array($def) ? without_entrance($def['properties']) : array();
check('comparison-table: the definition loads with its plans, features and accent colour, in order', array('plans', 'features', 'accentColor') === array_keys($props));
check('comparison-table: the plans are a repeater of name and price texts and a highlight switch', array('name' => 'text', 'price' => 'text', 'highlighted' => 'boolean') === array_map(static fn($field) => $field['type'], $props['plans']['fields']) && 'repeater' === $props['plans']['type']);
check('comparison-table: the features are a repeater of a label and four cell-and-text pairs, the cells selects of text, check and cross', array('label', 'cell1', 'text1', 'cell2', 'text2', 'cell3', 'text3', 'cell4', 'text4') === array_keys($props['features']['fields']) && array('text', 'check', 'cross') === array_keys($props['features']['fields']['cell4']['options']) && 'select' === $props['features']['fields']['cell2']['type'] && 'text' === $props['features']['fields']['text2']['type']);
check('comparison-table: the accent colour feeds --uniblocks-accent, and the definition is a content component for the three builders', array('accentColor' => '--uniblocks-accent') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $props)) && 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && !isset($def['requires']));

// Nothing to show.
check('comparison-table: no plans renders nothing, with or without features', '' === $render(array('plans' => array())) && '' === $render(array('plans' => array(), 'features' => array(array('label' => 'Projects')))));

// The table for a small input, against the exact markup.
$plans    = array(array('name' => 'Basic', 'price' => '$0'), array('name' => 'Pro', 'price' => '$9', 'highlighted' => true));
$features = array(
	array('label' => 'Projects', 'cell1' => 'text', 'text1' => '3', 'cell2' => 'text', 'text2' => 'Unlimited'),
	array('label' => 'Support', 'cell1' => 'cross', 'cell2' => 'check'),
	array('label' => '', 'cell1' => 'check', 'cell2' => 'check'),
);
check('comparison-table: a small table prints the plan heads, one row per feature with a label, and the cells of each plan, a row without label left out', $same($render(array('plans' => $plans, 'features' => $features)), $table($th('Basic', '$0') . $th('Pro', '$9', true), $row('Projects', $td('3') . $td('Unlimited', true)) . $row('Support', $td($svg_cross) . $td($svg_check, true)))));

// Defaults.
$head = $th('Basic') . $th('Pro', '', true) . $th('Team');
$body = $row('Projects', $cell('text', '10') . $cell('text', '25', true) . $cell('text', 'Unlimited'))
	. $row('Email support', $cell('check', '') . $cell('check', '', true) . $cell('check', ''))
	. $row('Priority support', $cell('cross', '') . $cell('check', '', true) . $cell('check', ''))
	. $row('Custom domain', $cell('cross', '') . $cell('cross', '', true) . $cell('check', ''));
check('comparison-table defaults: three plans with Pro highlighted, four features, and the same HTML on every call', $same($render(), $table($head, $body)) && $render() === $render());

// Only the first four plans are columns; a cell beyond them is not read.
$five = array_map(static fn($n) => array('name' => "P$n"), range(1, 5));
$wide = $render(array('plans' => $five, 'features' => array(array('label' => 'Seats', 'cell1' => 'text', 'text1' => '1', 'cell2' => 'text', 'text2' => '2', 'cell3' => 'text', 'text3' => '3', 'cell4' => 'text', 'text4' => '4', 'cell5' => 'text', 'text5' => '5'))));
check('comparison-table: only the first four plans get a column and a cell, a fifth plan and a fifth cell are left out', 4 === substr_count($wide, 'scope="col"') && 4 === substr_count($wide, '<td class="uniblocks-comparison-table__cell') && false === strpos($wide, 'P5') && false === strpos($wide, '5</td>'));

// Cell N belongs to plan N, and a cell kind other than the three falls back to its text.
check('comparison-table: an unknown cell kind is shown as its text', $same($render(array('plans' => array(array('name' => 'A')), 'features' => array(array('label' => 'L', 'cell1' => 'bogus', 'text1' => 'x')))), $table($th('A'), $row('L', $td('x')))));

// Escaping: names and texts are escaped, markup in them is stripped.
check('comparison-table: a name and a text with ampersands and quotes are escaped once', $same($render(array('plans' => array(array('name' => 'Tom & "Jerry"')), 'features' => array(array('label' => 'Q', 'cell1' => 'text', 'text1' => 'Tom & "Jerry"')))), $table($th('Tom &amp; &quot;Jerry&quot;'), $row('Q', $td('Tom &amp; &quot;Jerry&quot;')))));

// Hostile input: script and image tags and handlers do not reach the output.
$evil = $render(array('plans' => array(array('name' => '<script>alert(1)</script>Pro')), 'features' => array(array('label' => '<img src=x onerror=alert(1)>Label', 'cell1' => 'text', 'text1' => '<b onclick="x">y</b>'))));
check('comparison-table hostile: no script, image or handler reaches the output, and the text stays', false === stripos($evil, '<script') && false === stripos($evil, '<img') && false === stripos($evil, 'onerror') && false === stripos($evil, 'onclick') && $same($evil, $table($th('Pro'), $row('Label', $td('y')))));

// Accent colour and style.
$accent = $render(array('plans' => array(array('name' => 'A')), 'accentColor' => '#0af'));
check('comparison-table: the accent colour is the --uniblocks-accent of the root, and the native style leaves it to the builder', 0 === strpos($accent, '<div class="uniblocks-comparison-table" style="--uniblocks-accent:#0af">') && false === strpos($render(array('plans' => array(array('name' => 'A')), 'accentColor' => '#0af'), true), 'style='));
check('comparison-table: the template prints no style variable, and the stylesheet reads the accent with a fallback and without !important', false === strpos($files('render.php'), '--uniblocks-') && false !== strpos($files('style.css'), 'var(--uniblocks-accent, #1f2937)') && false === strpos($files('style.css'), '!important'));

// Assets: the stylesheet only, the component has no script.
$saved = $GLOBALS['uniblocks_calls'];
$GLOBALS['uniblocks_calls'] = array();
$render(array('plans' => array(array('name' => 'A'))));
$calls = $GLOBALS['uniblocks_calls'];
$GLOBALS['uniblocks_calls'] = $saved;
check('comparison-table: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-comparison-table'))) === $calls);
