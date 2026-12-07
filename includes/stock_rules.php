<?php

if (!defined('ABSPATH')) {
	exit;
}

function vs_stock_group(bool $is_seed, bool $is_variation, $manage_stock, string $size): string
{
	if (!$is_seed) {
		return 'non-seed';
	}
	// A variation sharing its parent's stock reports 'parent' here, not true.
	$is_large = $is_variation && $manage_stock === true && $size === 'large';

	return $is_large ? 'seed large' : 'seed regular';
}

function vs_stock_limit(string $group, array $limits): int
{
	return $limits[$group];
}

function vs_stock_status(float $quantity, int $limit, bool $backorders): string
{
	if ($quantity > $limit) {
		return 'instock';
	}

	return $backorders ? 'onbackorder' : 'outofstock';
}

function vs_hold_stock_email(string $group, float $quantity, int $limit): bool
{
	// Regular seeds keep WooCommerce's own emails, including per-product low stock amounts above the limit.
	return $group !== 'seed regular' && $quantity > $limit;
}
