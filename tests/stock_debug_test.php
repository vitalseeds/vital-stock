<?php
require __DIR__ . '/stubs.php';
foreach (['rules', 'products', 'debug'] as $part) {
	require __DIR__ . "/../includes/stock_$part.php";
}

$non_seed = fake_product(['id' => 1, 'quantity' => 3]);
assert(vs_stock_debug_line($non_seed) === 'non-seed, limit 0, 3 in stock');

$unmanaged = fake_product(['id' => 2, 'manage_stock' => false]);
assert(vs_stock_debug_line($unmanaged) === 'stock not managed');

$heading = '<strong>Stock debug (Vital Stock)</strong>';
assert(vs_stock_debug_message($non_seed) === $heading . '<br>non-seed, limit 0, 3 in stock');

fake_product(['id' => 11, 'type' => 'variation', 'name' => 'Shirt <S>', 'quantity' => 2]);
$shirt = fake_product(['id' => 10, 'type' => 'variable', 'manage_stock' => false, 'children' => [11, 999]]);
assert(vs_stock_debug_message($shirt) === $heading
	. '<br>Main product: stock not managed'
	. '<br>Shirt &lt;S&gt;: non-seed, limit 0, 2 in stock');

foreach ([['yes', true, true], ['yes', false, false], ['no', true, false], ['no', false, false]] as [$option, $staff, $expected]) {
	$options['vs_stock_debug'] = $option;
	$can_manage = $staff;
	assert(vs_stock_debug_enabled() === $expected);
}

unset($options['vs_stock_debug']);
$can_manage = true;
assert(vs_stock_debug_enabled() === false);

echo "OK\n";
