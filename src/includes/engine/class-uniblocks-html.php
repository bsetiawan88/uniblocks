<?php
/**
 * Template helpers.
 *
 * Small builders for the markup every component template repeats: the root
 * attribute string, a link's attributes, an image tag, a gallery, the URL of a
 * media library file and the attributes of a library load button.
 *
 * @package Uniblocks
 */

namespace Uniblocks\Engine;

if (!defined('ABSPATH')) exit;

/**
 * Static HTML helpers.
 */
class Html {

	/**
	 * Separator of the attributes whose value is combined with an existing one.
	 *
	 * @var array
	 */
	private const GLUE = array(
		'class' => ' ',
		'style' => ';',
	);

	/**
	 * Page addresses of the only two accepted video hosts. A pattern starts at the scheme, names its hosts in full and
	 * captures nothing but the video id (for Vimeo also the hash of an unlisted video), so no other part of the address is ever printed.
	 *
	 * @var array
	 */
	private const VIDEO_PAGES = array(
		'youtube' => '#^https?://(?:(?:www\.|m\.)?youtube\.com/(?:watch\?(?:[^\#]*&)?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})(?:[?&\#/]|$)#Di',
		'vimeo'   => '#^https?://(?:(?:www\.)?vimeo\.com|player\.vimeo\.com/video)/(\d+)(?:/([\da-f]+))?/?(?:[?\#]|$)#Di',
	);

	/**
	 * Player addresses of those hosts.
	 *
	 * @var array
	 */
	private const VIDEO_HOSTS = array(
		'youtube' => 'https://www.youtube-nocookie.com/embed/',
		'vimeo'   => 'https://player.vimeo.com/video/',
	);

	/**
	 * Merge extra attributes into a root attribute string.
	 *
	 * @param string $attrs Escaped, double-quoted attribute string, as templates receive it in `$attrs`.
	 * @param array  $extra Attributes as [name => value]: `true` adds a bare attribute; `false`, `null` and '' add nothing. Names are template code and printed as written; values are escaped. An attribute that is already there keeps one place: `class` and `style` are joined, any other takes the new value.
	 * @return string
	 */
	public static function attrs(string $attrs, array $extra): string {
		foreach ($extra as $name => $value) {
			if (false === $value || null === $value || '' === $value) continue;
			$bare  = true === $value;
			$value = $bare ? '' : esc_attr($value);
			$glue  = $bare ? '' : (self::GLUE[$name] ?? '');
			$count = 0;
			if ($glue) $attrs = preg_replace_callback('/(^|\s)' . $name . '="([^"]*)"/', static fn($match) => $match[1] . $name . '="' . ltrim(rtrim($match[2], $glue . ' ') . $glue . $value, $glue) . '"', $attrs, 1, $count);
			if (!$count && !$bare) $attrs = preg_replace_callback('/(^|\s)' . preg_quote($name, '/') . '="[^"]*"/', static fn($match) => $match[1] . $name . '="' . $value . '"', $attrs, 1, $count);
			if (!$count) $attrs .= ' ' . $name . ($bare ? '' : '="' . $value . '"');
		}
		return ltrim($attrs);
	}

	/**
	 * Attributes of a link, to print right after the tag name.
	 *
	 * @param array $link Normalized link: `url`, `newTab`, `nofollow`.
	 * @return string ` href="…"` with its `target` and `rel`, or '' without a URL.
	 */
	public static function link(array $link): string {
		$url = esc_url($link['url'] ?? '');
		$tab = !empty($link['newTab']);
		return '' === $url ? '' : ' ' . self::attrs('href="' . $url . '"', array('target' => $tab ? '_blank' : '', 'rel' => trim(($tab ? 'noopener' : '') . (empty($link['nofollow']) ? '' : ' nofollow'))));
	}

