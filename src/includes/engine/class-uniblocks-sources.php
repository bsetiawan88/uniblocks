<?php
/**
 * Site objects a `pick` property chooses from.
 *
 * Option lists are read through WordPress's own APIs, bounded and cached per
 * request; builders ask for them only while they build their controls.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static option sources of the `pick` type.
 */
class Sources {

	/**
	 * Shape of one value per source: a positive id, a key, or `plugin:id` for a form.
	 *
	 * @var string[]
	 */
	const FROM = array(
		'menus'      => '/^[1-9]\d{0,17}$/D',
		'sidebars'   => '/^[\w-]{1,200}$/D',
		'post-types' => '/^[\w-]{1,200}$/D',
		'taxonomies' => '/^[\w-]{1,200}$/D',
		'terms'      => '/^[1-9]\d{0,17}$/D',
		'forms'      => '/^[a-z][a-z0-9-]*:[1-9]\d{0,17}$/D',
	);

	/**
	 * Sources whose values are ids (ints); the others are strings.
	 *
	 * @var string[]
	 */
	const IDS = array('menus', 'terms');

	/**
	 * Most options a list holds (terms and forms).
	 *
	 * @var int
	 */
	const LIMIT = 500;

	/**
	 * Request cache of the option lists keyed by source.
	 *
	 * @var array
	 */
	private static array $cache = array();

	/**
	 * Options of a source.
	 *
	 * @param string $from Source name, a key of `FROM`.
	 * @return array Label by value; empty for an unknown source.
	 */
	public static function options(string $from): array {
		return self::$cache[$from] ??= match ($from) {
			'menus'      => array_column(array_map(static fn($menu) => array($menu->term_id, $menu->name), wp_get_nav_menus()), 1, 0),
			'sidebars'   => array_map(static fn($sidebar) => $sidebar['name'] ?? $sidebar['id'], $GLOBALS['wp_registered_sidebars'] ?? array()),
			'post-types' => array_diff_key(array_map(static fn($type) => $type->labels->singular_name ?? $type->label, get_post_types(array('public' => true), 'objects')), array('attachment' => 1)),
			'taxonomies' => array_map(static fn($taxonomy) => $taxonomy->label, get_taxonomies(array('public' => true), 'objects')),
			'terms'      => self::terms(),
			'forms'      => self::forms(),
			default      => array(),
		};
	}

	/**
	 * The most used terms of the public taxonomies, labelled "Taxonomy: Term".
	 *
	 * @return array
	 */
	private static function terms(): array {
		$taxonomies = self::options('taxonomies');
		$terms      = $taxonomies ? get_terms(array('taxonomy' => array_keys($taxonomies), 'number' => self::LIMIT, 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => false)) : array();
		return is_array($terms) ? array_column(array_map(static fn($term) => array($term->term_id, $taxonomies[$term->taxonomy] . ': ' . $term->name), $terms), 1, 0) : array();
	}

	/**
	 * Forms of the active form plugins (Contact Form 7, WPForms, Fluent Forms, Gravity Forms), valued `plugin:id`.
	 *
	 * @return array
	 */
	private static function forms(): array {
		global $wpdb;
		$posts  = static fn(string $type) => get_posts(array('post_type' => $type, 'post_status' => 'publish', 'numberposts' => self::LIMIT, 'orderby' => 'title', 'order' => 'ASC'));
		$groups = array(
			'cf7'          => array('Contact Form 7', class_exists('WPCF7', false) ? array_map(static fn($post) => array($post->ID, $post->post_title), $posts('wpcf7_contact_form')) : array()),
			'wpforms'      => array('WPForms', function_exists('wpforms') ? array_map(static fn($post) => array($post->ID, $post->post_title), $posts('wpforms')) : array()),
			'fluentform'   => array('Fluent Forms', defined('FLUENTFORM') ? array_map(static fn($row) => array($row->id, $row->title), (array) $wpdb->get_results($wpdb->prepare("SELECT id, title FROM {$wpdb->prefix}fluentform_forms ORDER BY id DESC LIMIT %d", self::LIMIT))) : array()),
			'gravityforms' => array('Gravity Forms', class_exists('GFAPI', false) ? array_map(static fn($form) => array($form['id'], $form['title']), (array) \GFAPI::get_forms()) : array()),
		);
		$options = array();
		foreach ($groups as $plugin => list($name, $forms)) foreach ($forms as list($id, $title)) $options["$plugin:$id"] = "$name: $title";
		return $options;
	}
}
