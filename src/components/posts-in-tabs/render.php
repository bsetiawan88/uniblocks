<?php
/**
 * Posts in tabs template.
 *
 * @var array  $props     Normalized props.
 * @var string $attrs     Escaped attribute string for the root element.
 * @var array  $component Component definition.
 *
 * @package Uniblocks
 */

use Uniblocks\Engine\Engine;
use Uniblocks\Engine\Html;
use Uniblocks\Engine\Query;
use Uniblocks\Engine\Sources;

if (!defined('ABSPATH')) exit;

// Tabs markup contract (the Tabs component's script and style run it): one tab for each picked term of a public taxonomy, printed only if it has posts.
$id     = wp_unique_id('uniblocks-tabs-');
$show   = array('image' => $props['showImage'], 'meta' => $props['showMeta'], 'excerpt' => $props['showExcerpt'], 'excerptLength' => 20, 'readMore' => '');
$panels = array();
foreach ($props['terms'] as $term_id) {
	$term = get_term($term_id);
	if (!($term instanceof WP_Term) || !isset(Sources::options('taxonomies')[$term->taxonomy])) continue;
	$posts = Query::posts(array('terms' => array($term->term_id)) + $props)->posts;
	if ($posts) $panels[] = array($term->name, '<div class="uniblocks-post-grid__grid">' . implode('', array_map(static fn($post) => Query::card($post, $show), $posts)) . '</div>');
}
if (!$panels) return Engine::preview() ? print '<p class="uniblocks-placeholder">' . esc_html__('Pick terms that have posts to show tabs.', 'uniblocks') . '</p>' : null;
?>
<div <?php echo Html::attrs($attrs, array('class' => 'uniblocks-tabs uniblocks-tabs--horizontal' . (Engine::preview() ? ' is-preview' : ''))); ?>>
	<div class="uniblocks-tabs__list" role="tablist" aria-orientation="horizontal">
<?php foreach ($panels as $index => $panel) : ?>
		<button class="uniblocks-tabs__tab" type="button" role="tab" id="<?php echo esc_attr("$id-tab-$index"); ?>" aria-controls="<?php echo esc_attr("$id-panel-$index"); ?>" aria-selected="<?php echo $index ? 'false' : 'true'; ?>"<?php if ($index) echo ' tabindex="-1"'; ?>><?php echo esc_html($panel[0]); ?></button>
<?php endforeach; ?>
	</div>
<?php foreach ($panels as $index => $panel) : ?>
	<div class="uniblocks-tabs__panel" role="tabpanel" id="<?php echo esc_attr("$id-panel-$index"); ?>" aria-labelledby="<?php echo esc_attr("$id-tab-$index"); ?>" tabindex="0"<?php if ($index) echo ' hidden'; ?>><?php echo $panel[1]; ?></div>
<?php endforeach; ?>
</div>
