<?php
// Staff-only stock rule messages on product pages.

if (!defined('ABSPATH')) {
	exit;
}

// Checks that debug is on and the user can manage WooCommerce.
function vs_stock_debug_enabled(): bool
{
	return get_option('vs_stock_debug', 'no') === 'yes' && current_user_can('manage_woocommerce');
}

// Describes a product's rule, threshold and quantity.
function vs_stock_debug_line(WC_Product $product): string
{
	if (!$product->managing_stock()) {
		return 'Stock debug (Vital Stock): stock not managed';
	}

	return sprintf(
		'Stock debug (Vital Stock): %s, limit %d, %s in stock',
		vs_product_group($product),
		vs_product_limit($product),
		(float) $product->get_stock_quantity()
	);
}

// Prints debug notices for a product and its variations.
function vs_print_stock_debug(): void
{
	global $product;

	if (!$product instanceof WC_Product || !vs_stock_debug_enabled()) {
		return;
	}

	wc_print_notice(vs_stock_debug_line($product), 'notice');

	if (!$product->is_type('variable')) {
		return;
	}

	foreach (array_filter(array_map('wc_get_product', $product->get_children())) as $variation) {
		wc_print_notice(esc_html($variation->get_name()) . ': ' . vs_stock_debug_line($variation), 'notice');
	}
}
add_action('woocommerce_before_single_product', 'vs_print_stock_debug');
