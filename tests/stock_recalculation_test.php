<?php
require __DIR__ . '/stubs.php';
foreach (['rules', 'products', 'status', 'recalculation'] as $part) {
	require __DIR__ . "/../includes/stock_$part.php";
}

$wrong = fake_product(['id' => 1, 'quantity' => 3, 'status' => 'outofstock']);
$correct = fake_product(['id' => 2, 'quantity' => 3, 'status' => 'instock']);
$unmanaged = fake_product(['id' => 3, 'manage_stock' => false, 'status' => 'outofstock']);
foreach ([1, 2, 3, 999] as $id) {
	vs_recalculate_product($id);
}
assert($wrong->saves === 1);
assert($correct->saves === 0);
assert($unmanaged->saves === 0);

$post_ids = range(1001, 1100);
vs_recalculate_stock_batch(1);
assert($scheduled === [['vs_recalculate_stock_batch', [2]]]);

$scheduled = [];
$post_ids = range(1001, 1099);
vs_recalculate_stock_batch(1);
assert($scheduled === []);

vs_start_stock_recalculation();
assert($unscheduled === ['vs_recalculate_stock_batch']);
assert($scheduled === [['vs_recalculate_stock_batch', [1]]]);

$scheduled = [];
fake_product(['id' => 10, 'type' => 'variable', 'children' => [11, 12]]);
vs_recalculate_on_category_change(10, [], [5], 'product_cat', false, [4]);
assert(array_column($scheduled, 1) === [[10], [11], [12]]);

$scheduled = [];
vs_recalculate_on_category_change(10, [], [5, '4'], 'product_cat', false, ['4', 5]);
vs_recalculate_on_category_change(10, [], [5], 'product_tag', false, [4]);
vs_recalculate_on_category_change(500, [], [5], 'product_cat', false, [4]);
assert($scheduled === []);

echo "OK\n";
