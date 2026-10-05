<?php
/**
 * Shared post query of the components that declare `"query": true`.
 *
 * Only published posts of public post types without a password are ever
 * queried, for every visitor including logged-in editors. Pagination is links
 * only: each query component on a page reads its own query arg
 * `uniblocks-page-<n>`, n counting the query components of the request.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static post query helpers.
 */
class Query {

	/**
	 * Properties the Registry merges into a definition with `"query": true`; the definition's own properties of the same name replace them.
	 *
	 * @var array
	 */
	const PROPERTIES = array(
		'postType'       => array('type' => 'pick', 'from' => 'post-types', 'label' => 'Post type', 'default' => 'post'),
		'terms'          => array('type' => 'pick', 'from' => 'terms', 'multiple' => true, 'label' => 'Terms'),
		'count'          => array('type' => 'number', 'label' => 'Number of posts', 'default' => 6, 'min' => 1, 'max' => 24),
		'offset'         => array('type' => 'number', 'label' => 'Offset', 'default' => 0, 'min' => 0, 'max' => 50),
		'orderBy'        => array('type' => 'select', 'label' => 'Order by', 'default' => 'date', 'options' => array('date' => 'Date', 'title' => 'Title', 'modified' => 'Last modified', 'comment_count' => 'Comment count', 'rand' => 'Random', 'menu_order' => 'Menu order')),
		'order'          => array('type' => 'select', 'label' => 'Order', 'default' => 'DESC', 'options' => array('DESC' => 'Descending', 'ASC' => 'Ascending')),
		'excludeCurrent' => array('type' => 'boolean', 'label' => 'Exclude the current post', 'default' => true),
		'pagination'     => array('type' => 'select', 'label' => 'Pagination', 'default' => 'none', 'options' => array('none' => 'None', 'numbers' => 'Numbers', 'prev-next' => 'Previous and next')),
	);

	/**
	 * Query components counted in this request, for their pagination arg.
	 *
	 * @var int
	 */
	private static int $count = 0;

	/**
	 * `WP_Query` arguments built only from the query properties.
	 *
	 * @param array $props Normalized props of a query component.
	 * @param int   $page  Page number, 1 or more.
	 * @return array
	 */
	public static function args(array $props, int $page = 1): array {
		$types = array_keys(Sources::options('post-types'));
		$count = (int) $props['count'];
		$tax   = array();
		foreach ((array) $props['terms'] as $id) if (($term = get_term((int) $id)) instanceof \WP_Term && isset(Sources::options('taxonomies')[$term->taxonomy])) $tax[$term->taxonomy][] = $term->term_id;
		$args = array(
			'post_type'           => in_array($props['postType'], $types, true) ? $props['postType'] : 'post',
			'post_status'         => 'publish',
			'has_password'        => false,
			'ignore_sticky_posts' => true,
			'posts_per_page'      => $count,
			// An offset replaces `paged` in WP_Query, so the page moves the offset.
			'offset'              => (int) $props['offset'] + (max(1, $page) - 1) * $count,
			'orderby'             => $props['orderBy'],
			'order'               => $props['order'],
			'no_found_rows'       => 'none' === $props['pagination'],
		);
		if ($tax) $args['tax_query'] = array_map(static fn($taxonomy, $ids) => array('taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $ids), array_keys($tax), $tax);
		// Picked terms that no longer exist match nothing, rather than every post.
		if ($props['terms'] && !$tax) $args['post__in'] = array(0);
		if ($props['excludeCurrent'] && is_singular()) $args['post__not_in'] = array(get_queried_object_id());
		return $args;
	}

	/**
	 * Run the query of the next query component of the request.
	 *
	 * @param array $props Normalized props of a query component.
	 * @return \WP_Query Its query vars also hold `uniblocks_paging`: the pagination arg, the page and the props, for `pagination()`.
	 */
	public static function posts(array $props): \WP_Query {
		$arg  = 'uniblocks-page-' . ++self::$count;
		$page = 'none' === $props['pagination'] ? 1 : max(1, min(1000, absint($_GET[$arg] ?? 1))); // phpcs:ignore WordPress.Security.NonceVerification -- a page number of a public list.
		return new \WP_Query(self::args($props, $page) + array('uniblocks_paging' => array($arg, $page, $props)));
	}

	/**
	 * Pagination links of a query run by `posts()`.
	 *
	 * @param \WP_Query $query Query of `posts()`.
	 * @return string Links of `paginate_links()`, previous and next links only for `prev-next`, or '' with a single page.
	 */
	public static function pagination(\WP_Query $query): string {
		list($arg, $page, $props) = $query->get('uniblocks_paging') ?: array('', 1, array('pagination' => 'none'));
		$total = 'none' === $props['pagination'] ? 0 : (int) ceil(max(0, $query->found_posts - $props['offset']) / max(1, $props['count']));
		if ($total < 2) return '';
		$url  = static fn(int $n) => add_query_arg($arg, $n);
		$html = 'numbers' === $props['pagination']
			? paginate_links(array('base' => str_replace('999999999', '%#%', $url(999999999)), 'format' => '', 'current' => $page, 'total' => $total))
			: ($page > 1 ? '<a class="prev page-numbers" href="' . esc_url($url($page - 1)) . '">' . esc_html__('Previous', 'uniblocks') . '</a>' : '') . ($page < $total ? '<a class="next page-numbers" href="' . esc_url($url($page + 1)) . '">' . esc_html__('Next', 'uniblocks') . '</a>' : '');
		return '<nav class="uniblocks-pagination" aria-label="' . esc_attr__('Posts pagination', 'uniblocks') . '">' . $html . '</nav>';
	}

	/**
	 * The shared post card (`.uniblocks-post-card`, styled by post-grid) of a post from `posts()`.
	 *
	 * @param \WP_Post $post Post.
	 * @param array    $show `image`, `meta`, `excerpt` (booleans), `excerptLength` (words), `readMore` (label, '' for none).
	 * @return string
	 */
	public static function card(\WP_Post $post, array $show): string {
		$link  = esc_url(get_permalink($post));
		$image = !empty($show['image']) && ($thumb = get_post_thumbnail_id($post)) ? Html::image(array('id' => $thumb, 'alt' => ''), 'medium_large', 'uniblocks-post-card__image') : '';
		$meta  = empty($show['meta']) ? '' : '<p class="uniblocks-post-card__meta"><time datetime="' . esc_attr(get_the_date('c', $post)) . '">' . esc_html(get_the_date('', $post)) . '</time></p>';
		$text  = empty($show['excerpt']) ? '' : '<p class="uniblocks-post-card__excerpt">' . esc_html(wp_trim_words(str_replace('<', ' <', $post->post_excerpt ?: excerpt_remove_blocks(strip_shortcodes($post->post_content))), max(1, (int) ($show['excerptLength'] ?? 20)))) . '</p>';
		$more  = '' === ($show['readMore'] ?? '') ? '' : '<a class="uniblocks-post-card__more" href="' . $link . '">' . esc_html($show['readMore']) . '</a>';
		return '<article class="uniblocks-post-card">' . ($image ? '<a href="' . $link . '" tabindex="-1" aria-hidden="true">' . $image . '</a>' : '') . '<h3 class="uniblocks-post-card__title"><a href="' . $link . '">' . esc_html(get_the_title($post)) . '</a></h3>' . $meta . $text . $more . '</article>';
	}
}
