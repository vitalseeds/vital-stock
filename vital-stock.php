<?php
/**
 * Plugin Name: Vital Stock
 * Plugin URI: https://www.vitalseeds.com/
 * Description: Custom stock management for Vital Seeds - handles large packet stock thresholds and wholesale coupon auto-apply
 * Version: 1.0.0
 * Author: Vital Seeds
 * Author URI: https://www.vitalseeds.com/
 * License: GPL2
 */

// Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
add_action('before_woocommerce_init', function () {
	if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
	}
});

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

require_once __DIR__ . '/includes/stock_rules.php';
require_once __DIR__ . '/includes/stock_products.php';
require_once __DIR__ . '/includes/stock_status.php';
require_once __DIR__ . '/includes/stock_emails.php';
require_once __DIR__ . '/includes/stock_recalculation.php';
require_once __DIR__ . '/includes/stock_settings.php';
require_once __DIR__ . '/includes/stock_debug.php';

// Load wholesale coupon functionality
require_once __DIR__ . '/includes/wholesale_coupon.php';
