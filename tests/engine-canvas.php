<?php
/**
 * A layout's chrome and the canvas page template: `"chrome"` is `theme` or `none`; the canvas is a block template the plugin
 * registers on block themes and a page template with the plugin file `src/templates/canvas.php` on classic themes, and
 * Gutenberg puts a page created with chrome `none` on it (`_wp_page_template`).
 * Against `tests/stand-ins/block-templates.php`, `tests/stand-ins/post-meta.php` and the theme template stand-ins below.
 *
 * @package Uniblocks
 */

require_once __DIR__ . '/stand-ins/post-meta.php';
require_once __DIR__ . '/stand-ins/block-templates.php';
use Uniblocks\Adapters\Gutenberg;
use Uniblocks\Engine\Canvas;
use Uniblocks\Engine\Layouts;

if (!function_exists('wp_slash')) { function wp_slash($value) { return $value; } }
if (!function_exists('wp_update_post')) { function wp_update_post($post, $wp_error = false) { return $post['ID']; } }
if (!function_exists('get_edit_post_link')) { function get_edit_post_link($id, $context = 'display') { return "https://example.test/wp-admin/post.php?post=$id&action=edit"; } }
// Theme template stand-ins: the queried post is singular with `uniblocks_singular`, its template is the `_wp_page_template` meta, and the loop has `uniblocks_loop` posts.
if (!function_exists('is_page_template')) { function is_page_template($template = '') { return is_singular() && $template === get_post_meta(0, '_wp_page_template', true); } }
if (!function_exists('language_attributes')) { function language_attributes() { echo 'lang="en-US"'; } }
if (!function_exists('bloginfo')) { function bloginfo($show = '') { echo 'UTF-8'; } }
if (!function_exists('body_class')) { function body_class() { echo 'class="page"'; } }
if (!function_exists('wp_head')) { function wp_head() { echo '[head]'; } }
if (!function_exists('wp_body_open')) { function wp_body_open() {} }
if (!function_exists('wp_footer')) { function wp_footer() { echo '[footer]'; } }
if (!function_exists('have_posts')) { function have_posts() { return 0 < ($GLOBALS['uniblocks_loop'] ?? 0); } }
if (!function_exists('the_post')) { function the_post() { $GLOBALS['uniblocks_loop']--; } }
if (!function_exists('the_content')) { function the_content() { echo '[content]'; } }

$meta = $GLOBALS['uniblocks_meta'] ?? array();
$doc  = static fn(array $extra) => array('name' => 'zz-layout', 'title' => 'Z', 'sections' => array(array('columns' => array(array(array('component' => 'heading', 'values' => array('text' => 'A'))))))) + $extra;
check('canvas: a layout chrome theme or none passes, without it too; any other value is rejected', '' === Layouts::error($doc(array('chrome' => 'none')), 'zz-layout') && '' === Layouts::error($doc(array('chrome' => 'theme')), 'zz-layout') && '' === Layouts::error($doc(array()), 'zz-layout') && str_contains(Layouts::error($doc(array('chrome' => 'None')), 'zz-layout'), 'not one of "theme", "none"') && '' !== Layouts::error($doc(array('chrome' => true)), 'zz-layout') && '' !== Layouts::error($doc(array('chrome' => null)), 'zz-layout'));

// A classic theme gets the plugin page template: no block template, the slug among the page templates, the plugin file for a page on it.
$GLOBALS['uniblocks_block_theme'] = false;
$GLOBALS['uniblocks_meta'] = array();
Canvas::register();
check('canvas: a classic theme registers no block template and adds uniblocks-canvas to the page and post templates', empty($GLOBALS['uniblocks_calls']['register_block_template']) && array('default.php' => 'Default', 'uniblocks-canvas' => 'Blank canvas') === apply_filters('theme_page_templates', array('default.php' => 'Default'), null, null, 'page') && array('uniblocks-canvas' => 'Blank canvas') === apply_filters('theme_post_templates', array(), null, null, 'post'));
check('canvas: apply() on a classic theme puts the post on the canvas template', true === Canvas::apply(7) && 'uniblocks-canvas' === ($GLOBALS['uniblocks_meta']['_wp_page_template'] ?? ''));
$file = UNIBLOCKS_PATH . 'templates/canvas.php';
$GLOBALS['uniblocks_singular'] = true;
$canvas_page = apply_filters('template_include', 'page.php');
$GLOBALS['uniblocks_meta']['_wp_page_template'] = 'default';
$other_page = apply_filters('template_include', 'page.php');
$GLOBALS['uniblocks_meta']['_wp_page_template'] = 'uniblocks-canvas';
$GLOBALS['uniblocks_singular'] = false;
check('canvas: template_include gives a page on the canvas the plugin file and any other request its own template', $file === $canvas_page && 'page.php' === $other_page && 'page.php' === apply_filters('template_include', 'page.php'));
$GLOBALS['uniblocks_loop'] = 1;
ob_start();
if (is_file($file)) require $file;
$html = preg_replace('/\s*\n\s*/', '', (string) ob_get_clean());
check('canvas: the classic canvas file prints the head and footer hooks and the post content in a main, nothing of the theme', '<!DOCTYPE html><html lang="en-US"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">[head]</head><body class="page"><main>[content]</main>[footer]</body></html>' === $html && !preg_match('/get_header|get_footer|the_title|get_template_part/', (string) @file_get_contents($file)));

// A block theme gets the plugin template for pages: the post content in a main, no header, footer or title.
$GLOBALS['uniblocks_block_theme'] = true;
Canvas::register();
$registered = $GLOBALS['uniblocks_calls']['register_block_template'][0] ?? array('', array());
check('canvas: a block theme registers uniblocks//uniblocks-canvas for pages and posts with the post content only', 'uniblocks//uniblocks-canvas' === $registered[0] && array('page', 'post') === $registered[1]['post_types'] && str_contains($registered[1]['content'], '<!-- wp:post-content {"align":"full","layout":{"type":"default"}} /-->') && str_contains($registered[1]['content'], '<main') && !preg_match('/template-part|post-title|site-title|navigation/', $registered[1]['content']));
check('canvas: apply() puts the post on the canvas template', true === Canvas::apply(7) && 'uniblocks-canvas' === $GLOBALS['uniblocks_meta']['_wp_page_template']);

// Gutenberg: only a layout written with chrome none sets the template; a page written as before keeps its own.
$GLOBALS['uniblocks_meta'] = array();
$GLOBALS['uniblocks_post_content'] = '';
$sections = Layouts::sections($doc(array()));
$url = Gutenberg::layout(7, $sections);
check('canvas: a Gutenberg layout without chrome keeps the page template', '' !== $url && !isset($GLOBALS['uniblocks_meta']['_wp_page_template']));
check('canvas: a Gutenberg layout with chrome none is put on the canvas template', '' !== Gutenberg::layout(7, $sections, 'none') && 'uniblocks-canvas' === $GLOBALS['uniblocks_meta']['_wp_page_template']);

$GLOBALS['uniblocks_block_theme'] = false;
$GLOBALS['uniblocks_calls']['register_block_template'] = array();
$GLOBALS['uniblocks_meta'] = $meta;
unset($GLOBALS['uniblocks_hooks']['theme_page_templates'], $GLOBALS['uniblocks_hooks']['theme_post_templates'], $GLOBALS['uniblocks_hooks']['template_include'], $GLOBALS['uniblocks_loop']);
