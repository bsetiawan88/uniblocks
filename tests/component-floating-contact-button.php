<?php
/**
 * Floating contact button component tests: the definition, the default channels and their links, the address of each channel type, rejected values, the position, the assets and hostile input.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Assets;
use Uniblocks\Engine\Registry;
use Uniblocks\Engine\Renderer;

$render = static fn(array $raw = array(), string $attrs = '') => Renderer::render('floating-contact-button', $raw, $attrs);
$def    = Registry::get('floating-contact-button');
$bad    = '"><script>alert(1)</script>';
$esc    = '&quot;&gt;';
$html   = $render();
$calls  = (static function () use ($render) { $GLOBALS['uniblocks_calls'] = array(); $render(); return $GLOBALS['uniblocks_calls']; })();

$one = static fn(string $type, string $value, string $label = '') => $render(array('channels' => array(array('type' => $type, 'value' => $value, 'label' => $label))));
check('floating-contact-button: the definition loads with its properties in order', is_array($def) && array('channels', 'icon', 'label', 'position', 'accentColor') === array_keys($def['properties']) && array('phone', 'email', 'whatsapp', 'telegram', 'link') === array_keys($def['properties']['channels']['fields']['type']['options']) && 2 === count($def['properties']['channels']['default']) && 'interactive' === $def['category'] && array('gutenberg', 'elementor', 'beaver') === $def['builders'] && 1 === $def['schemaVersion']);
check('floating-contact-button defaults: a hidden list of the two channels and a named toggle that controls it', 1 === preg_match('/<ul class="uniblocks-floating-contact-button__list" id="(uniblocks-floating-contact-button-\d+)" hidden>.*aria-expanded="false" aria-controls="\1" aria-label="Contact us"/s', $html) && 2 === substr_count($html, '__link"') && false !== strpos($html, 'href="tel:+15555550123"') && false !== strpos($html, 'href="mailto:hello@example.com"') && false !== strpos($html, 'Call us</a>') && false !== strpos($html, 'Email us</a>') && false !== strpos($html, 'floating-contact-button--right'));
check('floating-contact-button: a phone number keeps its digits and plus sign, a WhatsApp number its digits, a Telegram name its word characters', false !== strpos($one('phone', '+1 (555) 000-1234'), 'href="tel:+15550001234"') && false !== strpos($one('whatsapp', '+62 812-3456'), 'href="https://wa.me/628123456"') && false !== strpos($one('telegram', '@bob_x'), 'href="https://t.me/bob_x"') && false !== strpos($one('telegram', 'bob'), 'href="https://t.me/bob"'));
check('floating-contact-button: an email must be valid, a link must be http, https, mailto or tel', false !== strpos($one('email', 'a@example.com'), 'mailto:a@example.com') && false !== strpos($one('link', 'https://example.test/'), 'href="https://example.test/"') && false !== strpos($one('link', 'tel:+1555'), 'href="tel:+1555"'));
check('floating-contact-button: a channel with an unusable value is dropped, and none left renders nothing', '' === $one('email', 'not-an-email') && '' === $one('phone', 'abc') && '' === $one('whatsapp', '-') && '' === $one('telegram', '@') && '' === $one('link', 'javascript:alert(1)') && '' === $one('link', 'data:text/html,x') && '' === $render(array('channels' => array())));
check('floating-contact-button: an empty label falls back to the name of the channel type', false !== strpos($one('whatsapp', '123'), 'WhatsApp</a>') && false !== strpos($one('telegram', 'bob'), 'Telegram</a>') && false !== strpos($one('phone', '123'), 'Phone</a>') && false !== strpos($one('link', 'https://example.test/'), 'Link</a>'));
check('floating-contact-button: the position, the toggle label and the toggle icon are printed', false !== ($left = $render(array('position' => 'left', 'label' => 'Talk', 'icon' => 'phone'))) && false !== strpos($left, '--left') && false !== strpos($left, 'aria-label="Talk"') && false !== strpos($render(array('position' => 'up')), '--right') && false !== strpos($render(array('label' => '')), 'aria-label="Contact us"'));
check('floating-contact-button: rendering enqueues the style and the script of the component', array('wp_enqueue_style' => array(array('uniblocks-floating-contact-button')), 'wp_enqueue_script' => array(array('uniblocks-floating-contact-button'))) === $calls && array('uniblocks-floating-contact-button') === Assets::handles('floating-contact-button', 'script'));
$evil = $render(array('channels' => array(array('type' => 'telegram', 'value' => '@bob"onclick="x', 'label' => $bad), array('type' => 'whatsapp', 'value' => $bad . '123', 'label' => $bad), array('type' => 'link', 'value' => 'https://example.test/' . $bad), array('type' => 'phone', 'value' => $bad . '+1')), 'label' => $bad, 'icon' => $bad, 'position' => $bad, 'accentColor' => $bad));
check('floating-contact-button hostile: the values are cut down to what their address accepts and the labels are escaped', false === stripos($evil, '<script') && false !== strpos($evil, $esc) && 0 === preg_match('/\son\w+="/', $evil) && 0 === substr_count($evil, '"') % 2 && false !== strpos($evil, 'href="https://t.me/bobonclickx"') && false !== strpos($evil, 'href="https://wa.me/123"') && false !== strpos($evil, 'href="tel:+1"'));
