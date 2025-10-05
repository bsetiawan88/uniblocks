<?php
/**
 * Breadcrumbs template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Icons;

if (!defined('ABSPATH')) exit;

// A trail is a list of [label, url]: the last item is the current page (no link). No context prints nothing; a builder preview shows a sample.
$terms = static function ($id, $taxonomy) {
	$term = ($list = get_the_terms($id, $taxonomy)) && !is_wp_error($list) ? reset($list) : null;
	return $term ? array_map(static fn($tid) => array(get_term($tid)->name, get_term_link((int) $tid)), array_merge(array_reverse(get_ancestors($term->term_id, $taxonomy)), array($term->term_id))) : array();
};
// On WooCommerce pages its own trail (with the store's labels) is used.
if (!Engine::preview() && function_exists('is_woocommerce') && is_woocommerce() && function_exists('woocommerce_breadcrumb')) {
	ob_start();
	woocommerce_breadcrumb(array('wrap_before' => '<nav class="uniblocks-breadcrumbs__wc" aria-label="' . esc_attr__('Breadcrumbs', 'uniblocks') . '">', 'wrap_after' => '</nav>', 'delimiter' => ' / '));
	return print '<div ' . $attrs . '>' . ob_get_clean() . '</div>';
}
$trail = array();
if (Engine::preview()) $trail = array(array(__('Category', 'uniblocks'), ''), array(__('Sample page', 'uniblocks'), ''));
elseif (is_singular()) {
	$post = get_queried_object();
	$type = get_post_type_object($post->post_type);
	if (is_post_type_hierarchical($post->post_type)) foreach (array_reverse(get_post_ancestors($post)) as $parent) $trail[] = array(get_the_title($parent), get_permalink($parent));
	else {
		if ($type->has_archive) $trail[] = array($type->labels->name, get_post_type_archive_link($post->post_type));
		$taxonomy = current(array_filter(get_object_taxonomies($post, 'objects'), static fn($tax) => $tax->public && $tax->hierarchical));
		if ($taxonomy) $trail = array_merge($trail, $terms($post->ID, $taxonomy->name));
	}
	$trail[] = array(get_the_title($post), '');
} elseif (is_category() || is_tag() || is_tax()) {
	$term = get_queried_object();
	foreach (array_reverse(get_ancestors($term->term_id, $term->taxonomy)) as $parent) $trail[] = array(get_term($parent)->name, get_term_link($parent));
	$trail[] = array($term->name, '');
} elseif (is_post_type_archive()) $trail[] = array(post_type_archive_title('', false), '');
elseif (is_search()) $trail[] = array(sprintf(__('Search: %s', 'uniblocks'), get_search_query()), '');
elseif (is_author() || is_date()) $trail[] = array(wp_strip_all_tags(get_the_archive_title()), '');
elseif (is_404()) $trail[] = array(__('Not found', 'uniblocks'), '');
if (!$trail) return;
if ($props['showHome']) array_unshift($trail, array($props['homeLabel'], home_url('/')));
if (!$props['showCurrent']) array_pop($trail);
if (!$trail) return;
$separator = Icons::svg($props['separator'], 'uniblocks-breadcrumbs__separator');
$last      = count($trail) - 1;
?>
<nav <?php echo Html::attrs($attrs, array('aria-label' => __('Breadcrumbs', 'uniblocks'))); ?>>
	<ol class="uniblocks-breadcrumbs__list">
<?php foreach ($trail as $index => list($label, $url)) : ?>
		<li class="uniblocks-breadcrumbs__item"><?php echo $url && !is_wp_error($url) && !Engine::preview() ? '<a href="' . esc_url($url) . '">' . esc_html($label) . '</a>' : '<span' . ($index === $last ? ' aria-current="page"' : '') . '>' . esc_html($label) . '</span>'; ?><?php echo $index === $last ? '' : $separator; ?></li>
<?php endforeach; ?>
	</ol>
</nav>
