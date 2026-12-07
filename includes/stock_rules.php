<?php
// Stock threshold rules: pure decisions with no WordPress calls.

if (!defined('ABSPATH')) {
	exit;
}

// Classifies a product as non-seed, seed regular or seed large.
function vs_stock_group(bool $is_seed, bool $is_variation, $manage_stock, string $size): string
{
	if (!$is_seed) {
		return 'non-seed';
	}
	// A variation sharing its parent's stock reports 'parent' here, not true.
	$is_large = $is_variation && $manage_stock === true && $size === 'large';

	return $is_large ? 'seed large' : 'seed regular';
}

// Returns the out of stock threshold for a group.
function vs_stock_limit(string $group, array $limits): int
{
	return $limits[$group];
}

// Returns the stock status for a quantity against a threshold.
function vs_stock_status(float $quantity, int $limit, bool $backorders): string
{
	if ($quantity > $limit) {
		return 'instock';
	}

	return $backorders ? 'onbackorder' : 'outofstock';
}

// Decides whether to suppress a stock email.
function vs_hold_stock_email(string $group, float $quantity, int $limit): bool
{
	// Regular seeds keep WooCommerce's own emails, including per-product low stock amounts above the limit.
	return $group !== 'seed regular' && $quantity > $limit;
}
