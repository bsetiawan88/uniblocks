<?php
/**
 * Plugin Name: Uniblocks
 * Description: Builder components for Gutenberg, Elementor and Beaver Builder.
 * Version: 0.1.0
 * Author: Uniblocks
 * Text Domain: uniblocks
 * Requires at least: 6.6
 * Requires PHP: 8.0
 *
 * @package Uniblocks
 */

if (!defined('ABSPATH')) exit;

if (version_compare(PHP_VERSION, '8.0', '<')) {
	add_action('admin_notices', function () {
		echo '<div class="notice notice-error"><p>' . esc_html__('Uniblocks requires PHP 8.0 or higher. Please upgrade PHP to use this plugin.', 'uniblocks') . '</p></div>';
	});
	return;
}

if (!defined('UNIBLOCKS_VERSION')) define('UNIBLOCKS_VERSION', '0.1.0');
if (!defined('UNIBLOCKS_FILE')) define('UNIBLOCKS_FILE', __FILE__);
if (!defined('UNIBLOCKS_PATH')) define('UNIBLOCKS_PATH', plugin_dir_path(__FILE__));
if (!defined('UNIBLOCKS_URL')) define('UNIBLOCKS_URL', plugin_dir_url(__FILE__));

$uniblocks_autoload = UNIBLOCKS_PATH . 'vendor/autoload.php';
if (!file_exists($uniblocks_autoload)) $uniblocks_autoload = dirname(rtrim(UNIBLOCKS_PATH, '/\\')) . '/vendor/autoload.php';
require_once $uniblocks_autoload;

/**
 * Bootstrap Uniblocks.
 *
 * @return \Uniblocks\Plugin
 */
function uniblocks() {
	return \Uniblocks\Plugin::instance();
}

uniblocks();
