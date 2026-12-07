<?php
// Sets stock status from the category thresholds when products are saved.

if (!defined('ABSPATH')) {
	exit;
}

// Returns the status a product should have, or null if its stock is not managed.
function vs_expected_stock_status(WC_Product $product): ?string
{
	if (!$product->managing_stock()) {
		return null;
	}

	return vs_stock_status(
		(float) $product->get_stock_quantity(),
		vs_product_limit($product),
		$product->backorders_allowed()
	);
}

// Sets that status on a product about to be saved.
function vs_apply_stock_status(WC_Product $product): void
{
	$status = vs_expected_stock_status($product);

	if ($status !== null) {
		$product->set_stock_status($status);
	}
}
// Runs after WooCommerce has set the status from its single threshold. Variations use this hook too.
add_action('woocommerce_before_product_object_save', 'vs_apply_stock_status');
