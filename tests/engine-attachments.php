<?php
/**
 * Attachments: a plugin image and an asset of the remote pack become media library attachments once each. A pack asset is only
 * requested from a host the catalog base or the asset hosts allow, through the WordPress HTTP API (answered here by the
 * `pre_http_request` filter), never again within an hour after a failure; what cannot be imported falls back to its URL.
 *
 * @package Uniblocks
 */

require_once __DIR__ . '/stand-ins/attachments.php';
require_once __DIR__ . '/stand-ins/http.php';
use Uniblocks\Engine\Attachments;

$options    = $GLOBALS['uniblocks_options'];
$hooks      = $GLOBALS['uniblocks_hooks'];
$transients = $GLOBALS['uniblocks_transients'] ?? array();
$attachment = static fn(int $id): array => $GLOBALS['uniblocks_attachments'][$id];
$uploads    = static fn(): int => count($GLOBALS['uniblocks_attachments'] ?? array());
$requests   = static fn(): int => count($GLOBALS['uniblocks_calls']['wp_safe_remote_get'] ?? array());
$failure    = static fn(string $url): string => Attachments::FAILURE . hash('sha256', $url);
$fallback   = static fn(array $urls): array => array_map(static fn(string $url): array => array('id' => 0, 'url' => $url), $urls);

// A plugin image: its bytes are written to the uploads folder and its attachment inserted once; it is found by its path afterwards.
$GLOBALS['uniblocks_options'][Attachments::OPTION] = array();
$GLOBALS['uniblocks_attachment_url']               = 'https://example.test/uploads/hero.svg';
$plugin = 'assets/layouts/zz-test/hero.svg';
$before = $uploads();
$asset  = Attachments::asset($plugin);
check('attachments: a plugin image is imported once as an image/svg+xml attachment holding the plugin file, then found by its path', $before + 1 === $uploads() && 0 < $asset['id'] && array('id' => $asset['id'], 'url' => 'https://example.test/uploads/hero.svg') === $asset && 'image/svg+xml' === $attachment($asset['id'])['data']['post_mime_type'] && 'hero' === $attachment($asset['id'])['data']['post_title'] && 'inherit' === $attachment($asset['id'])['data']['post_status'] && wp_upload_dir()['path'] . '/hero.svg' === $attachment($asset['id'])['file'] && file_get_contents($attachment($asset['id'])['file']) === file_get_contents(UNIBLOCKS_PATH . $plugin) && array($plugin => $asset['id']) === get_option(Attachments::OPTION) && $asset === Attachments::asset($plugin) && $before + 1 === $uploads());
$GLOBALS['uniblocks_attachment_url'] = '';
$again                                 = Attachments::asset($plugin);
check('attachments: a plugin image whose attachment is gone is imported again', $asset['id'] !== $again['id'] && 0 < $again['id'] && $before + 2 === $uploads() && array($plugin => $again['id']) === get_option(Attachments::OPTION));

// Pack assets: an https URL of the remote pack that Layouts::asset_url() accepts, requested once through wp_safe_remote_get.
$base = 'https://pack.test/t2/';
$pack = static fn(string $char, string $ext): string => $base . 'assets/ab/' . str_repeat($char, 40) . '.' . $ext;
$code = 200;
$body = "\x89PNG\r\n\x1a\n" . str_repeat("\0", 32);
$serve = static function ($preempt, $args, $url) use (&$code, &$body) { return array('response' => array('code' => $code, 'message' => 'OK'), 'body' => $body); };
$GLOBALS['uniblocks_hooks']              = $hooks + array('uniblocks_catalog_base' => array(10 => array(static fn() => $base)), 'pre_http_request' => array(10 => array($serve)));
$GLOBALS['uniblocks_attachment_url']     = 'https://example.test/uploads/pack.png';
$GLOBALS['uniblocks_options'][Attachments::REMOTE] = array();
$url    = $pack('c', 'png');
$before = $uploads();
$asked  = $requests();
$asset  = Attachments::remote($url);
check('attachments: a pack asset is requested once with a 10 s timeout and inserted as an image/png attachment named by its hash', $asked + 1 === $requests() && array($url, array('timeout' => 10)) === $GLOBALS['uniblocks_calls']['wp_safe_remote_get'][$asked] && $before + 1 === $uploads() && array('id' => $asset['id'], 'url' => 'https://example.test/uploads/pack.png') === $asset && 'image/png' === $attachment($asset['id'])['data']['post_mime_type'] && str_repeat('c', 40) === $attachment($asset['id'])['data']['post_title'] && $body === file_get_contents($attachment($asset['id'])['file']) && array(hash('sha256', $url) => $asset['id']) === get_option(Attachments::REMOTE));
check('attachments: a second call returns the same attachment without another request', $asset === Attachments::remote($url) && $asked + 1 === $requests() && $before + 1 === $uploads());
$GLOBALS['uniblocks_attachment_url'] = '';
$again                                 = Attachments::remote($url);
$GLOBALS['uniblocks_attachment_url'] = 'https://example.test/uploads/pack.png';
check('attachments: a pack asset whose attachment is gone is requested and inserted again', $asset['id'] !== $again['id'] && 0 < $again['id'] && $asked + 2 === $requests() && $before + 2 === $uploads() && array(hash('sha256', $url) => $again['id']) === get_option(Attachments::REMOTE));

