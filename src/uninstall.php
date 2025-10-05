<?php
/**
 * Uninstall handler: removes the plugin's stored options.
 *
 * @package Uniblocks
 */

if (!defined('WP_UNINSTALL_PLUGIN')) exit;

foreach (array('uniblocks_settings', 'uniblocks_version') as $option) delete_option($option);