	/**
	 * Image tag.
	 *
	 * @param array  $image Normalized image: `id`, `url`, `alt`.
	 * @param string $size  Image size of a media library image.
	 * @param string $class CSS class of the tag.
	 * @return string The media library markup when the id resolves, else an `<img>` of the URL, else ''.
	 */
	public static function image(array $image, string $size = 'large', string $class = ''): string {
		$alt  = (string) ($image['alt'] ?? '');
		$url  = esc_url($image['url'] ?? '');
		$html = empty($image['id']) ? '' : wp_get_attachment_image((int) $image['id'], $size, false, array_filter(array('class' => $class, 'alt' => $alt), 'strlen'));
		return $html || '' === $url ? $html : '<img ' . self::attrs('src="' . $url . '" alt="' . esc_attr($alt) . '"', array('class' => $class, 'loading' => 'lazy')) . '>';
	}

	/**
	 * URL of a media library file, escaped for an attribute.
	 *
	 * @param array $media Normalized media or image: `id`, `url`.
	 * @return string The current URL of the file when the id resolves (the full size of an image), else the stored URL, else ''.
	 */
	public static function media_url(array $media): string {
		return esc_url((empty($media['id']) ? '' : wp_get_attachment_url((int) $media['id'])) ?: ($media['url'] ?? ''));
	}

	/**
	 * Gallery markup: every image in a link the lightbox helper opens (the component names `lightbox` in `helpers`).
	 *
	 * @param array  $images Normalized gallery: a list of images (`id`, `url`, `alt`).
	 * @param string $group  Lightbox group; its previous and next buttons walk the images of the group on the page.
	 * @param string $size   Image size of a media library image.
	 * @param string $class  CSS class of each link.
	 * @return string One link per image that has a tag and an address, or ''.
	 */
	public static function gallery(array $images, string $group = 'gallery', string $size = 'large', string $class = ''): string {
		$html = '';
		foreach ($images as $image) if (($tag = self::image($image, $size)) && ($url = self::media_url($image))) $html .= '<a ' . self::attrs('href="' . $url . '"', array('class' => $class, 'data-uniblocks-lightbox' => $group ?: 'gallery', 'data-uniblocks-caption' => $image['alt'] ?? '')) . '>' . $tag . '</a>';
		return $html;
	}

	/**
	 * Attributes of a button that loads a third-party library (`Assets::LIBRARIES`) after a click, to print right after the tag name.
	 *
	 * @param string $name Library name.
	 * @return string ` data-uniblocks-library="…" data-uniblocks-src="…"`, or '' for a library that is not registered.
	 */
	public static function library(string $name): string {
		$url = Assets::library_url($name);
		return '' === $url ? '' : ' ' . self::attrs('', array('data-uniblocks-library' => $name, 'data-uniblocks-src' => esc_url($url)));
	}

	/**
	 * Video of a YouTube or Vimeo page address.
	 *
	 * @param string $url Page address.
	 * @return string `<provider>:<video id>` (Vimeo: with `:<hash>` for an unlisted video), or '' for any other address.
	 */
	public static function video(string $url): string {
		foreach (self::VIDEO_PAGES as $provider => $page) if (preg_match($page, $url, $match)) return $provider . ':' . implode(':', array_slice($match, 1));
		return '';
	}

	/**
	 * Player address of a video, to be requested only after a click.
	 *
	 * @param string $video Result of `video()`.
	 * @return string The autoplay address on the host of the provider, or '' for an unknown provider. Not escaped: ids hold only [\w-] and hex digits.
	 */
	public static function video_src(string $video): string {
		[$provider, $id, $hash] = array_pad(explode(':', $video), 3, '');
		return isset(self::VIDEO_HOSTS[$provider]) && '' !== $id ? self::VIDEO_HOSTS[$provider] . $id . '?autoplay=1' . ('' === $hash ? '' : '&h=' . $hash) : '';
	}

	/**
	 * Rows and cells of pasted CSV text, for Data table and Chart.
	 *
	 * @param string $csv  CSV text, one row per line.
	 * @param int    $rows Most rows kept.
	 * @return array[] Rows of trimmed cells, blank lines dropped, at most 50 cells a row.
	 */
	public static function csv(string $csv, int $rows = 500): array {
		$list = array();
		foreach (array_slice(preg_split('/\R/', trim($csv)), 0, $rows) as $line) if ('' !== trim($line)) $list[] = array_map('trim', array_slice(str_getcsv($line, ',', '"', ''), 0, 50));
		return $list;
	}
}
