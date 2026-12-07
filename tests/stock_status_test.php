<?php
require __DIR__ . '/stubs.php';
foreach (['rules', 'products', 'status', 'emails'] as $part) {
	require __DIR__ . "/../includes/stock_$part.php";
}

$options['woocommerce_notify_no_stock_amount'] = '10';
$term_ancestors[300] = [276];

$seed = fake_product(['id' => 1, 'quantity' => 10], [276]);
vs_apply_stock_status($seed);
assert($seed->status === 'outofstock');

$subcategory_seed = fake_product(['id' => 2, 'quantity' => 8], [300]);
assert(vs_product_limit($subcategory_seed) === 10);

$non_seed = fake_product(['id' => 3, 'quantity' => 3, 'status' => 'outofstock']);
vs_apply_stock_status($non_seed);
assert($non_seed->status === 'instock');

$large = fake_product([
	'id' => 4, 'parent_id' => 40, 'type' => 'variation', 'quantity' => 6,
	'attributes' => ['pa_size' => 'large'], 'status' => 'outofstock',
]);
$product_terms[40] = [276];
vs_apply_stock_status($large);
assert($large->status === 'instock');

$unmanaged = fake_product(['id' => 5, 'manage_stock' => false, 'status' => 'outofstock']);
assert(vs_expected_stock_status($unmanaged) === null);
vs_apply_stock_status($unmanaged);
assert($unmanaged->status === 'outofstock');

fake_product(['id' => 6, 'quantity' => 15], [276]);
assert(vs_filter_stock_email(true, 6) === true);
assert(vs_filter_stock_email(true, 3) === false);
assert(vs_filter_stock_email(true, 999) === true);
assert(vs_filter_stock_email(false, 6) === false);
assert(vs_filter_stock_email(true, 5) === true);

// WooCommerce gives a variable parent's attributes as objects, a variation's as strings.
$variable = fake_product([
	'id' => 7, 'type' => 'variable', 'quantity' => 8,
	'attributes' => ['pa_size' => new stdClass()],
], [276]);
vs_apply_stock_status($variable);
assert($variable->status === 'outofstock');
assert(vs_product_group($variable) === 'seed regular');

echo "OK\n";
