<?php
/**
 * Schema tests: defaults, casting and sanitizing per property type, and the
 * input shapes each builder stores.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Html;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$props = array(
	'heading' => array('type' => 'text', 'default' => 'Hello'),
	'plain'   => array('type' => 'text'),
	'body'    => array('type' => 'richtext', 'default' => '<p>Body</p>'),
	'wide'    => array('type' => 'boolean', 'default' => true),
	'narrow'  => array('type' => 'boolean'),
	'size'    => array('type' => 'select', 'options' => array('s' => 'Small', 'm' => 'Medium', 'l' => 'Large'), 'default' => 'm'),
	'columns' => array('type' => 'select', 'options' => array(1 => 'One', 2 => 'Two')),
	'accent'  => array('type' => 'color', 'default' => '#336699'),
	'rows'    => array(
		'type'    => 'repeater',
		'fields'  => array('name' => array('type' => 'text', 'default' => 'Row'), 'on' => array('type' => 'boolean'), 'tone' => array('type' => 'color')),
		'default' => array(array('name' => 'One'), array('name' => 'Two', 'on' => true)),
	),
	'bare'    => array('type' => 'repeater', 'fields' => array('name' => array('type' => 'text'))),
	'width'   => array('type' => 'number', 'min' => 0, 'max' => 100, 'step' => 5, 'unit' => 'px', 'default' => 50),
	'ratio'   => array('type' => 'number'),
	'target'  => array('type' => 'link'),
	'docs'    => array('type' => 'link', 'default' => array('url' => 'https://example.test/docs', 'newTab' => true)),
	'photo'   => array('type' => 'image'),
	'cards'   => array('type' => 'repeater', 'fields' => array('size' => array('type' => 'number', 'min' => 1, 'default' => 3), 'to' => array('type' => 'link'), 'pic' => array('type' => 'image'))),
	'mark'    => array('type' => 'icon', 'default' => 'star'),
	'glyph'   => array('type' => 'icon'),
	'badges'  => array('type' => 'repeater', 'fields' => array('mark' => array('type' => 'icon', 'default' => 'check'), 'glyph' => array('type' => 'icon'))),
	'clip'    => array('type' => 'media', 'mime' => 'video'),
	'tracks'  => array('type' => 'repeater', 'fields' => array('song' => array('type' => 'media', 'mime' => 'audio'))),
);
$no_link  = array('url' => '', 'newTab' => false, 'nofollow' => false);
$no_image = array('id' => 0, 'url' => '', 'alt' => '');
$no_media = array('id' => 0, 'url' => '');
$number   = static fn(array $prop, $value = null) => Schema::normalize(array('n' => array('type' => 'number') + $prop), array('n' => $value))['n'];
$defaults = array(
	'heading' => 'Hello',
	'plain'   => '',
	'body'    => '<p>Body</p>',
	'wide'    => true,
	'narrow'  => false,
	'size'    => 'm',
	'columns' => '1',
	'accent'  => '#336699',
	'rows'    => array(array('name' => 'One', 'on' => false, 'tone' => ''), array('name' => 'Two', 'on' => true, 'tone' => '')),
	'bare'    => array(),
	'width'   => 50,
	'ratio'   => 0,
	'target'  => $no_link,
	'docs'    => array('url' => 'https://example.test/docs', 'newTab' => true, 'nofollow' => false),
	'photo'   => $no_image,
	'cards'   => array(),
	'mark'    => 'star',
	'glyph'   => '',
	'badges'  => array(),
	'clip'    => $no_media,
	'tracks'  => array(),
);
$one = static fn(string $key, $value) => Schema::normalize(array($key => $props[$key]), array($key => $value))[$key];
$all = static fn(string $key, array $values, $expected) => array() === array_filter($values, static fn($value) => $expected !== $one($key, $value));

// Defaults and keys.
check('schema: no input gives every default', $defaults === Schema::normalize($props, array()));
check('schema: null counts as absent', $defaults === Schema::normalize($props, array_fill_keys(array_keys($props), null)));
check('schema: unknown keys are dropped, schema order is kept', array_keys($props) === array_keys(Schema::normalize($props, array('_id' => 'abc1234', 'bare' => array(), 'extra' => 1, '__globals__' => array('accent' => 'x'), 'heading' => 'Hi'))));
check('schema: an empty property map gives an empty result', array() === Schema::normalize(array(), array('extra' => 1)));
check('schema: accordion defaults', array('items' => array(array('title' => 'First item', 'content' => 'Content of the first item.'), array('title' => 'Second item', 'content' => 'Content of the second item.')), 'allowMultiple' => false, 'titleTag' => 'h3', 'accentColor' => '', 'textColor' => '') === without_entrance(Schema::normalize(Registry::get('accordion')['properties'], array())));

// Text.
check('schema text: tags are stripped, whitespace is collapsed and trimmed', 'Hello big world' === $one('heading', "  <b>Hello</b>\n\tbig   world "));
check('schema text: a script is removed with its content', 'ok' === $one('heading', '<script>alert(1)</script>ok'));
check('schema text: an emptied value stays empty instead of the default', '' === $one('heading', ''));
check('schema text: numbers become strings', '5' === $one('heading', 5) && '1.5' === $one('heading', 1.5));
check('schema text: a non-scalar value falls back to the default', $all('heading', array(array('x'), new stdClass()), 'Hello'));
check('schema text: a non-scalar value without a default is empty', '' === $one('plain', array('x')));
check('schema text: a default is sanitized like a value', 'x' === Schema::normalize(array('t' => array('type' => 'text', 'default' => '<b>x</b>')), array())['t']);

// Richtext.
check('schema richtext: post markup is kept', '<p>Hi <b>there</b> <a href="https://example.test/">link</a></p>' === $one('body', '<p>Hi <b>there</b> <a href="https://example.test/">link</a></p>'));
check('schema richtext: a script tag is removed', false === stripos($one('body', '<script>x</script><b>ok</b>'), '<script') && false !== strpos($one('body', '<script>x</script><b>ok</b>'), '<b>ok</b>'));
check('schema richtext: a script or style element goes with its code, open or closed, in any case', '<b>ok</b>' === $one('body', '<SCRIPT type="x">alert(1)</ script ><b>ok</b>') && '<b>ok</b><p>after</p>' === $one('body', '<style>p{}</style><b>ok</b><p>after</p>') && '' === $one('body', '<script>unclosed') && '<p>a</p><p>b</p>' === $one('body', '<p>a</p><script>x</script><p>b</p>'));
check('schema richtext: event handlers and script protocols are removed', false === stripos($one('body', '<img src="x.png" onerror="alert(1)"><a href="javascript:alert(1)">x</a>'), 'onerror') && false === stripos($one('body', '<a href="javascript:alert(1)">x</a>'), 'javascript:'));
check('schema richtext: a stray closing tag is dropped and an open tag is closed, so the markup cannot close the component wrapper', '<p>Hi</p>' === $one('body', '<p>Hi</p></div>') && '<div><b>x</b></div>' === $one('body', '<div><b>x</div>') && '<p>Open</p>' === $one('body', '<p>Open'));
check('schema richtext: balanced markup is left unchanged', ($html = '<div class="a"><p>One<br />two <img src="https://example.test/a.png" alt=""></p><ul><li><em>x</em></li></ul></div>') === $one('body', $html));
check('schema richtext: an emptied value stays empty instead of the default', '' === $one('body', ''));
check('schema richtext: a non-scalar value falls back to the default', '<p>Body</p>' === $one('body', array('<p>x</p>')));

// Boolean.
check('schema boolean: truthy values', $all('narrow', array(true, 1, '1', 'yes', 'on', 'true'), true));
check('schema boolean: falsy values', $all('wide', array(false, 0, '0', '', 'no', 'off', 'false', 'junk'), false));
check('schema boolean: a non-scalar value is false', $all('wide', array(array(), array('yes'), new stdClass()), false));
check('schema boolean: an absent value uses the default', true === $one('wide', null) && false === $one('narrow', null));

// Colour.
check('schema color: three and six digit hex are kept as written', $all('accent', array('#abc'), '#abc') && '#ABCDEF' === $one('accent', '#ABCDEF') && '#ff0000' === $one('accent', '#ff0000'));
check('schema color: anything else is emptied', $all('accent', array('red', 'ff0000', '#ff', '#ffff', '#fffffff', '#ggg', 'rgb(0,0,0)', 'red;background:url(x)', '#fff;color:red', '#fff" onmouseover="x', ' #fff', 5, true), ''));
check('schema color: a non-scalar value is emptied', $all('accent', array(array('#fff'), new stdClass()), ''));
check('schema color: an emptied value stays empty instead of the default', '' === $one('accent', ''));
check('schema color: an invalid default is emptied too', '' === Schema::normalize(array('c' => array('type' => 'color', 'default' => 'red')), array())['c']);

// Select.
check('schema select: a listed option is kept', 'l' === $one('size', 'l'));
check('schema select: an unlisted option falls back to the default', $all('size', array('xl', 'L', 'script', '', 0, true, 1.5, array('l'), new stdClass()), 'm'));
check('schema select: without a usable default the first option wins', '1' === $one('columns', 'nope') && '1' === $one('columns', null) && 's' === Schema::normalize(array('size' => array('default' => 'nope') + $props['size']), array())['size']);
check('schema select: numeric options match as string or integer and come back as a string', '2' === $one('columns', '2') && '2' === $one('columns', 2));

// Repeater.
check('schema repeater: an absent value uses the default rows', $defaults['rows'] === $one('rows', null));
check('schema repeater: an emptied list stays empty instead of the default', array() === $one('rows', array()));
check('schema repeater: a value that is not a list uses the default rows', $all('rows', array('not-a-list', 5, true, new stdClass()), $defaults['rows']));
check('schema repeater: no default means no rows', array() === $one('bare', null) && array() === $one('bare', 'not-a-list'));
check('schema repeater: rows that are not arrays or objects are dropped', array(array('name' => 'A', 'on' => false, 'tone' => ''), array('name' => 'B', 'on' => false, 'tone' => '')) === $one('rows', array(array('name' => 'A'), 'junk', null, 7, false, array('name' => 'B'))));
check('schema repeater: rows are re-indexed and object rows are read', array(array('name' => 'A', 'on' => true, 'tone' => '#fff')) === $one('rows', array(5 => (object) array('name' => 'A', 'on' => 'yes', 'tone' => '#fff'))));
check('schema repeater: each field is normalized by its own type', array(array('name' => 'Row', 'on' => false, 'tone' => '')) === $one('rows', array(array('name' => array('x'), 'on' => array(), 'tone' => 'red'))));
check('schema repeater: unknown row keys are dropped', array(array('name' => 'A', 'on' => false, 'tone' => '')) === $one('rows', array(array('name' => 'A', '_id' => 'abc1234', 'extra' => 1))));
check('schema repeater: a row without known fields gets the field defaults', array(array('name' => 'Row', 'on' => false, 'tone' => '')) === $one('rows', array(array())));

// Number.
check('schema number: integers and floats keep their type', 7 === $one('ratio', 7) && 1.5 === $one('ratio', 1.5) && -3 === $one('ratio', -3) && 0 === $one('ratio', 0));
check('schema number: a numeric string becomes a number', 7 === $one('ratio', '7') && 1.5 === $one('ratio', '1.5') && -2 === $one('ratio', '-2') && 8 === $one('ratio', ' 8') && 100.0 === $one('ratio', '1e2'));
check('schema number: anything else becomes the default', $all('width', array('abc', '', '12px', 'px12', '0x1A', '1,5', true, false, array(5), array(), new stdClass()), 50));
check('schema number: without a default anything else becomes 0', $all('ratio', array('abc', '', '12px', true, array(5), new stdClass(), null), 0));
check('schema number: a value that is not finite becomes the default', $all('width', array('1e999', '-1e999', INF, -INF, NAN), 50) && 0 === $one('ratio', '1e999'));
check('schema number: out-of-range values are clamped to min and max', $all('width', array(150, '250', 100.5, 1e9), 100) && $all('width', array(-5, '-0.5', -1e9), 0));
check('schema number: the bounds and the values between them are kept', 0 === $one('width', 0) && 100 === $one('width', 100) && 42 === $one('width', '42') && 99.5 === $one('width', 99.5));
check('schema number: only min or only max clamps one side', 10 === $number(array('min' => 10), 5) && 5000 === $number(array('min' => 10), 5000) && -1 === $number(array('max' => -1), 5) && -5000 === $number(array('max' => -1), -5000));
check('schema number: the default and the 0 fallback are clamped too', 100 === $number(array('max' => 100, 'default' => 500)) && 10 === $number(array('min' => 10)) && -1 === $number(array('max' => -1), 'abc'));
check('schema number: float bounds clamp to a float', 0.5 === $number(array('min' => 0.5, 'max' => 1.5), 0.1) && 1.5 === $number(array('min' => 0.5, 'max' => 1.5), 2));
check('schema number: a default that is not a number counts as 0', 0 === $number(array('default' => 'abc')) && 0 === $number(array('default' => array(5)), 'x'));
check('schema number: step and unit do not change the value', 42 === $one('width', 42) && 7 === $number(array('step' => 5, 'unit' => 'em'), 7));

// Style number (a number with a cssVar): without a value it stays unset instead of becoming 0.
$size = array('cssVar' => '--uniblocks-size', 'unit' => 'px', 'min' => 16, 'max' => 200);
check('schema style number: absent, null and an emptied value are unset', null === Schema::normalize(array('n' => array('type' => 'number') + $size), array())['n'] && null === $number($size) && null === $number($size, ''));
check('schema style number: a value that is not a finite number is unset too', array() === array_filter(array('abc', '12px', '64px;color:red', true, false, array(64), new stdClass(), '1e999', INF, NAN), static fn($value) => null !== $number($size, $value)));
check('schema style number: a number is kept and clamped like any number', 64 === $number($size, 64) && 64.5 === $number($size, '64.5') && 16 === $number($size, 0) && 16 === $number($size, '0') && 200 === $number($size, 999));
check('schema style number: zero is a value when the range allows it', 0 === $number(array('cssVar' => '--uniblocks-size'), 0) && 0 === $number(array('cssVar' => '--uniblocks-size', 'min' => 0), '0') && 0.0 === $number(array('cssVar' => '--uniblocks-size'), 0.0));
check('schema style number: a default stands in for a missing or unusable value', 48 === $number($size + array('default' => 48)) && 48 === $number($size + array('default' => 48), '') && 48 === $number($size + array('default' => 48), 'abc') && 200 === $number($size + array('default' => 500)));
check('schema style number: a default that is not a number leaves it unset', null === $number($size + array('default' => 'abc')) && null === $number($size + array('default' => array(48)), 'x'));
check('schema number: a plain number without a value is still 0', 0 === $number(array()) && 0 === $number(array(), '') && 0 === $number(array('unit' => 'px'), 'abc') && 16 === $number(array('min' => 16, 'max' => 200)));

// Style declarations.
$styles = array(
	'title' => array('type' => 'text', 'default' => 'x'),
	'tone'  => array('type' => 'color', 'cssVar' => '--uniblocks-tone'),
	'size'  => array('type' => 'number', 'unit' => 'px', 'min' => 16, 'max' => 200, 'cssVar' => '--uniblocks-size'),
	'plain' => array('type' => 'color', 'default' => '#000000'),
	'ratio' => array('type' => 'number', 'cssVar' => '--uniblocks-ratio'),
	'gap'   => array('type' => 'number', 'unit' => 'rem', 'default' => 1.5, 'cssVar' => '--uniblocks-gap'),
	'ink'   => array('type' => 'color', 'default' => '#336699', 'cssVar' => '--uniblocks-ink'),
);
$style  = static fn(array $raw, ?array $properties = null) => Schema::style($properties ?? $styles, Schema::normalize($properties ?? $styles, $raw));
$bare   = array_diff_key($styles, array('gap' => 1, 'ink' => 1));
check('schema style: a colour is its variable and the hex value', '--uniblocks-tone:#16a34a' === $style(array('tone' => '#16a34a'), $bare) && '--uniblocks-tone:#ABC' === $style(array('tone' => '#ABC'), $bare));
check('schema style: a number is its variable, the value and the unit of the property', '--uniblocks-size:48px' === $style(array('size' => 48), $bare) && '--uniblocks-size:48.5px' === $style(array('size' => '48.5'), $bare) && '--uniblocks-size:200px' === $style(array('size' => 999), $bare));
check('schema style: a number without a unit is the bare value, and zero is printed', '--uniblocks-ratio:2' === $style(array('ratio' => 2), $bare) && '--uniblocks-ratio:0' === $style(array('ratio' => 0), $bare) && '--uniblocks-ratio:-0.5' === $style(array('ratio' => -0.5), $bare));
check('schema style: declarations follow the definition order, joined by ";" without a trailing one', '--uniblocks-tone:#fff;--uniblocks-size:16px;--uniblocks-ratio:1;--uniblocks-gap:2rem;--uniblocks-ink:#000' === $style(array('ink' => '#000', 'gap' => 2, 'ratio' => 1, 'size' => 16, 'tone' => '#fff')));
check('schema style: defaults are values too, an emptied number falls back to its default and an emptied colour stays empty', '--uniblocks-gap:1.5rem;--uniblocks-ink:#336699' === $style(array()) && '--uniblocks-gap:1.5rem' === $style(array('gap' => '', 'ink' => '')));
check('schema style: nothing set gives an empty string', '' === $style(array(), $bare) && '' === $style(array('tone' => '', 'size' => '', 'ratio' => null), $bare) && '' === Schema::style(array(), array()) && '' === Schema::style(array('title' => $styles['title']), array('title' => 'x')));
check('schema style: properties without a cssVar are never printed', false === strpos($style(array('title' => 'Hello', 'plain' => '#ff0000')), 'Hello') && false === strpos($style(array('title' => 'Hello', 'plain' => '#ff0000')), '#ff0000'));
$hostile = array('red', 'red;background:url(x)', '#fff;color:red', '#fff" onmouseover="x', 'url(javascript:x)', 'rgba(0,0,0,.5)', 'var(--x)', '</style><script>alert(1)</script>', array('#fff'), new stdClass(), true);
check('schema style: hostile colour values never reach the output', array() === array_filter($hostile, static fn($value) => '' !== $style(array('tone' => $value), $bare)));
check('schema style: hostile number values never reach the output', array() === array_filter(array('48px;color:red', '48;}', '48" onmouseover="x', 'expression(1)', '</style>', array(48), new stdClass(), true), static fn($value) => '' !== $style(array('size' => $value, 'ratio' => $value), $bare)));
check('schema style: values that were not normalized are normalized, not printed as given', '' === Schema::style($bare, array('tone' => 'red;x:y', 'size' => '48px;x:y', 'ratio' => '</style>')) && '--uniblocks-size:200px' === Schema::style($bare, array('size' => 999)));
check('schema style: the output holds nothing but variable names, hex colours, numbers and units', 1 === preg_match('/^(--uniblocks-[a-z-]+:(#[0-9a-fA-F]{3,6}|-?[0-9.]+(px|rem)?)(;|$))+$/', $style(array('ink' => '#000', 'gap' => 2, 'ratio' => 1, 'size' => 16, 'tone' => '#fff'))));
check('schema style: the real components', '--uniblocks-accent:#16a34a;--uniblocks-info-box-icon-size:64px' === Schema::style($box = Registry::get('info-box')['properties'], Schema::normalize($box, array('accentColor' => '#16a34a', 'iconSize' => 64))) && '--uniblocks-image-max-width:400px' === Schema::style($picture = Registry::get('image')['properties'], Schema::normalize($picture, array('maxWidth' => 400))) && '' === Schema::style($picture, Schema::normalize($picture, array())));

// Link.
$to = 'https://example.test/page?a=1&b=2';
check('schema link: an absent value is an empty link, in a fixed key order', $no_link === $one('target', null) && array('url', 'newTab', 'nofollow') === array_keys($one('target', null)));
check('schema link: a full link is kept', array('url' => $to, 'newTab' => true, 'nofollow' => true) === $one('target', array('url' => $to, 'newTab' => true, 'nofollow' => true)));
check('schema link: a plain string is the URL', array('url' => $to) + $no_link === $one('target', $to));
check('schema link: an object is read like an array, in any key order', array('url' => $to, 'newTab' => true, 'nofollow' => false) === $one('target', (object) array('newTab' => 1, 'url' => $to)));
check('schema link: truthy flags', $all('target', array(array('url' => $to, 'newTab' => 'yes', 'nofollow' => 'on'), array('url' => $to, 'newTab' => '1', 'nofollow' => 1), array('url' => $to, 'newTab' => 'true', 'nofollow' => true)), array('url' => $to, 'newTab' => true, 'nofollow' => true)));
check('schema link: falsy, junk and non-scalar flags', $all('target', array(array('url' => $to, 'newTab' => '', 'nofollow' => 'no'), array('url' => $to, 'newTab' => 'junk', 'nofollow' => array('yes')), array('url' => $to, 'newTab' => null, 'nofollow' => new stdClass()), array('url' => $to, 'newTab' => '_blank', 'nofollow' => 0)), array('url' => $to) + $no_link));
check('schema link: a script URL is emptied', $all('target', array('javascript:alert(1)', 'JaVaScRiPt:alert(1)', ' javascript:alert(1)', 'vbscript:x', 'data:text/html,<script>alert(1)</script>', array('url' => 'javascript:alert(1)')), $no_link));
check('schema link: a script URL keeps the flags but not the URL', array('url' => '', 'newTab' => true, 'nofollow' => false) === $one('target', array('url' => 'javascript:alert(1)', 'newTab' => true)));
check('schema link: markup and quotes do not survive in the URL', false === strpbrk($one('target', 'https://example.test/"><script>alert(1)</script>')['url'], '"<> ') && 0 === strpos($one('target', 'https://example.test/"><script>alert(1)</script>')['url'], 'https://example.test/'));
check('schema link: relative, anchor, mail and phone URLs are kept', array() === array_filter(array('/contact', '#top', '?page=2', 'mailto:a@example.test', 'tel:+15550100'), static fn($url) => $url !== $one('target', $url)['url']));
check('schema link: a URL that is not a string is emptied', $all('target', array(5, 1.5, true, false, array(), array('url' => array($to)), array('url' => 5), array('url' => null), new stdClass()), $no_link));
check('schema link: unknown keys are dropped', array('url' => $to, 'newTab' => false, 'nofollow' => true) === $one('target', array('url' => $to, 'is_external' => 'on', 'nofollow' => 'on', 'custom_attributes' => 'onclick|alert(1)', 'extra' => 1)));
check('schema link: the default is used only when the value is absent', $defaults['docs'] === $one('docs', null) && array('url' => $to) + $no_link === $one('docs', array('url' => $to)) && $no_link === $one('docs', array()) && $no_link === $one('docs', ''));
check('schema link: a default is sanitized like a value', $no_link === Schema::normalize(array('l' => array('type' => 'link', 'default' => array('url' => 'javascript:alert(1)', 'newTab' => 'junk'))), array())['l']);

// Image.
$src = 'https://example.test/a.jpg';
$cat = array('id' => 12, 'url' => $src, 'alt' => 'A cat');
check('schema image: an absent value is an empty image, in a fixed key order', $no_image === $one('photo', null) && array('id', 'url', 'alt') === array_keys($one('photo', null)));
check('schema image: a full image is kept', $cat === $one('photo', $cat));
check('schema image: an object is read like an array, in any key order', $cat === $one('photo', (object) array('alt' => 'A cat', 'url' => $src, 'id' => '12')));
check('schema image: a plain string is the URL', array('id' => 0, 'url' => $src, 'alt' => '') === $one('photo', $src));
check('schema image: the id becomes a non-negative integer', 12 === $one('photo', array('id' => '12'))['id'] && 5 === $one('photo', array('id' => -5))['id'] && 3 === $one('photo', array('id' => 3.9))['id']);
check('schema image: an id that is not a number is 0', array() === array_filter(array('abc', '12abc', '', true, null, array(12), new stdClass()), static fn($id) => array('id' => 0, 'url' => $src, 'alt' => '') !== $one('photo', array('id' => $id, 'url' => $src))));
check('schema image: a script URL is emptied', $all('photo', array('javascript:alert(1)', array('id' => 0, 'url' => 'JAVASCRIPT:alert(1)'), array('url' => 'data:image/svg+xml,<svg onload=alert(1)>')), $no_image));
check('schema image: a URL that is not a string is emptied', $all('photo', array(5, true, array(), array('url' => array($src)), array('url' => 5), new stdClass()), $no_image));
check('schema image: the alt text is plain text', 'A cat' === $one('photo', array('alt' => " <b>A</b>\n cat "))['alt'] && 'ok' === $one('photo', array('alt' => '<script>alert(1)</script>ok'))['alt'] && '5' === $one('photo', array('alt' => 5))['alt']);
check('schema image: an alt text that is not a scalar is emptied', $all('photo', array(array('alt' => array('x')), array('alt' => new stdClass()), array('alt' => null)), $no_image));
check('schema image: unknown keys are dropped', array('id' => 12, 'url' => $src, 'alt' => 'A') === $one('photo', array('url' => $src, 'id' => 12, 'size' => 'full', 'alt' => 'A', 'source' => 'library', 'extra' => 1)));
check('schema image: the default is used only when the value is absent', $cat === Schema::normalize(array('i' => array('type' => 'image', 'default' => $cat)), array())['i'] && $no_image === Schema::normalize(array('i' => array('type' => 'image', 'default' => $cat)), array('i' => array()))['i']);

// Media.
$mp4  = 'https://example.test/a.mp4';
$clip = array('id' => 12, 'url' => $mp4);
check('schema media: an absent value is an empty file, in a fixed key order', $no_media === $one('clip', null) && array('id', 'url') === array_keys($one('clip', null)));
check('schema media: a full file is kept, and an object is read like an array, in any key order', $clip === $one('clip', $clip) && $clip === $one('clip', (object) array('url' => $mp4, 'id' => '12')));
check('schema media: a plain string is the URL', array('id' => 0, 'url' => $mp4) === $one('clip', $mp4));
check('schema media: the id is a whole positive number, given as an integer, a string of digits or a whole float', array() === array_filter(array(12, '12', ' 12 ', 12.0), static fn($id) => $clip !== $one('clip', array('id' => $id, 'url' => $mp4))));
check('schema media: any other id is 0', array() === array_filter(array('abc', '12abc', '', 0, '0', -5, '-5', 3.9, '3.9', '1e3', '0x1A', '99999999999999999999', true, false, null, array(12), new stdClass()), static fn($id) => array('id' => 0, 'url' => $mp4) !== $one('clip', array('id' => $id, 'url' => $mp4))));
check('schema media: a URL written with http:// or https:// is kept, in any case', array() === array_filter(array($mp4, 'http://example.test/a.mp4', 'HTTPS://example.test/a.mp4', $mp4 . '?a=1&b=2#t=5'), static fn($url) => array('id' => 0, 'url' => $url) !== $one('clip', $url)) && $mp4 === $one('clip', "  $mp4")['url']);
check('schema media: any other URL is emptied: another protocol, a script, a relative or protocol-less address', $all('clip', array('ftp://example.test/a.mp4', 'javascript:alert(1)', 'JAVASCRIPT:alert(1)//https://', 'data:video/mp4;base64,AAAA', 'mailto:a@example.test', '/uploads/a.mp4', '//example.test/a.mp4', 'example.test/a.mp4', 'a.mp4', '#t=5', 'https:/example.test/a.mp4', 'xhttps://example.test/a.mp4', ''), $no_media));
check('schema media: a URL that is not a string is emptied', $all('clip', array(5, 1.5, true, false, array(), array('url' => array($mp4)), array('url' => 5), array('url' => null), new stdClass()), $no_media));
check('schema media: markup and quotes do not survive in the URL', false === strpbrk($one('clip', $mp4 . '"><script>alert(1)</script>')['url'], '"<> ') && 0 === strpos($one('clip', $mp4 . '" onerror="x')['url'], $mp4));
check('schema media: unknown keys are dropped, an id without a URL is kept', $clip === $one('clip', array('url' => $mp4, 'id' => 12, 'size' => '', 'alt' => 'A', 'source' => 'library', 'mime' => 'image/png')) && array('id' => 12, 'url' => '') === $one('clip', array('id' => '12')));
check('schema media: the default is used only when the value is absent, and is sanitized like a value', $clip === Schema::normalize(array('m' => array('type' => 'media', 'mime' => 'video', 'default' => $clip)), array())['m'] && $no_media === Schema::normalize(array('m' => array('type' => 'media', 'mime' => 'video', 'default' => $clip)), array('m' => array()))['m'] && $no_media === Schema::normalize(array('m' => array('type' => 'media', 'mime' => 'audio', 'default' => array('id' => 'x', 'url' => 'javascript:alert(1)'))), array())['m']);
check('schema media: the kind of file (mime) limits the editors only, the value is normalized the same', $one('clip', $clip) === Schema::normalize(array('m' => array('type' => 'media', 'mime' => 'audio')), array('m' => $clip))['m']);
check('schema media: a media field is normalized in each repeater row', array(array('song' => $clip), array('song' => $no_media), array('song' => array('id' => 0, 'url' => $mp4))) === $one('tracks', array(array('song' => array('id' => '12', 'url' => $mp4, 'extra' => 1)), array('song' => 'javascript:alert(1)'), array('song' => $mp4))));

// The new types inside a repeater.
check('schema repeater: number, link and image fields are normalized in each row', array(
	array('size' => 7, 'to' => array('url' => $to, 'newTab' => true, 'nofollow' => false), 'pic' => array('id' => 4, 'url' => $src, 'alt' => '')),
	array('size' => 3, 'to' => $no_link, 'pic' => $no_image),
	array('size' => 1, 'to' => $no_link, 'pic' => $no_image),
) === $one('cards', array(array('size' => '7', 'to' => array('url' => $to, 'newTab' => 'yes'), 'pic' => (object) array('id' => '4', 'url' => $src)), array(), array('size' => -9, 'to' => 'javascript:alert(1)', 'pic' => array('url' => 'javascript:alert(1)')))));

// Icon.
$icon = static fn($default, $value = null) => Schema::normalize(array('i' => array('type' => 'icon', 'default' => $default)), array('i' => $value))['i'];
check('schema icon: a name of the library is kept, stroke or brand', 'heart' === $one('mark', 'heart') && 'brand-facebook' === $one('mark', 'brand-facebook') && 'arrow-right' === $one('glyph', 'arrow-right'));
check('schema icon: an absent value uses the default', 'star' === $one('mark', null) && '' === $one('glyph', null));
check('schema icon: an unknown name falls back to the default', $all('mark', array('no-such-icon', 'Heart', 'HEART', ' heart', 'heart ', 'heart.svg', '0', 'stroke', 'fill'), 'star'));
check('schema icon: an unknown name without a default is empty', $all('glyph', array('no-such-icon', 'Heart', ' heart', '0'), ''));
check('schema icon: an emptied value stays empty instead of the default', '' === $one('mark', '') && '' === $one('glyph', ''));
check('schema icon: a default that is not in the library is empty', '' === $icon('no-such-icon') && '' === $icon('no-such-icon', 'nope') && '' === $icon(array('star')) && '' === $icon(5, 5) && 'heart' === $icon('no-such-icon', 'heart'));
check('schema icon: a value that is not a string falls back to the default', $all('mark', array(5, 1.5, true, false, array(), array('heart'), array('name' => 'heart'), new stdClass(), (object) array('value' => 'heart')), 'star') && $all('glyph', array(0, true, array('heart'), new stdClass()), ''));
check('schema icon: a hostile string falls back to the default', $all('mark', array('"><script>alert(1)</script>', '<svg onload=alert(1)>', 'heart"><script>', "heart\0", 'heart onload=alert(1)', '../icons', '../../wp-config', 'javascript:alert(1)', str_repeat('heart', 5000)), 'star') && $all('glyph', array('"><script>alert(1)</script>', '../icons'), ''));
check('schema icon: the result is always a name of the library or empty', array() === array_filter(array('heart', 'nope', '', null, 5, array('x'), '<svg>'), static fn($value) => !in_array($one('mark', $value), array('heart', 'star', ''), true)));
check('schema repeater: icon fields are normalized in each row', array(array('mark' => 'heart', 'glyph' => 'star'), array('mark' => 'check', 'glyph' => ''), array('mark' => '', 'glyph' => ''), array('mark' => 'check', 'glyph' => '')) === $one('badges', array(array('mark' => 'heart', 'glyph' => 'star'), array('mark' => 'nope', 'glyph' => array('star')), array('mark' => '', 'glyph' => '<svg>'), (object) array('_id' => 'abc1234'))));

// The shapes each builder stores.
$accordion = without_entrance(Registry::get('accordion')['properties']);
$elementor = Schema::normalize($accordion, array(
	'items'         => array(array('title' => 'A', 'content' => '<p>x</p>', '_id' => 'abc1234'), 'junk', null, array('title' => 'B', '_id' => 'def5678')),
	'allowMultiple' => 'yes',
	'titleTag'      => 'h4',
	'accentColor'   => '#ff0000',
	'_element_id'   => 'x',
	'__globals__'   => array('accentColor' => 'globals/colors?id=primary'),
));
check('schema: Elementor-shaped input (yes switch, _id, unknown keys, non-array rows)', array('items' => array(array('title' => 'A', 'content' => '<p>x</p>'), array('title' => 'B', 'content' => '')), 'allowMultiple' => true, 'titleTag' => 'h4', 'accentColor' => '#ff0000', 'textColor' => '') === $elementor);
check('schema: an Elementor switch that is off is an empty string', false === Schema::normalize($accordion, array('allowMultiple' => ''))['allowMultiple']);
check('schema: Gutenberg-shaped input (real booleans, list of rows)', array('items' => array(array('title' => 'A', 'content' => 'B')), 'allowMultiple' => true, 'titleTag' => 'div', 'accentColor' => '#ABC', 'textColor' => '') === Schema::normalize($accordion, array('items' => array(array('title' => 'A', 'content' => 'B')), 'allowMultiple' => true, 'titleTag' => 'div', 'accentColor' => '#ABC')));
check('schema: wrong types everywhere fall back without an error', array('items' => Schema::normalize($accordion, array())['items'], 'allowMultiple' => false, 'titleTag' => 'h3', 'accentColor' => '', 'textColor' => '') === Schema::normalize($accordion, array('items' => 'not-a-list', 'allowMultiple' => array(), 'titleTag' => array('h2'), 'accentColor' => array('#fff'))));
check('schema: an object row with a non-scalar title gets the field default', array(array('title' => 'Accordion item', 'content' => '7')) === Schema::normalize($accordion, array('items' => array(5 => (object) array('title' => array('x'), 'content' => 7))))['items']);

// The Image component, in the shapes each builder hands to the normalizer.
$own      = static fn($name) => array_filter(Registry::get($name)['properties'], static fn($prop) => !isset($prop['feature']));
$picture  = $own('image');
$expected = array('image' => array('id' => 12, 'url' => $src, 'alt' => 'A cat'), 'alt' => '', 'caption' => 'Cap', 'link' => array('url' => $to, 'newTab' => true, 'nofollow' => true), 'maxWidth' => 400, 'alignment' => 'center', 'height' => null, 'radius' => null, 'frameColor' => '');
check('schema: image defaults', array('image' => $no_image, 'alt' => '', 'caption' => '', 'link' => $no_link, 'maxWidth' => null, 'alignment' => 'none', 'height' => null, 'radius' => null, 'frameColor' => '') === Schema::normalize($picture, array()));
check('schema: Gutenberg-shaped image input (objects, a real number)', $expected === Schema::normalize($picture, array('image' => $cat, 'caption' => 'Cap', 'link' => array('url' => $to, 'newTab' => true, 'nofollow' => true), 'maxWidth' => 400, 'alignment' => 'center')));
check('schema: Elementor-shaped image input (media and URL control values, as the widget translates them)', $expected === Schema::normalize($picture, array('image' => array('url' => $src, 'id' => 12, 'size' => '', 'alt' => 'A cat', 'source' => 'library'), 'alt' => '', 'caption' => 'Cap', 'link' => array('url' => $to, 'is_external' => 'on', 'nofollow' => 'on', 'custom_attributes' => '', 'newTab' => 'on'), 'maxWidth' => 400, 'alignment' => 'center', '_element_id' => 'x')));
check('schema: Beaver-shaped image input (string id and number, no alt, yes/no nofollow, as the module translates them)', array('image' => array('id' => 12, 'url' => $src, 'alt' => '')) + $expected === Schema::normalize($picture, array('image' => array('id' => '12', 'url' => $src), 'alt' => '', 'caption' => 'Cap', 'link' => array('url' => $to, 'newTab' => true, 'nofollow' => 'yes'), 'maxWidth' => '400', 'alignment' => 'center')));
check('schema: an emptied Elementor or Beaver style number is unset', null === Schema::normalize($picture, array('maxWidth' => ''))['maxWidth']);
check('schema: wrong types everywhere in the image fall back without an error', array('image' => $no_image, 'alt' => '', 'caption' => '', 'link' => $no_link, 'maxWidth' => null, 'alignment' => 'none', 'height' => null, 'radius' => null, 'frameColor' => '') === Schema::normalize($picture, array('image' => 5, 'alt' => array('x'), 'caption' => new stdClass(), 'link' => true, 'maxWidth' => array(400), 'alignment' => array('left'))));

// The Info box component, in the shapes each builder hands to the normalizer.
$box      = $own('info-box');
$expected = array('media' => 'icon', 'icon' => 'heart', 'image' => $no_image, 'title' => 'Fast setup', 'titleTag' => 'h3', 'titleColor' => '', 'titleWeight' => 'inherit', 'titleLineHeight' => 'inherit', 'titleGap' => null, 'titleSize' => null, 'text' => 'Ready in minutes.', 'textColor' => '', 'textSize' => null, 'link' => array('url' => 'https://example.com/go', 'newTab' => false, 'nofollow' => false), 'linkLabel' => 'Learn more', 'alignment' => 'left', 'accentColor' => '#16a34a', 'iconSize' => null, 'variant' => 'plain', 'iconShape' => 'plain', 'iconPadding' => null, 'iconBorderWidth' => null, 'iconBorderColor' => '', 'backgroundColor' => '', 'imageHeight' => null, 'tilePadding' => null, 'textMobile' => 'all');
check('schema: info box defaults', array('media' => 'icon', 'icon' => 'star', 'image' => $no_image, 'title' => 'Info box title', 'titleTag' => 'h3', 'titleColor' => '', 'titleWeight' => 'inherit', 'titleLineHeight' => 'inherit', 'titleGap' => null, 'titleSize' => null, 'text' => 'Describe the feature or service here.', 'textColor' => '', 'textSize' => null, 'link' => $no_link, 'linkLabel' => '', 'alignment' => 'center', 'accentColor' => '', 'iconSize' => null, 'variant' => 'plain', 'iconShape' => 'plain', 'iconPadding' => null, 'iconBorderWidth' => null, 'iconBorderColor' => '', 'backgroundColor' => '', 'imageHeight' => null, 'tilePadding' => null, 'textMobile' => 'all') === Schema::normalize($box, array()));
check('schema: Gutenberg-shaped info box input (icon name, link object)', $expected === Schema::normalize($box, array('icon' => 'heart', 'title' => 'Fast setup', 'text' => 'Ready in minutes.', 'link' => array('url' => 'https://example.com/go'), 'linkLabel' => 'Learn more', 'alignment' => 'left', 'accentColor' => '#16a34a')));
check('schema: Elementor-shaped info box input (select2 string, media and URL control values, as the widget translates them)', $expected === Schema::normalize($box, array('media' => 'icon', 'icon' => 'heart', 'image' => array('url' => '', 'id' => '', 'size' => ''), 'title' => 'Fast setup', 'titleTag' => 'h3', 'text' => 'Ready in minutes.', 'link' => array('url' => 'https://example.com/go', 'is_external' => '', 'nofollow' => '', 'custom_attributes' => '', 'newTab' => ''), 'linkLabel' => 'Learn more', 'alignment' => 'left', 'accentColor' => '#16a34a', '_element_id' => 'x')));
check('schema: Beaver-shaped info box input (select string, empty photo, as the module translates them)', $expected === Schema::normalize($box, array('media' => 'icon', 'icon' => 'heart', 'image' => array('id' => '', 'url' => ''), 'title' => 'Fast setup', 'titleTag' => 'h3', 'text' => 'Ready in minutes.', 'link' => array('url' => 'https://example.com/go', 'newTab' => false, 'nofollow' => 'no'), 'linkLabel' => 'Learn more', 'alignment' => 'left', 'accentColor' => '#16a34a')));
check('schema: the empty choice of an Elementor or Beaver icon list is no icon', '' === Schema::normalize($box, array('icon' => ''))['icon']);

// The `sanitize` modes of a code property: `plain` keeps the text (printed through esc_html()), `svg` rebuilds the markup from an allowlist.
$plain = static fn($value) => Schema::normalize(array('c' => array('type' => 'code', 'sanitize' => 'plain')), array('c' => $value))['c'];
$svg   = static fn($value) => Schema::normalize(array('c' => array('type' => 'code', 'sanitize' => 'svg')), array('c' => $value))['c'];
check('schema code plain: tags, scripts and CSV stay as typed text, with only line endings and NUL bytes normalized', "<script>alert(1)</script>\n<b>x</b>,\"a,b\"" === $plain("<script>alert(1)</script>\r\n<b>x</b>,\"a,b\"\0") && '' === $plain(array('x')));
check('schema code plain: the template escape leaves no tag to run', '&lt;img src=x onerror=alert(1)&gt;' === esc_html($plain('<img src=x onerror=alert(1)>')) && !str_contains(Renderer::render('code-block', array('code' => '</code></pre><script>alert(1)</script>')), '<script'));
check('schema code (no sanitize): still the old post markup, script removed', '<b>x</b>' === Schema::normalize(array('c' => array('type' => 'code')), array('c' => '<b>x</b><script>alert(1)</script>'))['c']);
check('schema code svg: a clean SVG keeps its elements and attributes, viewBox case included', '<svg viewBox="0 0 24 24"><path d="M0 0h24" fill="currentColor"></path></svg>' === $svg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M0 0h24" fill="currentColor"/></svg>'));
$hostile = $svg('<svg viewBox="0 0 1 1" onload="alert(1)"><script>alert(1)</script><g onclick="x()"><circle r="1" onmouseover="x()" fill="url(javascript:alert(1))"/></g><foreignObject><p>x</p></foreignObject><a href="javascript:alert(1)"><text x="1">hi<tspan>t</tspan></text></a><use href="https://evil.test/a.svg#x"/><use href="#ok"/><style>*{x:y}</style><image href="x.png"/><rect style="x:y" width="1" height="1"/></svg>');
check('schema code svg: script, foreignObject, style, image, links, on* attributes and script URLs are dropped', !preg_match('/script|foreignobject|onload|onclick|onmouseover|javascript|<style|<image|<a |evil|style=/i', $hostile) && str_contains($hostile, '<circle r="1"></circle>') && str_contains($hostile, '<use href="#ok">') && str_contains($hostile, '<rect width="1" height="1">'));
check('schema code svg: nothing left renders empty (not an SVG, a script root, broken XML, a DTD, an empty value)', '' === $svg('<div>x</div>') && '' === $svg('<script>alert(1)</script>') && '' === $svg('<svg><path') && '' === $svg('<!DOCTYPE svg [<!ENTITY x "y">]><svg>&x;</svg>') && '' === $svg('') && '' === $svg(array('x')));
check('schema code svg: text inside text elements is escaped', '<svg><text>&lt;b&gt; &amp;</text></svg>' === $svg('<svg><text>&lt;b&gt; &amp;</text></svg>'));
check('registry: sanitize is only plain or svg and only on a code property', array_reduce(array(array('type' => 'code', 'sanitize' => 'html'), array('type' => 'text', 'sanitize' => 'plain'), array('type' => 'code', 'sanitize' => 5)), static function ($ok, $prop) {
	$GLOBALS['uniblocks_calls'] = array();
	$dir = sys_get_temp_dir() . '/uniblocks-sanitize-' . uniqid() . '/x';
	mkdir($dir, 0777, true);
	file_put_contents("$dir/render.php", '<?php');
	file_put_contents("$dir/component.json", json_encode(array('name' => 'x', 'properties' => array('p' => $prop))));
	return $ok && null === Registry::load("$dir/component.json") && str_contains($GLOBALS['uniblocks_calls']['_doing_it_wrong'][0][1] ?? '', 'sanitize');
}, true));
check('html csv: rows and cells are trimmed, quoted commas kept, blank lines dropped, rows capped', array(array('a', 'b,c'), array('1', '2')) === Html::csv("a , \"b,c\"\r\n\r\n1,2\n") && array() === Html::csv('') && 2 === count(Html::csv("1\n2\n3", 2)));
