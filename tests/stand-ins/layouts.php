<?php
/**
 * Shipped layouts for a test: the plugin ships none, so a test hands Layouts::all() its own and restores the files with null.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Layouts;

if (!function_exists('uniblocks_shipped')) {
	function uniblocks_shipped(?array $layouts): void {
		\Closure::bind(static function () use ($layouts) { self::$layouts = null === $layouts ? null : array_map(static fn($layout) => $layout + array('components' => self::names($layout)), $layouts); }, null, Layouts::class)();
	}
}
