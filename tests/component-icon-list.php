<?php
/**
 * Icon list component tests: the definition, the rendered HTML for the
 * defaults, the rows (icon, text, link), the layout, the divider, the style
 * properties (icon colour, icon size, gap), nothing to show and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Icons;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$to     = 'https://example.test/go';
$check  = Icons::svg('check', 'uniblocks-icon-list__icon');
$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('icon-list', $raw, $attrs);
$text   = static fn(string $html) => '<span class="uniblocks-icon-list__text">' . $html . '</span>';
$item   = static fn(string $html) => "\t<li class=\"uniblocks-icon-list__item\">$html</li>\n";
$anchor = static fn(string $html, string $attrs) => '<a class="uniblocks-icon-list__link" ' . $attrs . '>' . $html . '</a>';
$list   = static fn(string $inner, string $attrs = 'class="uniblocks-icon-list uniblocks-icon-list--vertical"') => "<ul $attrs role=\"list\">\n$inner</ul>\n";
$one    = static fn(array $row = array(), array $raw = array()) => $render(array('items' => array($row + array('text' => 'One'))) + $raw);
$plain  = $item($check . $text('One'));
$files  = static fn(string $file) => (string) file_get_contents(UNIBLOCKS_PATH . 'components/icon-list/' . $file);
$grid   = static fn(string $variant, string $inner, string $columns = '1') => "<ul class=\"uniblocks-icon-list uniblocks-icon-list--$variant uniblocks-icon-list--cols-$columns\" role=\"list\">\n$inner</ul>\n";
$named  = static fn(array $raw = array()) => $render(array('items' => array(array('text' => 'One'))) + $raw);
$ring   = Icons::svg('check', 'uniblocks-icon-list__icon uniblocks-icon-list__icon--circle');
$heading = static fn(string $html) => '<span class="uniblocks-icon-list__title">' . $html . '</span>';
$body   = static fn(string $html) => '<div class="uniblocks-icon-list__description">' . $html . '</div>';

// Definition.
$def = Registry::get('icon-list');
check('icon list: the definition loads with its properties in order', is_array($def) && array('items', 'layout', 'divider', 'iconColor', 'iconSize', 'gap', 'columns', 'variant', 'badgeColor', 'titleColor', 'descriptionColor', 'entrance', 'entranceDelay', 'entranceDuration', 'sticky', 'stickyOffset', 'visibility') === array_keys($def['properties']) && array('text', 'title', 'description', 'icon', 'link') === array_keys($def['properties']['items']['fields']) && 'text' === $def['properties']['items']['titleField']);
check('icon list: the item fields add a title and a description after the text', 'text' === $def['properties']['items']['fields']['title']['type'] && '' === $def['properties']['items']['fields']['title']['default'] && 'richtext' === $def['properties']['items']['fields']['description']['type'] && '' === $def['properties']['items']['fields']['description']['default']);
check('icon list: the columns and the variant hold their options and defaults', array(1, 2, 3, 4) === array_keys($def['properties']['columns']['options']) && '1' === $def['properties']['columns']['default'] && array('list', 'cards', 'mini', 'fancy', 'compact', 'badge') === array_keys($def['properties']['variant']['options']) && 'list' === $def['properties']['variant']['default'] && '1.2.0' === $def['version']);
check('icon list: the style properties feed their variables', array('iconColor' => '--uniblocks-accent', 'iconSize' => '--uniblocks-icon-list-icon-size', 'gap' => '--uniblocks-icon-list-gap', 'badgeColor' => '--uniblocks-icon-list-badge', 'titleColor' => '--uniblocks-icon-list-title-color', 'descriptionColor' => '--uniblocks-icon-list-description-color') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $def['properties'])) && !isset($def['properties']['iconSize']['default'], $def['properties']['gap']['default']));
check('icon list: the definition is a content component for the three builders', 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && array('gutenberg' => 'editor-ul', 'elementor' => 'eicon-bullet-list') === $def['icon']);

// Defaults.
$html = $render();
check('icon list defaults: three rows, each the check icon and its text, in a vertical list', $list($item($check . $text('First benefit')) . $item($check . $text('Second benefit')) . $item($check . $text('Third benefit'))) === $html && '' !== $check);
check('icon list defaults: the root names its list role, after its classes', 0 === strpos($html, '<ul class="uniblocks-icon-list uniblocks-icon-list--vertical" role="list">' . "\n") && 1 === substr_count($html, 'role='));
check('icon list defaults: three inline svgs, no link and no style attribute', 3 === substr_count($html, '<svg class="uniblocks-icon uniblocks-icon-list__icon" ') && false === strpos($html, '<a') && false === strpos($html, 'style='));
check('icon list: the same input renders the same HTML', $html === $render());

// Rows: icon and text.
check('icon list: a row is its icon and its text', $list($plain) === $one());
check('icon list: another icon of the library is printed as its inline svg', $list($item(Icons::svg('heart', 'uniblocks-icon-list__icon') . $text('One'))) === $one(array('icon' => 'heart')));
check('icon list: an emptied icon leaves the text alone', $list($item($text('One'))) === $one(array('icon' => '')));
check('icon list: an unknown icon name falls back to the check icon', array() === array_filter(array('no-such-icon', 'Heart', '../icons', '<svg onload=alert(1)>', array('heart'), 5), static fn($icon) => $list($plain) !== $one(array('icon' => $icon))));
check('icon list: a row with missing fields takes the field defaults', $list($item($check . $text('List item'))) === $render(array('items' => array(array()))));
check('icon list: a text of 0 is printed', $list($item($check . $text('0'))) === $one(array('text' => '0')));
check('icon list: a row without text is left out, the others keep their order', $list($item($check . $text('A')) . $item($check . $text('C'))) === $render(array('items' => array(array('text' => 'A'), array('text' => ''), array('text' => "  \n "), array('text' => 'C')))));
check('icon list: a row that is not a list of fields is dropped', $list($plain) === $render(array('items' => array('x', 5, null, array('text' => 'One')))));

// Rows: link.
check('icon list: a link wraps the icon and the text', $list($item($anchor($check . $text('One'), 'href="' . $to . '"'))) === $one(array('link' => array('url' => $to))) && $list($item($anchor($check . $text('One'), 'href="' . $to . '"'))) === $one(array('link' => $to)));
check('icon list: a link without an icon wraps the text', $list($item($anchor($text('One'), 'href="' . $to . '"'))) === $one(array('link' => $to, 'icon' => '')));
check('icon list: a link in a new tab gets target and rel', $list($item($anchor($check . $text('One'), 'href="' . $to . '" target="_blank" rel="noopener nofollow"'))) === $one(array('link' => array('url' => $to, 'newTab' => true, 'nofollow' => 'yes'))) && $list($item($anchor($check . $text('One'), 'href="' . $to . '" rel="nofollow"'))) === $one(array('link' => array('url' => $to, 'nofollow' => true))));
check('icon list: link flags without a URL add no link', $list($plain) === $one(array('link' => array('url' => '', 'newTab' => true, 'nofollow' => true))));
check('icon list: a script link adds no link', $list($plain) === $one(array('link' => 'javascript:alert(1)')) && $list($plain) === $one(array('link' => array('url' => 'javascript:alert(1)', 'newTab' => true))));
check('icon list: the link URL is escaped', false !== strpos($one(array('link' => $to . '?a=1&b=2')), '<a class="uniblocks-icon-list__link" href="' . $to . '?a=1&#038;b=2">'));
check('icon list: linked and unlinked rows mix', $list($item($anchor($check . $text('A'), 'href="' . $to . '"')) . $item($check . $text('B'))) === $render(array('items' => array(array('text' => 'A', 'link' => $to), array('text' => 'B')))));

// Layout and divider.
check('icon list: the inline layout has its class modifier', $list($plain, 'class="uniblocks-icon-list uniblocks-icon-list--inline"') === $one(array(), array('layout' => 'inline')) && $list($plain) === $one(array(), array('layout' => 'vertical')));
check('icon list: an unlisted layout falls back to vertical', array() === array_filter(array('grid', 'INLINE', 'inline" onclick="x', array('inline')), static fn($layout) => $list($plain) !== $one(array(), array('layout' => $layout))));
check('icon list: the divider adds its class modifier', $list($plain, 'class="uniblocks-icon-list uniblocks-icon-list--vertical uniblocks-icon-list--divider"') === $one(array(), array('divider' => true)) && $list($plain, 'class="uniblocks-icon-list uniblocks-icon-list--inline uniblocks-icon-list--divider"') === $one(array(), array('divider' => 'yes', 'layout' => 'inline')));
check('icon list: no divider, a false one and one that is not a boolean add no modifier', array() === array_filter(array(array(), array('divider' => false), array('divider' => 'no'), array('divider' => ''), array('divider' => array(true)), array('divider' => 'divider" onclick="x')), static fn($raw) => $list($plain) !== $one(array(), $raw)));

// Variants.
check('icon list: the list variant is the default and renders the same HTML as no variant', $html === $render(array('variant' => 'list')) && $html === $render(array('variant' => 'list', 'columns' => '3')) && false === strpos($html, '--cols-'));
check('icon list: the cards variant is a card grid with a circled icon and its title', $grid('cards', $item($ring . $heading('One'))) === $named(array('variant' => 'cards')));
check('icon list: the mini variant is a card too', $grid('mini', $item($ring . $heading('One'))) === $named(array('variant' => 'mini')));
check('icon list: the fancy variant keeps a plain icon and its title', $grid('fancy', $item($check . $heading('One'))) === $named(array('variant' => 'fancy')));
check('icon list: the compact variant has a circled icon too', $grid('compact', $item($ring . $heading('One'))) === $named(array('variant' => 'compact')));
check('icon list: every column count has its class on a card variant', array() === array_filter(array('1', '2', '3', '4'), static fn($columns) => $grid('cards', $item($ring . $heading('One')), $columns) !== $named(array('variant' => 'cards', 'columns' => $columns))));
check('icon list: an unlisted variant falls back to the list', $html === $render(array('variant' => 'grid')) && $html === $render(array('variant' => array('cards'))));
check('icon list: a card prints its title and its description body', $grid('cards', $item($ring . $heading('Named') . $body("<p>Body</p>\n"))) === $render(array('variant' => 'cards', 'items' => array(array('text' => 'One', 'title' => 'Named', 'description' => 'Body')))));
check('icon list: the card heading is the text when the title is empty', $grid('cards', $item($ring . $heading('One'))) === $render(array('variant' => 'cards', 'items' => array(array('text' => 'One', 'title' => '')))) && $grid('cards', $item($ring . $heading('One'))) === $render(array('variant' => 'cards', 'items' => array(array('text' => 'One', 'title' => "  \n ")))));
check('icon list: a card row without a title, text and description is dropped, a description alone is kept', $grid('cards', $item($ring . $body("<p>Body</p>\n"))) === $render(array('variant' => 'cards', 'items' => array(array('text' => '', 'title' => '', 'description' => ''), array('text' => '', 'title' => '', 'description' => 'Body')))));
check('icon list: a card link wraps the icon, the title and the description', $grid('cards', $item($anchor($ring . $heading('Named') . $body("<p>Body</p>\n"), 'href="' . $to . '"'))) === $render(array('variant' => 'cards', 'items' => array(array('text' => 'One', 'title' => 'Named', 'description' => 'Body', 'link' => $to)))));

// Style properties.
check('icon list: an icon colour becomes the --uniblocks-accent variable on the root', $list($plain, 'class="uniblocks-icon-list uniblocks-icon-list--vertical" style="--uniblocks-accent:#16a34a"') === $one(array(), array('iconColor' => '#16a34a')));
check('icon list: an icon size and a gap become their variables in pixels', $list($plain, 'class="uniblocks-icon-list uniblocks-icon-list--vertical" style="--uniblocks-icon-list-icon-size:24px"') === $one(array(), array('iconSize' => 24)) && $list($plain, 'class="uniblocks-icon-list uniblocks-icon-list--vertical" style="--uniblocks-icon-list-gap:12.5px"') === $one(array(), array('gap' => '12.5')));
check('icon list: an out-of-range size and gap are clamped, and a gap of 0 is kept', $list($plain, 'class="uniblocks-icon-list uniblocks-icon-list--vertical" style="--uniblocks-icon-list-icon-size:8px;--uniblocks-icon-list-gap:0px"') === $one(array(), array('iconSize' => 0, 'gap' => 0)) && $list($plain, 'class="uniblocks-icon-list uniblocks-icon-list--vertical" style="--uniblocks-icon-list-icon-size:100px;--uniblocks-icon-list-gap:100px"') === $one(array(), array('iconSize' => 999, 'gap' => 999)) && $list($plain, 'class="uniblocks-icon-list uniblocks-icon-list--vertical" style="--uniblocks-icon-list-gap:0px"') === $one(array(), array('gap' => -5)));
check('icon list: no value, an emptied one and an invalid one add no style attribute', array() === array_filter(array(array('iconColor' => ''), array('iconColor' => 'red'), array('iconColor' => '#fff;color:red'), array('iconColor' => array('#fff')), array('iconSize' => null), array('iconSize' => ''), array('iconSize' => 'big'), array('iconSize' => '24px;color:red'), array('gap' => array(4)), array('gap' => 'wide')), static fn($raw) => $list($plain) !== $one(array(), $raw)));
check('icon list: the three style properties share one style attribute, in definition order', $list($plain, 'class="uniblocks-icon-list uniblocks-icon-list--inline uniblocks-icon-list--divider" style="--uniblocks-accent:#ABC;--uniblocks-icon-list-icon-size:24px;--uniblocks-icon-list-gap:16px"') === $one(array(), array('gap' => 16, 'iconSize' => 24, 'iconColor' => '#ABC', 'divider' => true, 'layout' => 'inline')));
check('icon list: with native style the colour, the size and the gap are left to the builder', $list($plain, 'class="uniblocks-icon-list uniblocks-icon-list--inline"') === Renderer::render('icon-list', array('items' => array(array('text' => 'One')), 'layout' => 'inline', 'iconColor' => '#16a34a', 'iconSize' => 24, 'gap' => 16), '', true));
check('icon list: the classes and the style join the ones the root attributes already carry', $list($plain, 'class="uniblocks-icon-list wp-block-test uniblocks-icon-list--vertical uniblocks-icon-list--divider" style="color:red;--uniblocks-accent:#fff" id="x"') === $render(array('items' => array(array('text' => 'One')), 'divider' => true, 'iconColor' => '#fff'), 'class="uniblocks-icon-list wp-block-test" style="color:red;" id="x"'));
check('icon list: the template prints no variable itself and the stylesheet reads the three, without !important', false === strpos($files('render.php'), '--uniblocks-') && false !== strpos($files('style.css'), 'color: var(--uniblocks-accent, currentColor);') && false !== strpos($files('style.css'), 'width: var(--uniblocks-icon-list-icon-size, 1em);') && false !== strpos($files('style.css'), 'gap: var(--uniblocks-icon-list-gap, var(--uniblocks-space, 0.5rem));') && false === strpos($files('style.css'), '!important'));
check('icon list: the stylesheet clears the top margin of the list with one class and the others with two', 1 === preg_match('/\n\.uniblocks-icon-list \{\n[^}]*\tmargin-top: 0;\n\}/', $files('style.css')) && false !== strpos($files('style.css'), ".uniblocks-icon-list.uniblocks-icon-list--vertical,\n.uniblocks-icon-list.uniblocks-icon-list--inline {\n\tmargin-right: 0;\n\tmargin-bottom: 0;\n\tmargin-left: 0;\n\tpadding: 0;\n\tlist-style: none;\n}") && 1 === substr_count($files('style.css'), 'margin-bottom'));
check('icon list: the stylesheet removes bullets drawn as pseudo-elements, draws nothing with them itself and keeps one border fallback', false !== strpos($files('style.css'), ".uniblocks-icon-list .uniblocks-icon-list__item::before {\n\tcontent: none;\n}") && 1 === substr_count($files('style.css'), '::') && 2 === substr_count($files('style.css'), 'var(--uniblocks-border, rgba(128, 128, 128, 0.4))') && 2 === substr_count($files('style.css'), '--uniblocks-border'));
check('icon list: every selector of the stylesheet starts with the root class', 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-icon-list(?![a-z0-9]))\S/m', $files('style.css')));
check('icon list: the card variants are a grid with their column classes', false !== strpos($files('style.css'), ".uniblocks-icon-list--cols-3 {\n\tgrid-template-columns: repeat(3, minmax(0, 1fr));\n}") && 4 === substr_count($files('style.css'), 'grid-template-columns: repeat('));
check('icon list: the cards and mini variants use the 36 and 40 pixel circled icon and their text colours', false !== strpos($files('style.css'), ".uniblocks-icon-list--cards .uniblocks-icon-list__icon--circle {\n\twidth: 36px;\n\theight: 36px;\n\tfont-size: 36px;\n\tmargin-top: 0;\n\tpadding: 16px;\n\tborder-radius: 999px;\n\tbox-sizing: content-box;\n\tbackground: #5EA977;\n\tcolor: #fff;\n}") && false !== strpos($files('style.css'), "width: 40px;\n\theight: 40px;\n\tfont-size: 40px;") && false !== strpos($files('style.css'), "color: #1D1D1D;") && false !== strpos($files('style.css'), "color: #464646;"));
check('icon list: the fancy variant draws a dark icon and the compact one a dark badge', false !== strpos($files('style.css'), ".uniblocks-icon-list--fancy .uniblocks-icon-list__icon {\n\tdisplay: block;\n\tmargin: 0 0 16px;\n\tcolor: #242424;\n}") && false !== strpos($files('style.css'), "background: #242424;") && false !== strpos($files('style.css'), "margin-top: 13px;") && false !== strpos($files('style.css'), "gap: 20px;"));

// Nothing to show.
check('icon list: no rows render nothing', '' === $render(array('items' => array())));
check('icon list: rows without text render nothing, whatever else is set', '' === $render(array('items' => array(array('text' => '', 'icon' => 'heart', 'link' => $to), array('text' => " \n ")), 'layout' => 'inline', 'divider' => true, 'iconColor' => '#16a34a', 'iconSize' => 24, 'gap' => 16)));
check('icon list: rows that are not lists of fields render nothing', '' === $render(array('items' => array('x', 5, null))));

// Everything at once.
check('icon list: linked and plain rows, inline with a divider and the three style values', $list($item($anchor(Icons::svg('heart', 'uniblocks-icon-list__icon') . $text('Loved'), 'href="https://example.com/a" target="_blank" rel="noopener"')) . $item($text('Plain')), 'class="uniblocks-icon-list uniblocks-icon-list--inline uniblocks-icon-list--divider" style="--uniblocks-accent:#16a34a;--uniblocks-icon-list-icon-size:20px;--uniblocks-icon-list-gap:8px"') === $render(array('items' => array(array('text' => 'Loved', 'icon' => 'heart', 'link' => array('url' => 'https://example.com/a', 'newTab' => true)), array('text' => 'Plain', 'icon' => '')), 'layout' => 'inline', 'divider' => true, 'iconColor' => '#16a34a', 'iconSize' => 20, 'gap' => 8)));

// Hostile input.
$html = $render(array('items' => array(array('text' => '<script>alert(1)</script><b>Bold</b> & "quoted"', 'icon' => '"><script>alert(2)</script>', 'link' => 'javascript:alert(3)'), array('text' => '" onclick="alert(4)', 'icon' => '', 'link' => $to)), 'layout' => '"><script>', 'divider' => '"><script>', 'iconColor' => 'red;background:url(x)', 'iconSize' => '24px" onclick="x', 'gap' => '<script>'));
check('icon list hostile: no script tag, event handler attribute or script protocol reaches the output', false === stripos($html, '<script') && false === strpos($html, 'onclick="') && false === stripos($html, 'javascript:') && false === strpos($html, 'style='));
check('icon list hostile: markup in the text is dropped and the rest is escaped', $list($item($check . $text('Bold &amp; &quot;quoted&quot;')) . $item($anchor($text('&quot; onclick=&quot;alert(4)'), 'href="' . $to . '"'))) === $html);
check('icon list hostile: a text cannot add an element', $list($item($check . $text('&quot;&gt;'))) === $one(array('text' => '"><img src=x onerror=alert(1)>')));
check('icon list hostile: a link URL cannot break out of its attribute', 1 === preg_match('@^<ul class="uniblocks-icon-list uniblocks-icon-list--vertical" role="list">\n\t<li class="uniblocks-icon-list__item"><a class="uniblocks-icon-list__link" href="[^" <>]+"><svg [^<>]+>.+</svg><span class="uniblocks-icon-list__text">One</span></a></li>\n</ul>\n$@', $one(array('link' => $to . '"><script>alert(1)</script>'))) && 1 === preg_match('@<a class="uniblocks-icon-list__link" href="[^" <>]+"><svg @', $one(array('link' => $to . '" onclick="alert(1)'))));
check('icon list hostile: wrong types everywhere render the defaults', $render() === $render(array('items' => 'x', 'layout' => array('inline'), 'divider' => array(true), 'iconColor' => array('#fff'), 'iconSize' => array(24), 'gap' => new stdClass())) && $list($item($check . $text('List item'))) === $render(array('items' => array(array('text' => array('x'), 'icon' => new stdClass(), 'link' => true)))));

// Hostile card input.
$html = $render(array('variant' => 'cards', 'columns' => '"><script>', 'items' => array(array('text' => '<script>alert(0)</script>', 'title' => '<b>Bold</b>', 'description' => '<script>alert(1)</script><b>ok</b>', 'icon' => '"><script>alert(2)</script>'))));
check('icon list hostile cards: markup in the title is dropped, safe description markup is kept', false === stripos($html, '<script') && false !== strpos($html, $heading('Bold')) && false !== strpos($html, $body("<p><b>ok</b></p>\n")) && false !== strpos($html, '--cols-1'));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render();
check('icon list: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-icon-list'))) === $GLOBALS['uniblocks_calls']);
