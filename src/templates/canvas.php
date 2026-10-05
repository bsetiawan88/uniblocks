<?php
/**
 * Canvas page template of a classic theme: the page content only, without the theme's header, footer and title.
 *
 * Loaded by Canvas::template() (filter `template_include`) for a page whose `_wp_page_template` is `Canvas::SLUG`.
 *
 * @package Uniblocks
 */

if (!defined('ABSPATH')) exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); ?>
	<main><?php while (have_posts()) { the_post(); the_content(); } ?></main>
	<?php wp_footer(); ?>
</body>
</html>
