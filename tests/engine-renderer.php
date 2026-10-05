<?php
/**
 * Renderer tests: the accordion's HTML for default, builder-shaped, emptied
 * and hostile input, and the style properties as an inline style or left to
 * the caller.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('accordion', $raw, $attrs);
$item   = static fn(array $item) => array('items' => array($item));
$none   = static fn(string $needle, array $raws) => array() === array_filter($raws, static fn($raw) => false !== stripos($render($raw), $needle));

// Defaults.
$html = $render();
check('renderer: root_class() is uniblocks-<name>', 'uniblocks-accordion' === Renderer::root_class('accordion'));
check('renderer defaults: the root carries only the root class', 0 === strpos($html, '<div class="uniblocks-accordion">' . "\n") && '</div>' === substr(rtrim($html), -6));
check('renderer defaults: two items with the default titles', 2 === substr_count($html, '<details class="uniblocks-accordion__item"') && false !== strpos($html, '>First item<') && false !== strpos($html, '>Second item<'));
check('renderer defaults: only the first item is open', 1 === substr_count($html, ' open>') && 1 === preg_match('@^<div class="uniblocks-accordion">\s*<details class="uniblocks-accordion__item" open>@', $html));
check('renderer defaults: titles are in <h3>', 2 === substr_count($html, '<h3 class="uniblocks-accordion__title">') && 2 === substr_count($html, '</h3>'));
check('renderer defaults: no data-uniblocks-multiple and no style attribute', false === strpos($html, 'data-uniblocks-multiple') && false === strpos($html, 'style='));
check('renderer defaults: content goes through wpautop', false !== strpos($html, '<div class="uniblocks-accordion__content"><p>Content of the first item.</p>'));
check('renderer: the same input renders the same HTML', $html === $render());

// Elementor-shaped, dirty input.
$html = $render(array(
	'items'         => array(array('title' => 'A', 'content' => '<p>x</p>', '_id' => 'abc1234'), 'junk', null, array('title' => 'B')),
	'allowMultiple' => 'yes',
	'titleTag'      => 'h4',
	'accentColor'   => '#ff0000',
	'extra'         => 1,
));
check('renderer dirty: exactly the two real rows render', 2 === substr_count($html, '<details') && false !== strpos($html, '<h4 class="uniblocks-accordion__title">A</h4>') && false !== strpos($html, '<h4 class="uniblocks-accordion__title">B</h4>'));
check('renderer dirty: the yes switch adds data-uniblocks-multiple', 0 === strpos($html, '<div class="uniblocks-accordion" style="--uniblocks-accent:#ff0000" data-uniblocks-multiple>'));
check('renderer dirty: _id, unknown keys and junk rows leave no trace', false === strpos($html, '_id') && false === strpos($html, 'abc1234') && false === strpos($html, 'extra') && false === strpos($html, 'junk'));
check('renderer dirty: only the first item is open', 1 === substr_count($html, ' open>'));
check('renderer dirty: a row without content renders an empty content box', false !== strpos($html, '<div class="uniblocks-accordion__content"></div>'));

// Options.
check('renderer: every listed title tag renders', array() === array_filter(array('h2', 'h3', 'h4', 'h5', 'h6', 'div'), static fn($tag) => false === strpos($render(array('titleTag' => $tag) + $item(array('title' => 'A'))), "<$tag class=\"uniblocks-accordion__title\">A</$tag>")));
check('renderer: allowMultiple off adds nothing to the root', $none('data-uniblocks-multiple', array(array('allowMultiple' => false), array('allowMultiple' => ''), array('allowMultiple' => '0'), array('allowMultiple' => 'no'))));
check('renderer: a three digit colour becomes the --uniblocks-accent variable', 0 === strpos($render(array('accentColor' => '#ABC')), '<div class="uniblocks-accordion" style="--uniblocks-accent:#ABC">'));
check('renderer: with three items only the first is open', 1 === substr_count($render(array('items' => array(array('title' => 'A'), array('title' => 'B'), array('title' => 'C')))), ' open>'));

// Emptied.
check('renderer emptied: an empty item list renders nothing', '' === $render(array('items' => array())));
check('renderer emptied: a list of junk rows renders nothing', '' === $render(array('items' => array('junk', null, 5))));
check('renderer emptied: an item value that is not a list renders the defaults', 2 === substr_count($render(array('items' => 'not-a-list')), '<details'));

// Hostile input.
$html = $render(array(
	'items'       => array(array('title' => '<script>alert(1)</script>', 'content' => '<script>x</script><b>ok</b>')),
	'titleTag'    => 'script',
	'accentColor' => 'red;background:url(x)',
));
check('renderer hostile: no script tag reaches the output', false === stripos($html, '<script') && false === stripos($html, '</script'));
check('renderer hostile: safe markup in the content is kept', false !== strpos($html, '<b>ok</b>'));
check('renderer hostile: an unlisted title tag falls back to <h3>', false !== strpos($html, '<h3 class="uniblocks-accordion__title"></h3>'));
check('renderer hostile: an invalid colour adds no style attribute', false === strpos($html, 'style=') && 0 === strpos($html, '<div class="uniblocks-accordion">' . "\n"));
$html = $render($item(array('title' => '"><img src=x onerror=alert(1)> & \'q\'', 'content' => '<img src="x.png" onerror="alert(1)"><a href="javascript:alert(1)">x</a>')));
check('renderer hostile: markup in a title is dropped and the rest is escaped', false !== strpos($html, '<h3 class="uniblocks-accordion__title">&quot;&gt; &amp; &#039;q&#039;</h3>'));
check('renderer hostile: event handlers and script protocols are removed from the content', false === stripos($html, 'onerror') && false === stripos($html, 'javascript:') && false !== strpos($html, '<img src="x.png">'));
check('renderer hostile: no title tag value can inject markup', $none('onclick', array(array('titleTag' => 'h2 onclick=alert(1)'), array('titleTag' => 'h2><i onclick=x'), array('titleTag' => array('h2 onclick=x')))) && false !== strpos($render(array('titleTag' => 'H2')), '<h3 class="uniblocks-accordion__title">'));
check('renderer hostile: no colour value can inject markup or CSS', $none('style=', array(array('accentColor' => '#fff;color:red'), array('accentColor' => '#fff" onmouseover="x'), array('accentColor' => 'url(javascript:x)'), array('accentColor' => array('#fff')))) && $none('onmouseover', array(array('accentColor' => '#fff" onmouseover="x'))));
check('renderer hostile: a hostile switch value is just a boolean', 0 === strpos($render(array('allowMultiple' => '"><script>')), '<div class="uniblocks-accordion">' . "\n"));

// Root attributes, unknown components and assets.
check('renderer: custom root attributes replace the default class', 0 === strpos($render(array(), 'class="wp-block uniblocks-accordion" id="x"'), '<div class="wp-block uniblocks-accordion" id="x">' . "\n"));
check('renderer: the style and the template attributes follow the custom root attributes', 0 === strpos($render(array('allowMultiple' => true, 'accentColor' => '#fff'), 'class="x"'), '<div class="x" style="--uniblocks-accent:#fff" data-uniblocks-multiple>'));
check('renderer: the accent colour joins a style the root attributes already carry', 0 === strpos($render(array('allowMultiple' => true, 'accentColor' => '#fff'), 'class="x" style="color:red;"'), '<div class="x" style="color:red;--uniblocks-accent:#fff" data-uniblocks-multiple>' . "\n"));
check('renderer: a root style stays untouched without an accent colour', 0 === strpos($render(array(), 'class="x" style="color:red;"'), '<div class="x" style="color:red;">' . "\n"));

// Style properties: an inline style by default, nothing when the caller delivers them.
$styled = array('allowMultiple' => true, 'accentColor' => '#16a34a');
$first  = static fn(string $html) => substr($html, 0, (int) strpos($html, "\n"));
check('renderer style: the variables come from the renderer, the template prints none', false === strpos((string) file_get_contents(UNIBLOCKS_PATH . 'components/accordion/render.php'), '--uniblocks-') && '<div class="uniblocks-accordion" style="--uniblocks-accent:#16a34a" data-uniblocks-multiple>' === $first($render($styled)));
check('renderer style: the fourth argument defaults to an inline style', $render($styled) === Renderer::render('accordion', $styled, '', false) && $render($styled, 'class="x"') === Renderer::render('accordion', $styled, 'class="x"', false));
check('renderer style: with native style the root gets no style attribute', '<div class="uniblocks-accordion" data-uniblocks-multiple>' === $first(Renderer::render('accordion', $styled, '', true)) && '<div class="x" id="y" data-uniblocks-multiple>' === $first(Renderer::render('accordion', $styled, 'class="x" id="y"', true)));
check('renderer style: with native style a style of the root attributes stays as it is', '<div class="x" style="color:red;" data-uniblocks-multiple>' === $first(Renderer::render('accordion', $styled, 'class="x" style="color:red;"', true)));
check('renderer style: native style changes nothing but the root style', str_replace(' style="--uniblocks-accent:#16a34a"', '', $render($styled)) === Renderer::render('accordion', $styled, '', true));
check('renderer style: a root attribute string that already has a style gets one merged attribute', '<div class="x" style="color:red;--uniblocks-accent:#16a34a" id="y" data-uniblocks-multiple>' === $first($render($styled, 'class="x" style="color:red" id="y"')) && 1 === substr_count($first($render($styled, 'class="x" style="color:red" id="y"')), 'style='));
check('renderer style: several style properties share one style attribute, in definition order', '<div class="uniblocks-info-box uniblocks-info-box--center" style="--uniblocks-accent:#16a34a;--uniblocks-info-box-icon-size:64px">' === $first(Renderer::render('info-box', array('iconSize' => 64, 'accentColor' => '#16a34a'))) && '<div class="uniblocks-info-box uniblocks-info-box--center">' === $first(Renderer::render('info-box', array('iconSize' => 64, 'accentColor' => '#16a34a'), '', true)));
check('renderer style: hostile style values add no style attribute', $none('style=', array(array('accentColor' => 'red;x:y'), array('accentColor' => 'var(--x)'), array('accentColor' => 'rgba(0,0,0,.5)'))) && false === strpos(Renderer::render('info-box', array('iconSize' => '64px;color:red', 'accentColor' => '#fff" onmouseover="x')), 'style='));
$GLOBALS['uniblocks_calls'] = array();
check('renderer: an unknown component renders nothing', '' === Renderer::render('nope') && '' === Renderer::render('nope', array('items' => array()), 'class="x"'));
check('renderer: an unknown component enqueues nothing', array() === $GLOBALS['uniblocks_calls']);
$render();
check('renderer: rendering enqueues the component style and script once', array('wp_enqueue_style' => array(array('uniblocks-accordion')), 'wp_enqueue_script' => array(array('uniblocks-accordion'))) === $GLOBALS['uniblocks_calls']);
