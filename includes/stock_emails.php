<?php
// Holds back admin stock emails until a product reaches its threshold.

if (!defined('ABSPATH')) {
	exit;
}

// Decides whether a low or out of stock email is sent.
function vs_filter_stock_email(bool $send, int $product_id): bool
{
	$product = wc_get_product($product_id);

	if (!$send || !$product || !$product->managing_stock()) {
		return $send;
	}

	return !vs_hold_stock_email(
		vs_product_group($product),
		(float) $product->get_stock_quantity(),
		vs_product_limit($product)
	);
}
add_filter('woocommerce_should_send_no_stock_notification', 'vs_filter_stock_email', 10, 2);
add_filter('woocommerce_should_send_low_stock_notification', 'vs_filter_stock_email', 10, 2);
