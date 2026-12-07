<?php
// Reads products and options into the stock rules.

if (!defined('ABSPATH')) {
	exit;
}

const VS_SEEDS_CATEGORY_ID = 276;

// Checks whether a product is in Seeds or one of its subcategories.
function vs_is_seed_product(WC_Product $product): bool
{
	// Categories are assigned to the parent, never to a variation.
	$id = $product->is_type('variation') ? $product->get_parent_id() : $product->get_id();

	foreach (wc_get_product_term_ids($id, 'product_cat') as $term_id) {
		$lineage = array_merge([$term_id], get_ancestors($term_id, 'product_cat', 'taxonomy'));
		if (in_array(VS_SEEDS_CATEGORY_ID, $lineage, true)) {
			return true;
		}
	}

	return false;
}

// Returns a variation's size, or '' for any other product.
function vs_variation_size(WC_Product $product): string
{
	// Only variations give attributes as strings; parent products give WC_Product_Attribute objects.
	if (!$product->is_type('variation')) {
		return '';
	}

	return (string) ($product->get_attributes()['pa_size'] ?? '');
}

// Returns the product's stock group.
function vs_product_group(WC_Product $product): string
{
	return vs_stock_group(
		vs_is_seed_product($product),
		$product->is_type('variation'),
		$product->get_manage_stock(),
		vs_variation_size($product)
	);
}

// Returns the configured threshold for each group.
function vs_stock_limits(): array
{
	return [
		'seed regular' => absint(get_option('woocommerce_notify_no_stock_amount', 0)),
		'seed large'   => absint(get_option('vs_large_seed_stock_threshold', 5)),
		'non-seed'     => absint(get_option('vs_non_seed_stock_threshold', 0)),
	];
}

// Returns the threshold that applies to a product.
function vs_product_limit(WC_Product $product): int
{
	return vs_stock_limit(vs_product_group($product), vs_stock_limits());
}