// Failures: the URL comes back with id 0, nothing is inserted, and the asset is left alone for an hour.
$code     = 404;
$missing  = $pack('d', 'png');
$before   = $uploads();
$asked    = $requests();
$not_here = $fallback(array($missing))[0];
check('attachments: a 404 returns the URL with id 0, inserts nothing and records the failure for an hour', $not_here === Attachments::remote($missing) && $asked + 1 === $requests() && $before === $uploads() && 1 === get_transient($failure($missing)) && array($failure($missing), 1, HOUR_IN_SECONDS) === end($GLOBALS['uniblocks_calls']['set_transient']) && !array_key_exists(hash('sha256', $missing), get_option(Attachments::REMOTE)));
check('attachments: a failed asset is not requested again within the hour', $not_here === Attachments::remote($missing) && $asked + 1 === $requests());
delete_transient($failure($missing));
$code = 200;
check('attachments: once the hour is over the asset is requested again and imported', 0 < Attachments::remote($missing)['id'] && $asked + 2 === $requests() && $before + 1 === $uploads());
$before   = $uploads();
$asked    = $requests();
$code     = 500;
$body     = "\x89PNG\r\n\x1a\n";
$broken   = array($pack('3', 'png'));
$results  = array(Attachments::remote(end($broken)));
$code     = 200;
$body     = '';
$broken[] = $pack('4', 'png');
$results[] = Attachments::remote(end($broken));
$body     = str_repeat('x', Attachments::LIMIT + 1);
$broken[] = $pack('5', 'png');
$results[] = Attachments::remote(end($broken));
$GLOBALS['uniblocks_hooks']['pre_http_request'] = array();
$broken[] = $pack('6', 'png');
$results[] = Attachments::remote(end($broken));
check('attachments: an error status, an empty body, a body over 8 MB and a failed transport each return the URL with id 0, insert nothing and record the failure', $fallback($broken) === $results && $asked + 4 === $requests() && $before === $uploads() && array_fill(0, 4, 1) === array_values(array_map('get_transient', array_map($failure, $broken))));

// Hosts: only a pack URL of an allowed host is ever requested; the base and the asset hosts of the layout rules decide.
$GLOBALS['uniblocks_hooks']['pre_http_request'] = array(10 => array($serve));
$before  = $uploads();
$asked   = $requests();
$foreign = array('https://evil.test/t2/assets/ab/' . str_repeat('7', 40) . '.png', 'http://pack.test/t2/assets/ab/' . str_repeat('7', 40) . '.png', 'https://pack.test/t2/assets/ab/' . str_repeat('7', 39) . '.png', 'https://pack.test/t2/assets/ab/' . str_repeat('7', 40) . '.php', 'not a url', '');
check('attachments: what is not a pack URL of an allowed host is never requested, records no failure and comes back as it was', $fallback($foreign) === array_map(array(Attachments::class, 'remote'), $foreign) && $asked === $requests() && $before === $uploads() && array() === array_filter(array_map($failure, $foreign), 'get_transient'));
$GLOBALS['uniblocks_hooks']['uniblocks_asset_hosts'] = array(10 => array(static fn() => array('CDN.test', '')));
$body   = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><circle cx="5" cy="5" r="4"/></svg>';
$svg    = 'https://cdn.test/t2/assets/0f/' . str_repeat('e', 40) . '.svg';
$asset  = Attachments::remote($svg);
check('attachments: a host named by the filter uniblocks_asset_hosts serves a pack asset, an SVG body included (image/svg+xml)', $asked + 1 === $requests() && 'image/svg+xml' === $attachment($asset['id'])['data']['post_mime_type'] && str_repeat('e', 40) . '.svg' === basename($attachment($asset['id'])['file']) && $body === file_get_contents($attachment($asset['id'])['file']));
$asked  = $requests();
$quiet = $pack('8', 'png');
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => ''));
check('attachments: without a catalog base nothing is requested, even a URL shaped like a pack asset, and no failure is recorded', $fallback(array($quiet)) === array_map(array(Attachments::class, 'remote'), array($quiet)) && $asked === $requests() && false === get_transient($failure($quiet)));

// asset() is the one entry point of a layout image: a pack URL is imported when importing and kept as it is otherwise.
$GLOBALS['uniblocks_hooks']['uniblocks_catalog_base'] = array(10 => array(static fn() => $base));
$kept   = $pack('a', 'webp');
$before = $uploads();
$asked  = $requests();
check('attachments: asset() keeps a pack URL as it is with id 0 when not importing and imports it when importing', $fallback(array($kept)) === array_map(static fn(string $url): array => Attachments::asset($url, false), array($kept)) && $asked === $requests() && $before === $uploads() && 0 < Attachments::asset($kept, true)['id'] && $asked + 1 === $requests() && $before + 1 === $uploads() && array('id' => 0, 'url' => UNIBLOCKS_URL . 'assets/layouts/zz-missing.webp') === Attachments::asset('assets/layouts/zz-missing.webp', false));

$GLOBALS['uniblocks_options']        = $options;
$GLOBALS['uniblocks_hooks']          = $hooks;
$GLOBALS['uniblocks_transients']     = $transients;
$GLOBALS['uniblocks_attachment_url'] = '';
