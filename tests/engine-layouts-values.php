<?php
/**
 * Layout values that name images and posts: a `gallery` value of layout images (each checked like an `image` value),
 * and the query components, whose query values are checked strictly and show the site's own posts.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Attachments;
use Uniblocks\Engine\Layouts;

require_once __DIR__ . '/stand-ins/attachments.php';
require_once __DIR__ . '/stand-ins/http.php';

$item  = static fn(string $component, array $values): array => array('component' => $component, 'values' => $values);
$doc   = static fn(array $items): array => array('name' => 'zz-layout', 'title' => 'Scratch', 'sections' => array(array('columns' => array($items))));
$err   = static fn(array ...$items): string => Layouts::error($doc($items), 'zz-layout');
$hero  = 'assets/layouts/zz-test/hero.svg';
$shots = static fn(int $count): array => array_fill(0, $count, array('url' => 'assets/layouts/zz-test/hero.svg', 'alt' => 'Shot'));

// Galleries: a list of 1 to MAX_GALLERY layout images, each a plugin image or a pack asset like an `image` value.
check('gallery: Layouts::MAX_GALLERY is 24 and gallery is no longer a banned type', 24 === (defined(Layouts::class . '::MAX_GALLERY') ? Layouts::MAX_GALLERY : null) && !in_array('gallery', Layouts::BANNED, true));
check('gallery: an image gallery and an image carousel of plugin images pass, alt optional', '' === $err($item('image-gallery', array('images' => $shots(3)))) && '' === $err($item('image-carousel', array('images' => array(array('url' => $hero))))));
check('gallery: 24 images pass, 25 or none are rejected with the limit', '' === $err($item('image-gallery', array('images' => $shots(24)))) && '"image-gallery" cannot set "images" in a layout: a gallery is a list of 1 to 24 images' === $err($item('image-gallery', array('images' => $shots(25)))) && '"image-carousel" cannot set "images" in a layout: a gallery is a list of 1 to 24 images' === $err($item('image-carousel', array('images' => array()))));
$bad = array(
	array(array('id' => 5, 'url' => $hero)), array(array('url' => 'https://x.test/a.jpg')), array(array('url' => 'assets/layouts/../placeholder.svg')), array(array('url' => 'assets/placeholder.svg')),
	array(array('url' => 'assets/layouts/zz-missing.svg')), array(array('url' => $hero, 'caption' => 'x')), array(array('url' => $hero, 'alt' => 5)), array(array('url' => 'javascript:alert(1)')),
	array(array('alt' => 'No URL')), array($hero), array('a' => array('url' => $hero)), $hero, 7, array(array('url' => $hero), array('url' => 'https://x.test/b.png')),
);
check('gallery: an image with an id, a foreign or script URL, a path outside assets/layouts/, a missing file, another key, a non-string alt, an entry that is not an object, a non-list and one bad image among good ones are rejected', array() === array_filter($bad, static fn($images) => !str_starts_with($err($item('image-gallery', array('images' => $images))), '"image-gallery" cannot set "images" in a layout: ')));
check('gallery: a rejected image names the image rule', str_contains($err($item('image-gallery', array('images' => array(array('url' => 'https://x.test/a.jpg'))))), 'not an image path under assets/layouts/ or a pack URL') && str_contains($err($item('image-gallery', array('images' => array(array('url' => 'assets/layouts/zz-missing.svg'))))), 'does not exist'));
check('gallery: a gallery inside a slot child is checked by the same rules', '' === $err(array('component' => 'content-carousel', 'values' => array(), 'children' => array($item('image-gallery', array('images' => $shots(2)))))) && '' !== $err(array('component' => 'content-carousel', 'values' => array(), 'children' => array($item('image-gallery', array('images' => array(array('url' => 'https://x.test/a.jpg'))))))));
check('gallery: a page still sets any gallery, ids included', '' === Layouts::page_error(array(array('columns' => array(array($item('image-gallery', array('images' => array(array('id' => 5, 'url' => 'https://x.test/a.jpg')))))))), 'gutenberg'));
check('gallery: other banned types stay banned', str_contains($err($item('video', array('file' => array('id' => 1, 'url' => 'https://x.test/a.mp4')))), 'cannot set "file"'));

$pack  = 'https://pack.test/t2/assets/ab/' . str_repeat('c', 40) . '.webp';
$hooks = $GLOBALS['uniblocks_hooks'];
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => 'https://pack.test/t2'));
check('gallery: a pack asset is a gallery image under the catalog base', '' === $err($item('image-carousel', array('images' => array(array('url' => $pack, 'alt' => 'Pack'), array('url' => $hero))))));
check('gallery: without import sections() keeps a pack image as its URL and a plugin image as its plugin URL, both with id 0', array(array('id' => 0, 'url' => $pack, 'alt' => 'Pack'), array('id' => 0, 'url' => UNIBLOCKS_URL . $hero, 'alt' => '')) === Layouts::sections($doc(array($item('image-carousel', array('images' => array(array('url' => $pack, 'alt' => 'Pack'), array('url' => $hero)))))), false)[0]['columns'][0][0]['values']['images']);
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => 'https://other.test/v1/'));
check('gallery: the same pack URL is rejected under another catalog base', str_contains($err($item('image-carousel', array('images' => array(array('url' => $pack))))), 'pack URL'));
$GLOBALS['uniblocks_hooks'] = $hooks;

$options = $GLOBALS['uniblocks_options'];
$GLOBALS['uniblocks_options'][Attachments::OPTION] = array($hero => 42);
$GLOBALS['uniblocks_attachment_url'] = 'https://example.test/uploads/hero.svg';
check('gallery: sections() turns every layout image of a gallery into its attachment, alt kept', array(array('id' => 42, 'url' => 'https://example.test/uploads/hero.svg', 'alt' => 'Shot'), array('id' => 42, 'url' => 'https://example.test/uploads/hero.svg', 'alt' => 'Shot')) === Layouts::sections($doc(array($item('image-gallery', array('images' => $shots(2))))))[0]['columns'][0][0]['values']['images']);
$GLOBALS['uniblocks_attachment_url'] = '';
$GLOBALS['uniblocks_options']        = $options;

// Query components: they show the site's own posts; their query values are checked strictly (no site object of the pack, no raw query).
$query = static fn(string $component, array $values = array()): array => array('component' => $component, 'values' => $values);
$grid  = array('postType' => 'post', 'terms' => array(), 'count' => 6, 'offset' => 0, 'orderBy' => 'title', 'order' => 'ASC', 'excludeCurrent' => false, 'pagination' => 'numbers', 'layout' => 'list');
check('query: Layouts::QUERY_POST_TYPES are post and page, Layouts::QUERY_TAXONOMIES category and post_tag', array('post', 'page') === (defined(Layouts::class . '::QUERY_POST_TYPES') ? Layouts::QUERY_POST_TYPES : null) && array('category', 'post_tag') === (defined(Layouts::class . '::QUERY_TAXONOMIES') ? Layouts::QUERY_TAXONOMIES : null));
check('query: post grid, post carousel, portfolio and posts in tabs pass in a layout, with or without query values', '' === $err($query('post-grid', $grid)) && '' === $err($query('post-carousel', array('postType' => 'page', 'count' => 24, 'arrows' => false))) && '' === $err($query('portfolio', array('filterTaxonomy' => 'category', 'count' => 9))) && '' === $err($query('portfolio', array('filterTaxonomy' => ''))) && '' === $err($query('posts-in-tabs', array('terms' => array(), 'count' => 3))) && '' === $err($query('post-grid')));
$q_bad = array(
	array('postType', 'product'), array('postType', 'portfolio'), array('postType', 'post;--'), array('postType', 5), array('postType', array('post')), array('postType', ''),
	array('terms', array(3)), array('terms', '3'), array('terms', 3), array('count', 0), array('count', 25), array('count', '6'), array('count', 6.5), array('count', array('base' => 6)),
	array('offset', -1), array('offset', 51), array('orderBy', 'meta_value'), array('orderBy', 'date DESC'), array('orderBy', 'rand()'), array('order', 'desc'), array('order', 'DESC, ID'),
	array('pagination', 'infinite'), array('excludeCurrent', 'yes'), array('excludeCurrent', 1),
);
check('query: a post type other than post or page, a picked term, a count or offset outside its range or not a whole number, an order or pagination outside its options and a non-boolean switch are rejected', array() === array_filter($q_bad, static fn($bad) => !str_starts_with($err($query('post-grid', array($bad[0] => $bad[1]))), '"post-grid" cannot set "' . $bad[0] . '" in a layout: ')));
check('query: the messages name the allowed values', '"post-grid" cannot set "postType" in a layout: "product" is not one of "post", "page": a layout shows the site\'s own posts' === $err($query('post-grid', array('postType' => 'product'))) && '"posts-in-tabs" cannot set "terms" in a layout: the terms of a site are its own, a layout leaves them empty ([])' === $err($query('posts-in-tabs', array('terms' => array(7)))) && '"post-grid" cannot set "count" in a layout: 25 is not a whole number from 1 to 24' === $err($query('post-grid', array('count' => 25))) && '"post-grid" cannot set "orderBy" in a layout: "meta_value" is not one of "date", "title", "modified", "comment_count", "rand", "menu_order"' === $err($query('post-grid', array('orderBy' => 'meta_value'))));
check('query: a portfolio filter taxonomy other than category or post_tag is rejected', '"portfolio" cannot set "filterTaxonomy" in a layout: "product_cat" is not one of "", "category", "post_tag"' === $err($query('portfolio', array('filterTaxonomy' => 'product_cat'))) && '' !== $err($query('portfolio', array('filterTaxonomy' => 7))));
check('K4: the added style colours take a hex color only', str_contains($err($item('info-box', array('textColor' => 'rgba(0,0,0,.5)'))), 'not a hex color') && str_contains($err($item('testimonial-carousel', array('nameColor' => '#fff'))), 'not a hex color') && '' === $err($item('ticker', array('textColor' => '#ffffff')), $item('text-editor', array('linkColor' => '#22cdfa')), $item('testimonial', array('roleColor' => '#5e6075'))));
check('K4: the added sizes take one of their presets only, per breakpoint too', str_contains($err($item('info-box', array('textSize' => 17))), 'cannot set "textSize"') && str_contains($err($item('button', array('fontSize' => 13))), 'cannot set "fontSize"') && '' === $err($item('info-box', array('textSize' => array('base' => 16, 'mobile' => 14))), $item('countdown', array('numberSize' => 36, 'labelSize' => 12)), $item('button', array('fontSize' => 15))));
check('query: the other values of a query component follow the rules of any component (a style number only from its presets, a color as hex)', str_contains($err($query('post-grid', array('gap' => 13))), 'cannot set "gap"') && str_contains($err($query('portfolio', array('accentColor' => 'red'))), 'not a hex color') && '' === $err($query('portfolio', array('accentColor' => '#5ea977'))));
check('query: a query component is still not a child of a slot component', str_contains($err(array('component' => 'content-carousel', 'values' => array(), 'children' => array($query('post-grid', $grid)))), 'cannot be a child'));
check('query: a page still picks any post type and terms of its site', '' === Layouts::page_error(array(array('columns' => array(array($query('post-grid', array('postType' => 'product', 'terms' => array(3))))))), 'gutenberg'));
$q_keys = array('postType' => 0, 'terms' => 0, 'count' => 0, 'orderBy' => 0, 'order' => 0, 'excludeCurrent' => 0, 'pagination' => 0);
check('query: sections() keeps the query values a layout sets, normalized', array_intersect_key($grid, $q_keys) === array_intersect_key(Layouts::sections($doc(array($query('post-grid', $grid))), false)[0]['columns'][0][0]['values'], $q_keys));
$q_layouts = new ReflectionProperty(Layouts::class, 'layouts');
$q_saved   = $q_layouts->getValue();
$q_layouts->setValue(null, (array) $q_saved + array('zz-posts' => $doc(array($query('post-grid', $grid))) + array('components' => array('post-grid'))));
check('query: a layout with a query component is written for every builder that has it', isset(Layouts::for_builder('gutenberg')['zz-posts'], Layouts::for_builder('elementor')['zz-posts'], Layouts::for_builder('beaver')['zz-posts']));
$q_layouts->setValue(null, $q_saved);
