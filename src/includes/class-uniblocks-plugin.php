<?php
/**
 * Main plugin class.
 *
 * Bootstraps the component engine and the layout REST routes.
 *
 * @package Uniblocks
 */

namespace Uniblocks;

if (!defined('ABSPATH')) exit;

/**
 * Plugin singleton instance.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var \Uniblocks\Plugin|null
	 */
	protected static $instance = null;

	/**
	 * Retrieve the singleton instance.
	 *
	 * @return \Uniblocks\Plugin
	 */
	public static function instance(): \Uniblocks\Plugin {
		if (null === static::$instance) static::$instance = new static();
		return static::$instance;
	}

	/**
	 * Constructor.
	 *
	 * Starts the component engine and the layout REST routes.
	 */
	protected function __construct() {
		\Uniblocks\Engine\Engine::boot();
		\Uniblocks\Api\Layout_Rest::init();
		add_action('init', array(__CLASS__, 'init'), 0);
	}

	/**
	 * WordPress init hook.
	 *
	 * Loads the plugin text domain for localisation.
	 *
	 * @return void
	 */
	public static function init() {
		load_plugin_textdomain(
			'uniblocks',
			false,
			dirname(plugin_basename(UNIBLOCKS_FILE)) . '/languages'
		);
	}
}
