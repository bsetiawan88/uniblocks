<?php
/**
 * Layout images as media library attachments, imported once.
 *
 * A layout names its images as plugin paths (`assets/layouts/…`) or as assets of the remote pack (absolute
 * https URLs, Layouts::asset_url()); builders store images as attachments. The first use writes the file
 * into the uploads folder and inserts its attachment; an option keeps the attachment id per path, another
 * per pack URL. A pack asset is requested through the WordPress HTTP API; what cannot be imported stays its URL.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static layout image importer.
 */
class Attachments {

	/**
	 * Option of the imported attachment ids keyed by plugin path.
	 *
	 * @var string
	 */
	const OPTION = 'uniblocks_layout_assets';

	/**
	 * Option of the imported attachment ids of pack assets, keyed by the sha256 of their URL.
	 *
	 * @var string
	 */
	const REMOTE = 'uniblocks_remote_assets';

	/**
	 * Prefix of the transient that keeps a pack asset from being requested again for an hour after a failure, followed by
	 * the sha256 of its URL.
	 *
	 * @var string
	 */
	const FAILURE = 'uniblocks_remote_failed_';

	/**
	 * Largest pack asset imported, in bytes.
	 *
	 * @var int
	 */
	const LIMIT = 8 * MB_IN_BYTES;

	/**
	 * A layout image as its attachment, imported the first time (again when the attachment was deleted): a plugin image
	 * by its path, an asset of the remote pack by its URL.
	 *
	 * @param string $path   Path relative to the plugin folder, matching Layouts::ASSET, or a pack URL (Layouts::asset_url()).
	 * @param bool   $import Import the file when it is not in the media library yet; a pack asset is requested then.
	 * @return array ['id' => attachment id, 'url' => its URL], ['id' => 0, 'url' => the pack URL] when not imported, or ['id' => 0, 'url' => plugin URL] for any other path.
	 */
	public static function asset(string $path, bool $import = true): array {
		if (!preg_match(Layouts::ASSET, $path)) return Layouts::asset_url($path) ? ($import ? self::remote($path) : array('id' => 0, 'url' => $path)) : array('id' => 0, 'url' => UNIBLOCKS_URL . $path);
		$map = (array) get_option(self::OPTION, array());
		$id  = (int) ($map[$path] ?? 0);
		if ($id && ($url = (string) wp_get_attachment_url($id))) return array('id' => $id, 'url' => $url);
		$id = $import && is_file(UNIBLOCKS_PATH . $path) ? self::import($path) : 0;
		if (!$id) return array('id' => 0, 'url' => UNIBLOCKS_URL . $path);
		update_option(self::OPTION, array($path => $id) + $map, false);
		return array('id' => $id, 'url' => (string) wp_get_attachment_url($id));
	}

	/**
	 * An asset of the remote pack as its media library attachment, imported the first time: requested once through the
	 * WordPress HTTP API (10 s, at most LIMIT bytes) and cached by the hash of its URL. Never throws: what is not a pack URL,
	 * cannot be requested or cannot be stored comes back as its URL with id 0, and a failure is kept for an hour so a dead
	 * host is not asked again on every request.
	 *
	 * @param string $url Pack URL (Layouts::asset_url()).
	 * @return array ['id' => attachment id, 'url' => its URL], or ['id' => 0, 'url' => $url].
	 */
	public static function remote(string $url): array {
		$fallback = array('id' => 0, 'url' => $url);
		if (!Layouts::asset_url($url)) return $fallback;
		$key = hash('sha256', $url);
		$map = (array) get_option(self::REMOTE, array());
		if (($id = (int) ($map[$key] ?? 0)) && ($local = (string) wp_get_attachment_url($id))) return array('id' => $id, 'url' => $local);
		if (get_transient(self::FAILURE . $key)) return $fallback;
		$response = wp_safe_remote_get($url, array('timeout' => 10));
		$bytes    = is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response) ? '' : (string) wp_remote_retrieve_body($response);
		if ('' === $bytes || strlen($bytes) > self::LIMIT || !($id = self::store(basename($url), $bytes))) {
			set_transient(self::FAILURE . $key, 1, HOUR_IN_SECONDS);
			return $fallback;
		}
		update_option(self::REMOTE, array($key => $id) + $map, false);
		return array('id' => $id, 'url' => (string) wp_get_attachment_url($id));
	}

	/**
	 * Read a plugin image and store it as a new attachment.
	 *
	 * @param string $path Path relative to the plugin folder.
	 * @return int Attachment id, or 0 on failure.
	 */
	private static function import(string $path): int {
		return false === ($bytes = file_get_contents(UNIBLOCKS_PATH . $path)) ? 0 : self::store(basename($path), $bytes);
	}

	/**
	 * Write image bytes into the uploads folder and insert their attachment with metadata.
	 * The file is the plugin's own or an asset of our pack, so the upload type checks (which refuse SVG) do not apply.
	 *
	 * @param string $file_name File name in the uploads folder; its extension names the type.
	 * @param string $bytes     File content.
	 * @return int Attachment id, or 0 on failure.
	 */
	private static function store(string $file_name, string $bytes): int {
		if (!function_exists('wp_generate_attachment_metadata')) require_once ABSPATH . 'wp-admin/includes/image.php';
		$upload = wp_upload_dir();
		if (!empty($upload['error'])) return 0;
		$file = $upload['path'] . '/' . wp_unique_filename($upload['path'], $file_name);
		if (false === file_put_contents($file, $bytes)) return 0;
		$id = wp_insert_attachment(array('post_mime_type' => (string) wp_check_filetype($file, array('svg' => 'image/svg+xml') + wp_get_mime_types())['type'], 'post_title' => pathinfo($file_name, PATHINFO_FILENAME), 'post_status' => 'inherit'), $file, 0, true);
		if (is_wp_error($id) || !$id) {
			wp_delete_file($file);
			return 0;
		}
		wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $file));
		return (int) $id;
	}
}
