<?php
require __DIR__ . '/stubs.php';
require __DIR__ . '/../includes/stock_settings.php';

assert(vs_sanitize_threshold('', 5) === 5);
assert(vs_sanitize_threshold(null, 5) === 5);
assert(vs_sanitize_threshold('-3', 5) === 5);
assert(vs_sanitize_threshold('2.5', 5) === 5);
assert(vs_sanitize_threshold('0', 5) === 0);
assert(vs_sanitize_threshold('7', 0) === 7);

$core = [['id' => 'woocommerce_notify_no_stock_amount', 'desc' => 'Core help.']];
assert(vs_inventory_settings($core, '') === $core);

$settings = vs_inventory_settings($core, 'inventory');
assert($settings[0]['desc'] === 'Core help. With Vital Stock active, this applies to regular seed packets only.');
$ids = array_column($settings, 'id');
foreach (['vs_large_seed_stock_threshold', 'vs_non_seed_stock_threshold', 'vs_stock_debug'] as $id) {
	assert(in_array($id, $ids, true));
}

$options['woocommerce_notify_no_stock_amount'] = '10';
assert(vs_sanitize_core_threshold('', [], '') === 10);
assert(vs_sanitize_core_threshold('-3', [], '-3') === 10);
assert(vs_sanitize_core_threshold('0', [], '0') === 0);
assert(vs_sanitize_core_threshold('12', [], '12') === 12);

assert($settings[1]['title'] === 'Vital Stock (added by Vital Stock plugin)');
foreach (array_slice($settings, 1) as $field) {
	assert(stripos($field['desc'] ?? '', 'Added by') === false);
}

echo "OK\n";
