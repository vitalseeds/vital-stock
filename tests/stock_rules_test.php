<?php
PHP_SAPI === 'cli' || exit;

define('ABSPATH', __DIR__);
ini_set('assert.exception', '1');
require __DIR__ . '/../includes/stock_rules.php';

assert(vs_stock_group(true, true, true, 'large') === 'seed large');
assert(vs_stock_group(true, true, 'parent', 'large') === 'seed regular');
assert(vs_stock_group(true, true, 'parent', 'regular') === 'seed regular');
assert(vs_stock_group(true, false, true, '') === 'seed regular');
assert(vs_stock_group(false, true, true, 'large') === 'non-seed');

$limits = ['seed regular' => 10, 'seed large' => 5, 'non-seed' => 0];
assert(vs_stock_limit('seed large', $limits) === 5);

assert(vs_stock_status(11, 10, false) === 'instock');
assert(vs_stock_status(10, 10, false) === 'outofstock');
assert(vs_stock_status(10, 10, true) === 'onbackorder');
assert(vs_stock_status(1, 0, false) === 'instock');
assert(vs_stock_status(0, 0, false) === 'outofstock');

assert(vs_hold_stock_email('seed large', 6, 5) === true);
assert(vs_hold_stock_email('seed large', 5, 5) === false);
assert(vs_hold_stock_email('non-seed', 1, 0) === true);
assert(vs_hold_stock_email('seed regular', 15, 10) === false);

echo "OK\n";
