<?php
/**
 * Feature split component tests: the definition, the slot with and without an
 * image, the position and style modifiers, the content-only form, the
 * stylesheet and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;
use Uniblocks\Engine\Schema;

$def    = Registry::get('feature-split');
$props  = $def['properties'] ?? array();
$own    = array('image', 'alt', 'imagePosition', 'gap', 'contentGap', 'padding', 'panel', 'mediaPadding', 'imageRadius', 'imageWidth', 'imageFit', 'alignItems');
$render = static fn(array $raw = array(), string $slot = '<p>Content</p>') => Renderer::render('feature-split', $raw, '', false, $slot);
$image  = array('url' => 'https://example.test/feature.jpg');
$bad    = '"><script>alert(1)</script>';

// Definition.
check('feature split: the definition loads with its properties in order', is_array($def) && $own === array_slice(array_keys($props), 0, 12) && true === $def['slot'] && 'content' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion'] && '1.0.0' === $def['version'] && empty($def['query']) && empty($def['helpers']));
check('feature split: the image, the alternative text and the position hold their defaults', 'image' === $props['image']['type'] && 'text' === $props['alt']['type'] && '' === $props['alt']['default'] && array('left' => 'Left', 'right' => 'Right') === $props['imagePosition']['options'] && 'left' === $props['imagePosition']['default']);
check('feature split: the selects name their modifiers', array('none' => 'None', 'compact' => 'Compact', 'roomy' => 'Roomy') === $props['padding']['options'] && 'none' === $props['padding']['default'] && array('none' => 'None', 'soft' => 'Soft') === $props['panel']['options'] && 'none' === $props['panel']['default'] && array('cover' => 'Cover', 'contain' => 'Contain') === $props['imageFit']['options'] && 'cover' === $props['imageFit']['default'] && array('start' => 'Start', 'center' => 'Center') === $props['alignItems']['options'] && 'center' === $props['alignItems']['default']);
check('feature split: the style numbers feed their variables with their presets', array('gap' => '--uniblocks-feature-split-gap', 'contentGap' => '--uniblocks-feature-split-content-gap', 'mediaPadding' => '--uniblocks-feature-split-media-padding', 'imageRadius' => '--uniblocks-feature-split-image-radius', 'imageWidth' => '--uniblocks-feature-split-image-width') === array_filter(array_map(static fn($prop) => $prop['cssVar'] ?? null, $props)) && array(16, 24, 40, 60) === $props['gap']['presets'] && array(16, 20, 24, 40) === $props['contentGap']['presets'] && array(0, 30, 40, 60) === $props['mediaPadding']['presets'] && array(0, 20, 24, 30) === $props['imageRadius']['presets'] && array(40, 50, 60) === $props['imageWidth']['presets'] && array(0, 200) === array($props['gap']['min'], $props['gap']['max']) && array(0, 100) === array($props['contentGap']['min'], $props['contentGap']['max']) && array(0, 100) === array($props['mediaPadding']['min'], $props['mediaPadding']['max']) && array(0, 100) === array($props['imageRadius']['min'], $props['imageRadius']['max']) && 'px' === $props['gap']['unit'] && 'px' === $props['imageRadius']['unit']);
$norm = Schema::normalize($props, array());
check('feature split defaults: no image, an empty alternative text, the image on the left and centred', array('id' => 0, 'url' => '', 'alt' => '') === $norm['image'] && '' === $norm['alt'] && 'left' === $norm['imagePosition'] && null === $norm['gap'] && null === $norm['contentGap'] && 'none' === $norm['padding'] && 'none' === $norm['panel'] && null === $norm['mediaPadding'] && null === $norm['imageRadius'] && null === $norm['imageWidth'] && 'cover' === $norm['imageFit'] && 'center' === $norm['alignItems']);

// Slot.
$html = $render(array('image' => $image));
check('feature split: an image whose address has a tag means nothing to show', '' === Renderer::render('feature-split', array('image' => array('url' => 'javascript:alert(1)')), '', false, ' ') && '' === $render(array('image' => array('url' => '')), "  \n"));
check('feature split: the image comes before the content and the children print unescaped inside it', 1 === preg_match('/<div class="uniblocks-feature-split__media"><img src="https:\/\/example\.test\/feature\.jpg" alt="" class="uniblocks-feature-split__image" loading="lazy"><\/div>\s*<div class="uniblocks-feature-split__content"><p>Trusted <b>markup<\/b><\/p><\/div>/', $render(array('image' => $image), '<p>Trusted <b>markup</b></p>')));
check('feature split: the root carries the left position and nothing for the defaults', false !== strpos($html, 'class="uniblocks-feature-split uniblocks-feature-split--left"') && false === strpos($html, '--panel-soft') && false === strpos($html, '--padding-') && false === strpos($html, '--fit-contain') && false === strpos($html, '--align-start') && false === strpos($html, '--no-media'));
check('feature split: the alternative text property replaces the stored one, empty by default', false !== strpos($render(array('image' => $image, 'alt' => 'Feature')), 'alt="Feature"') && false === strpos($render(array('image' => $image + array('alt' => 'Stored')), ''), 'alt="Stored"'));

// Position and modifiers.
check('feature split: an image on the right reverses the columns', false !== strpos($render(array('image' => $image, 'imagePosition' => 'right')), 'class="uniblocks-feature-split uniblocks-feature-split--right"'));
check('feature split: a soft panel, the padding sizes, the contain fit and the start alignment are classes', false !== strpos($render(array('image' => $image, 'panel' => 'soft')), 'uniblocks-feature-split--panel-soft') && false !== strpos($render(array('image' => $image, 'padding' => 'compact')), 'uniblocks-feature-split--padding-compact') && false !== strpos($render(array('image' => $image, 'padding' => 'roomy')), 'uniblocks-feature-split--padding-roomy') && false !== strpos($render(array('image' => $image, 'imageFit' => 'contain')), 'uniblocks-feature-split--fit-contain') && false !== strpos($render(array('image' => $image, 'alignItems' => 'start')), 'uniblocks-feature-split--align-start'));
check('feature split: an unlisted select value falls back to its default class', false !== strpos($render(array('image' => $image, 'imagePosition' => 'up', 'padding' => 'huge', 'panel' => 'hard', 'imageFit' => 'fill', 'alignItems' => 'end')), 'uniblocks-feature-split uniblocks-feature-split--left"') && false === strpos($render(array('image' => $image, 'padding' => 'huge', 'panel' => 'hard', 'imageFit' => 'fill', 'alignItems' => 'end')), '--padding-huge') && false === strpos($render(array('image' => $image, 'panel' => 'hard')), '--panel-hard'));

// Content only.
$only = $render(array(), '<p>Just words</p>');
check('feature split: without an image the content is the only column', false !== strpos($only, 'class="uniblocks-feature-split uniblocks-feature-split--left uniblocks-feature-split--no-media"') && false !== strpos($only, '<div class="uniblocks-feature-split__content"><p>Just words</p></div>') && false === strpos($only, '__media'));
check('feature split: an image without content still prints both columns', false !== strpos($render(array('image' => $image), ''), '__media') && false !== strpos($render(array('image' => $image), ''), '__content'));

// Style properties.
$styled = $render(array('image' => $image, 'gap' => 60, 'contentGap' => 40, 'mediaPadding' => 30, 'imageRadius' => 20, 'imageWidth' => 50));
check('feature split: the style numbers join one style attribute in definition order', false !== strpos($styled, 'style="--uniblocks-feature-split-gap:60px;--uniblocks-feature-split-content-gap:40px;--uniblocks-feature-split-media-padding:30px;--uniblocks-feature-split-image-radius:20px;--uniblocks-feature-split-image-width:50"'));
check('feature split: an invalid style value adds nothing', false === strpos($render(array('image' => $image, 'gap' => 'wide', 'contentGap' => array(20), 'mediaPadding' => 'auto', 'imageRadius' => '20px', 'imageWidth' => 'half')), 'style='));

// Hostile input.
$evil = $render(array('image' => array('url' => 'https://example.test/a.jpg', 'alt' => $bad), 'alt' => $bad, 'imagePosition' => $bad, 'padding' => $bad, 'panel' => $bad, 'imageFit' => $bad, 'alignItems' => $bad, 'gap' => $bad, 'contentGap' => $bad, 'mediaPadding' => $bad, 'imageRadius' => $bad, 'imageWidth' => $bad), '<p>Safe</p>');
check('feature split hostile: the alternative text is escaped and no script, event handler or style reaches the output', false === stripos($evil, '<script') && 0 === preg_match('/\son\w+=/', $evil) && false !== strpos($evil, 'alt="&quot;&gt;"') && false === strpos($evil, 'style=') && false !== strpos($evil, 'uniblocks-feature-split--left'));
$evil = $render(array('image' => array('url' => 'https://example.test/a.jpg' . $bad), 'alt' => $bad));
check('feature split hostile: an address carrying markup is escaped and cannot break out of its attribute', false === stripos($evil, '<script') && 0 === preg_match('/\son\w+=/', $evil) && 0 === substr_count($evil, '"') % 2);

// Stylesheet.
$css = (string) file_get_contents(UNIBLOCKS_PATH . 'components/feature-split/style.css');
check('feature split: the root is a two-column grid with its gap, image width and centred rows', false !== strpos($css, "display: grid;\n\tgrid-template-columns: calc(var(--uniblocks-feature-split-image-width, 50) * 1%) minmax(0, 1fr);\n\talign-items: center;\n\tgap: var(--uniblocks-feature-split-gap, 40px);"));
check('feature split: the right position reverses the columns, start aligns the rows and no image leaves one column', false !== strpos($css, ".uniblocks-feature-split--right {\n\tgrid-template-columns: minmax(0, 1fr) calc(var(--uniblocks-feature-split-image-width, 50) * 1%);\n}") && false !== strpos($css, ".uniblocks-feature-split--align-start {\n\talign-items: start;\n}") && false !== strpos($css, ".uniblocks-feature-split--no-media {\n\tgrid-template-columns: minmax(0, 1fr);\n}"));
check('feature split: the padding sizes are their classes', false !== strpos($css, ".uniblocks-feature-split--padding-compact {\n\tpadding: 18px 30px;\n}") && false !== strpos($css, ".uniblocks-feature-split--padding-roomy {\n\tpadding: 40px;\n}"));
check('feature split: the media keeps its padding, gains the soft panel and clips it', false !== strpos($css, "min-width: 0;\n\tpadding: var(--uniblocks-feature-split-media-padding, 0);") && false !== strpos($css, "background: #FAFAFA;\n\tborder-radius: 20px;\n\toverflow: hidden;"));
check('feature split: the image fills the media, covers it by default and rounds its corners', false !== strpos($css, "display: block;\n\twidth: 100%;\n\theight: 100%;\n\tobject-fit: cover;\n\tborder-radius: var(--uniblocks-feature-split-image-radius, 0);") && false !== strpos($css, ".uniblocks-feature-split--fit-contain .uniblocks-feature-split__image {\n\tobject-fit: contain;\n}"));
check('feature split: the content is a centred column with its own gap', false !== strpos($css, "display: grid;\n\tgrid-template-columns: minmax(0, 1fr);\n\talign-content: center;\n\tgap: var(--uniblocks-feature-split-content-gap, 16px);\n\tmin-width: 0;"));
check('feature split: below a tablet it is one column, the image first', false !== strpos($css, "@media (max-width: 900px)") && false !== strpos($css, "grid-template-columns: minmax(0, 1fr);"));
check('feature split: every selector starts with the root class and nothing is important', 0 === preg_match('/^(?![\t\/}@]|\.uniblocks-feature-split(?![a-z0-9]))\S/m', $css) && false === strpos($css, '!important'));

// Assets.
$GLOBALS['uniblocks_calls'] = array();
$render(array('image' => $image));
check('feature split: rendering enqueues the component style and no script', array('wp_enqueue_style' => array(array('uniblocks-feature-split'))) === $GLOBALS['uniblocks_calls'] && array('uniblocks-feature-split') === Assets::handles('feature-split', 'style') && array() === Assets::handles('feature-split', 'script'));
