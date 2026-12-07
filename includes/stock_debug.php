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
		return 'stock not managed';
	}

	return sprintf(
		'%s, limit %d, %s in stock',
		vs_product_group($product),
		vs_product_limit($product),
		(float) $product->get_stock_quantity()
	);
}

// Builds one message covering a product and any variations.
function vs_stock_debug_message(WC_Product $product): string
{
	$is_variable = $product->is_type('variable');
	$label = $is_variable ? 'Main product: ' : '';
	$lines = ['<strong>Stock debug (Vital Stock)</strong>', $label . vs_stock_debug_line($product)];
	$children = $is_variable ? $product->get_children() : [];

	foreach (array_filter(array_map('wc_get_product', $children)) as $variation) {
		$lines[] = esc_html($variation->get_name()) . ': ' . vs_stock_debug_line($variation);
	}

	return implode('<br>', $lines);
}

// Prints the debug notice on a product page.
function vs_print_stock_debug(): void
{
	global $product;

	if ($product instanceof WC_Product && vs_stock_debug_enabled()) {
		wc_print_notice(vs_stock_debug_message($product), 'notice');
	}
}
add_action('woocommerce_before_single_product', 'vs_print_stock_debug');
