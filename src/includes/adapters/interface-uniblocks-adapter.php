<?php
/**
 * Adapter contract.
 *
 * One adapter per page builder: it registers the native element of every
 * component enabled for it and renders through the engine.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Adapters;

if (!defined('ABSPATH')) exit;

/**
 * Page builder adapter.
 */
interface Adapter {

	/**
	 * Builder slug, as used in a definition's `builders` list.
	 *
	 * @return string
	 */
	public static function slug(): string;

	/**
	 * Whether the builder is present and at a supported version.
	 *
	 * @return bool
	 */
	public static function is_available(): bool;

	/**
	 * Register the adapter's hooks. Only called when available.
	 *
	 * @return void
	 */
	public static function init(): void;

	/**
	 * Why the adapter is unavailable although its builder is present.
	 *
	 * @return string Plain text, or '' when there is nothing to report.
	 */
	public static function notice(): string;

	/**
	 * Whether the request renders the builder's editor preview (its canvas or live render), never a published page.
	 *
	 * @return bool
	 */
	public static function is_preview(): bool;

	/**
	 * Whether the post is built with this builder, from its post meta only.
	 *
	 * @param int $post_id Post.
	 * @return bool
	 */
	public static function owns(int $post_id): bool;

	/**
	 * Read a post as page sections.
	 *
	 * @param int $post_id Post to read.
	 * @return array ['version' => sha1 of the stored layout, 'blocked' => '' or why it cannot be written, 'sections' => sections with ids and raw elements].
	 */
	public static function read(int $post_id): array;

	/**
	 * Write a page layout into a post, in the builder's own storage.
	 *
	 * @param int    $post_id  Post to write.
	 * @param array  $sections Normalized sections from Layouts::sections(); ids and raw references resolve against the stored page.
	 * @param string $chrome   `none` puts a new page on the builder's canvas (no theme header, footer or title), `theme` keeps the page template.
	 * @return string Edit URL of the post in this builder, or '' when it could not be written.
	 */
	public static function layout(int $post_id, array $sections, string $chrome = 'theme'): string;

	/**
	 * Sections in the builder's own storage format, to insert into the page open in its editor. Pure: nothing is saved,
	 * every node is new (no ids resolve against a stored page) and the page's chrome is left alone.
	 *
	 * @param array $sections Normalized sections from Layouts::sections().
	 * @return array The builder's nodes, blocks or elements.
	 */
	public static function fragment(array $sections): array;
}
