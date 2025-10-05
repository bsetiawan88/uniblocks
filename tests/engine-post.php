<?php
/**
 * Post engine tests: resolve() order, the preview post, render() and with() around the global post.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Post;

$make  = static function (int $id, string $status = 'publish', string $type = 'post') {
	$post              = new WP_Post();
	$post->ID          = $id;
	$post->post_status = $status;
	$post->post_type   = $type;
	return $post;
};
$cache = new ReflectionProperty(Post::class, 'preview');
$reset = static function (bool $preview = false) use ($cache) {
	unset($GLOBALS['post'], $GLOBALS['wp_query']);
	$GLOBALS['uniblocks_calls']    = array();
	$GLOBALS['uniblocks_in_loop']  = false;
	$GLOBALS['uniblocks_singular'] = false;
	$GLOBALS['uniblocks_user_can'] = true;
	$GLOBALS['uniblocks_posts']    = array();
	unset($GLOBALS['uniblocks_hooks']['uniblocks_preview_post']);
	$cache->setValue(null, false);
	$_SERVER['REQUEST_URI'] = $preview ? '/wp-json/wp/v2/block-renderer/uniblocks/heading?context=edit' : '/blog/hello/';
};

// Front end.
$reset();
check('post resolve: no global post gives null, and nothing is printed or previewed', null === Post::resolve() && '' === Post::render(static fn() => print 'x'));
$GLOBALS['post'] = $make(5);
$GLOBALS['uniblocks_singular'] = true;
check('post resolve: the global post of a singular request', 5 === Post::resolve()->ID && 'x5' === Post::render(static fn($post) => print 'x' . $post->ID));
$GLOBALS['uniblocks_singular'] = false;
$GLOBALS['wp_query'] = (object) array('post' => $GLOBALS['post']);
check('post resolve: the first result of an archive outside a loop is not a current post', null === Post::resolve());
$GLOBALS['uniblocks_in_loop'] = true;
check('post resolve: inside a loop it is', 5 === Post::resolve()->ID);
$GLOBALS['uniblocks_in_loop'] = false;
$GLOBALS['wp_query'] = (object) array('post' => $make(1));
check('post resolve: a post another loop set is kept, also outside the main loop', 5 === Post::resolve()->ID);
$GLOBALS['uniblocks_singular'] = true;
$GLOBALS['post'] = $make(6, 'private');
$GLOBALS['uniblocks_user_can'] = false;
check('post resolve: a private post is hidden from a user who may not read it', null === Post::resolve());
$GLOBALS['uniblocks_user_can'] = true;
check('post resolve: and shown to one who may', 6 === Post::resolve()->ID);

// Preview.
$reset(true);
$GLOBALS['uniblocks_posts'] = array($make(7));
check('post preview: without a global post the newest post stands in, and no post prints the placeholder', 7 === Post::resolve()->ID && 7 === Post::preview()->ID);
$GLOBALS['post'] = $make(8, 'publish', 'elementor_library');
check('post preview: a builder template as global post is not a content type: the preview post', 7 === Post::resolve()->ID);
$GLOBALS['post'] = $make(8, 'draft', 'page');
check('post preview: a page as global post is used as is', 8 === Post::resolve()->ID);
$reset(true);
check('post preview: no post at all gives null and the placeholder', null === Post::resolve() && false !== strpos(Post::render(static fn() => print 'x'), 'uniblocks-placeholder'));
$reset(true);
$GLOBALS['uniblocks_hooks']['uniblocks_preview_post'][10][] = static fn() => 9;
check('post preview: the filter may name the post by id', 9 === Post::preview()->ID);
$reset(true);
$GLOBALS['uniblocks_hooks']['uniblocks_preview_post'][10][] = static fn() => $make(10);
check('post preview: or give a post', 10 === Post::preview()->ID);

// with().
$reset();
$GLOBALS['post'] = $outer = $make(1);
check('post with: sets the global post for the callback and restores the outer one', 'x2' === Post::with($make(2), static fn() => print 'x' . $GLOBALS['post']->ID) && $outer === $GLOBALS['post'] && 2 === count($GLOBALS['uniblocks_calls']['setup_postdata']));
$GLOBALS['uniblocks_calls'] = array();
check('post with: the global post is left alone when it already is the post', 'y' === Post::with($outer, static fn() => print 'y') && empty($GLOBALS['uniblocks_calls']['setup_postdata']));
try {
	Post::with($make(3), static fn() => throw new RuntimeException('boom'));
} catch (RuntimeException $e) {
	$level = ob_get_level();
}
check('post with: restores the global post and the buffers when the callback throws', $outer === $GLOBALS['post'] && ($level ?? -1) === ob_get_level());
$reset();
Post::with($make(4), static fn() => null);
check('post with: without a global post before, it is unset and the postdata reset', !isset($GLOBALS['post']) && 1 === count($GLOBALS['uniblocks_calls']['wp_reset_postdata']));
$reset();
