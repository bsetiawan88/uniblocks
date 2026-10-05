<?php
/**
 * Business hours component tests: the definition, the rendered HTML for the
 * defaults, the rows (day, opening and closing time, closed), the day every
 * row names for the script, the script that marks today in the browser, the
 * style properties, nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$root   = 'class="uniblocks-business-hours"';
$week   = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('business-hours', $raw, $attrs);
$row    = static fn(string $day, string $time, bool $closed = false) => '<li class="uniblocks-business-hours__row' . ($closed ? ' uniblocks-business-hours__row--closed' : '') . '" data-uniblocks-day="' . $day . '"><span class="uniblocks-business-hours__day">' . ucfirst($day) . '</span> <span class="uniblocks-business-hours__time">' . $time . '</span></li>';
$box    = static fn(array $rows, string $attrs = '') => '<div ' . ($attrs ?: $root) . ">\n\t<ul class=\"uniblocks-business-hours__list\" role=\"list\">\n\t\t" . implode("\n\t\t", $rows) . "\n\t</ul>\n</div>\n";
$one    = static fn(array $hours = array(), array $raw = array()) => $render(array('hours' => array($hours)) + $raw);
$usual  = array_merge(array_map(static fn($day) => $row($day, '09:00 &ndash; 17:00'), array_slice($week, 0, 5)), array($row('saturday', '10:00 &ndash; 14:00'), $row('sunday', 'Closed', true)));
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/business-hours/' . $file);

// Definition.
$def = Registry::get('business-hours');
check('business hours: the definition loads with its properties in order, rows of a day, an opening and a closing time', is_array($def) && array('hours', 'closedLabel', 'highlightColor', 'highlightTextColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('day' => 'select', 'opens' => 'text', 'closes' => 'text') === array_map(static fn($field) => $field['type'], $def['properties']['hours']['fields']) && $week === array_keys($def['properties']['hours']['fields']['day']['options']) && 'day' === $def['properties']['hours']['titleField']);
check('business hours: the default rows are the seven days of the week, in order', $week === array_column($def['properties']['hours']['default'], 'day'));
check('business hours: the style properties feed their variables', array('highlightColor' => '--uniblocks-business-hours-today-bg', 'highlightTextColor' => '--uniblocks-business-hours-today-color') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])));
check('business hours: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && !isset($def['requires']));

// Defaults.
$html = $render();
check('business hours defaults: a list of the seven days with their hours, Sunday closed', $box($usual) === $html && 7 === substr_count($html, '<li class="uniblocks-business-hours__row'));
check('business hours defaults: the root is a block that holds the list, which names its role', 0 === strpos($html, '<div class="uniblocks-business-hours">' . "\n\t" . '<ul class="uniblocks-business-hours__list" role="list">' . "\n") && 1 === substr_count($html, 'role="list"'));
check('business hours defaults: no row is marked as today on the server, and there is no style attribute', false === strpos($html, 'today') && false === strpos($html, 'aria-current') && false === strpos($html, 'style='));
check('business hours: the same input renders the same HTML', $html === $render());

// Rows.
check('business hours: a row is the name of its day and its opening and closing time, as text', $box(array($row('friday', '8 am &ndash; 6 &amp; later'))) === $one(array('day' => 'friday', 'opens' => '8 am', 'closes' => '6 & later')));
check('business hours: a row with one time shows it alone, zero included', $box(array($row('monday', '0'))) === $one(array('opens' => '0')) && $box(array($row('monday', '17:00'))) === $one(array('closes' => '17:00')) && $box(array($row('monday', 'By appointment'))) === $one(array('opens' => 'By appointment')));
check('business hours: a row without a time shows the text of a closed day and has its class modifier', $box(array($row('monday', 'Closed', true))) === $one() && $box(array($row('sunday', 'Shut &amp; locked', true))) === $one(array('day' => 'sunday', 'opens' => ' ', 'closes' => ''), array('closedLabel' => 'Shut & locked')) && $box(array($row('monday', '', true))) === $one(array(), array('closedLabel' => '')));
check('business hours: every day has its name and its data attribute, and an unlisted day falls back to Monday', array() === array_filter($week, static fn($day) => $box(array($row($day, 'Closed', true))) !== $one(array('day' => $day))) && array() === array_filter(array('funday', 'MONDAY', 0, 'sunday" onclick="x', array('sunday')), static fn($day) => $one() !== $one(array('day' => $day))));
check('business hours: the rows keep their order and a day may come twice', $box(array($row('sunday', '10 &ndash; 12'), $row('monday', '9 &ndash; 12'), $row('monday', '13 &ndash; 17'))) === $render(array('hours' => array(array('day' => 'sunday', 'opens' => '10', 'closes' => '12'), array('day' => 'monday', 'opens' => '9', 'closes' => '12'), array('day' => 'monday', 'opens' => '13', 'closes' => '17')))));
$GLOBALS['uniblocks_mark_i18n'] = true;
$marked = Registry::load(UNIBLOCKS_PATH . 'components/business-hours/component.json');
$GLOBALS['uniblocks_mark_i18n'] = false;
check('business hours: the names of the days are the translated option labels of the definition', '[uniblocks]Sunday' === $marked['properties']['hours']['fields']['day']['options']['sunday'] && false !== strpos($files('render.php'), "\$days = \$component['properties']['hours']['fields']['day']['options'];") && false !== strpos($files('render.php'), "esc_html(\$days[\$row['day']])"));
check('business hours: without rows nothing is rendered', '' === $render(array('hours' => array())) && '' === $render(array('hours' => array('x', 5), 'closedLabel' => 'Shut', 'highlightColor' => '#000')));

// Today.
$script = $files('script.js');
check('business hours: the template reads no date; the script reads the weekday in the browser', 0 === preg_match('/\b(date|gmdate|wp_date|date_i18n|current_time|time|strtotime|DateTime\w*)\s*\(/i', preg_replace('@^\s*(//|\*|/\*).*$@m', '', $files('render.php'))) && false !== strpos($script, 'new Date().getDay()'));
check('business hours: the script maps the weekday number to the day names of the definition, Sunday first', false !== strpos($script, "['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'][new Date().getDay()]") && array() === array_diff($week, array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday')));
check('business hours: the script adds the class of today to the rows of that day and names them the current date, also for rows that arrive later', false !== strpos($script, '.uniblocks-business-hours__row[data-uniblocks-day="${day}"]') && false !== strpos($script, "row.classList.add('uniblocks-business-hours__row--today')") && false !== strpos($script, "row.setAttribute('aria-current', 'date')") && false !== strpos($script, 'new MutationObserver(mark).observe(document.documentElement, { childList: true, subtree: true })'));
check('business hours: the script keeps its names out of the global scope', 1 === preg_match('/\*\/\n\{\n\tconst mark = /', $script) && "}\n" === substr($script, -2));
check('business hours: the stylesheet highlights the row of today from the style properties', false !== strpos($files('style.css'), "\n.uniblocks-business-hours .uniblocks-business-hours__row--today {\n\tbackground: var(--uniblocks-business-hours-today-bg, rgba(128, 128, 128, 0.15));\n\tcolor: var(--uniblocks-business-hours-today-color, inherit);\n"));

// Style properties.
check('business hours: the colours become their variables on the root, in definition order', $box($usual, $root . ' style="--uniblocks-business-hours-today-bg:#ff0;--uniblocks-business-hours-today-color:#000"') === $render(array('highlightTextColor' => '#000', 'highlightColor' => '#ff0')));
check('business hours: an invalid colour adds no style attribute', array() === array_filter(array(array('highlightColor' => 'yellow'), array('highlightTextColor' => '#fff;color:red'), array('highlightColor' => array('#000'))), static fn($raw) => $render() !== $render($raw)));
check('business hours: with native style the variables are left to the builder', $render() === Renderer::render('business-hours', array('highlightColor' => '#ff0'), '', true));
check('business hours: the style joins the root attributes already there', $box($usual, 'class="uniblocks-business-hours wp-block-test" style="color:red;--uniblocks-business-hours-today-bg:#000" id="x"') === $render(array('highlightColor' => '#000'), 'class="uniblocks-business-hours wp-block-test" style="color:red;" id="x"'));
check('business hours: the template prints no variable itself and the stylesheet reads both, without !important', false === strpos($files('render.php'), '--uniblocks-') && array() === array_filter(array('bg', 'color'), static fn($part) => false === strpos($files('style.css'), "var(--uniblocks-business-hours-today-$part, ")) && false === strpos($files('style.css'), '!important'));
check('business hours: the list and its rows lose the markers, the indents and the bullets of a theme, with two classes, and every selector starts with the root class', false !== strpos($files('style.css'), "\n.uniblocks-business-hours .uniblocks-business-hours__list {\n\tdisplay: grid;\n\tgap: var(--uniblocks-business-hours-gap, 0);\n\tmargin: 0;\n\tpadding: 0;\n\tlist-style: none;\n}") && false !== strpos($files('style.css'), "\n.uniblocks-business-hours .uniblocks-business-hours__row::before {\n\tcontent: none;\n}") && 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-business-hours(?![a-z0-9]))\S/m', $files('style.css')));

// Hostile input.
$html = $render(array('hours' => array('x', array('day' => '"><script>alert(1)</script>', 'opens' => '<script>alert(2)</script>9', 'closes' => '"><img src=x onerror=alert(3)>'), array('day' => 'sunday" onmouseover="alert(4)', 'opens' => array('9'), 'closes' => new stdClass())), 'closedLabel' => '<b onclick="alert(5)">Shut</b> & "gone"', 'highlightColor' => 'red;background:url(x)', 'highlightTextColor' => '#fff" onmouseover="x'));
check('business hours hostile: no script tag, element, event handler attribute or style attribute reaches the output', false === stripos($html, '<script') && false === strpos($html, 'onclick') && false === strpos($html, 'onerror') && false === strpos($html, 'onmouseover') && false === strpos($html, '<img') && false === strpos($html, '<b') && false === strpos($html, 'style='));
check('business hours hostile: markup in the times is dropped, the rest is escaped, and the other values fall back', $box(array($row('monday', '9 &ndash; &quot;&gt;'), $row('monday', 'Shut &amp; &quot;gone&quot;', true))) === $html);
check('business hours hostile: wrong types everywhere render the defaults', $render() === $render(array('hours' => 'x', 'closedLabel' => array('Shut'), 'highlightColor' => array('#000'), 'highlightTextColor' => new stdClass())));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('business hours: rendering enqueues the component style and script', array('wp_enqueue_style' => array(array('uniblocks-business-hours')), 'wp_enqueue_script' => array(array('uniblocks-business-hours'))) === $GLOBALS['uniblocks_calls']);
