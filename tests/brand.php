<?php
/**
 * Brand strings: the name the plugin shows and the slug of its builder category.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Brand;

check('brand: the visible name is the full plugin name', 'Uniblocks' === Brand::NAME);
check('brand: the short name is Block', 'Block' === Brand::SHORT);
check('brand: the builder category keeps its slug, saved layouts depend on it', 'uniblocks' === Brand::SLUG);
check('brand: the plugin header shows the visible name', 1 === preg_match('/^ \* Plugin Name: Uniblocks$/m', (string) file_get_contents(UNIBLOCKS_PATH . 'uniblocks.php')));
