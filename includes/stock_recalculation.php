<?php
// Reapplies stock statuses in the background after threshold or category changes.

if (!defined('ABSPATH')) {
	exit;
}

const VS_RECALCULATION_BATCH_SIZE = 100;

// Queues a fresh recalculation of all products.
function vs_start_stock_recalculation(): void
{
	as_unschedule_all_actions('vs_recalculate_stock_batch');
	as_enqueue_async_action('vs_recalculate_stock_batch', [1]);
}

// Recalculates one page of products and queues the next.
function vs_recalculate_stock_batch(int $page): void
{
	$ids = get_posts([
		'post_type'      => ['product', 'product_variation'],
		'post_status'    => 'any',
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'fields'         => 'ids',
		'posts_per_page' => VS_RECALCULATION_BATCH_SIZE,
		'paged'          => $page,
	]);

	foreach ($ids as $id) {
		vs_recalculate_product($id);
	}

	if (count($ids) === VS_RECALCULATION_BATCH_SIZE) {
		as_enqueue_async_action('vs_recalculate_stock_batch', [$page + 1]);
	}
}
add_action('vs_recalculate_stock_batch', 'vs_recalculate_stock_batch');

// Saves a product if its stored status is wrong.
function vs_recalculate_product(int $product_id): void
{
	$product = wc_get_product($product_id);
	if (!$product) {
		return;
	}

	// Saving only on a mismatch avoids touching, and firing hooks for, products already correct.
	$status = vs_expected_stock_status($product);
	if ($status !== null && $status !== $product->get_stock_status()) {
		$product->save();
	}
}
add_action('vs_recalculate_product', 'vs_recalculate_product');

// Queues a product and its variations when its categories change.
function vs_recalculate_on_category_change($object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids): void
{
	if ($taxonomy !== 'product_cat' || get_post_type($object_id) !== 'product') {
		return;
	}

	$new = array_map('intval', $tt_ids);
	$old = array_map('intval', $old_tt_ids);
	$product = wc_get_product($object_id);

	if (!$product || (!array_diff($new, $old) && ($append || !array_diff($old, $new)))) {
		return;
	}

	// Queued, not saved here: this fires in the middle of a product save.
	foreach (array_merge([$object_id], $product->get_children()) as $id) {
		as_enqueue_async_action('vs_recalculate_product', [$id]);
	}
}
add_action('set_object_terms', 'vs_recalculate_on_category_change', 10, 6);

foreach (['woocommerce_notify_no_stock_amount', 'vs_large_seed_stock_threshold', 'vs_non_seed_stock_threshold'] as $option) {
	add_action("update_option_$option", 'vs_start_stock_recalculation', 10, 0);
	add_action("add_option_$option", 'vs_start_stock_recalculation', 10, 0);
}
