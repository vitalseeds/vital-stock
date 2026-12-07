<?php
// Vital Stock fields on the WooCommerce inventory settings screen.

if (!defined('ABSPATH')) {
	exit;
}

// Adds the Vital Stock fields and extends the core threshold help.
function vs_inventory_settings(array $settings, string $section): array
{
	if ($section !== 'inventory') {
		return $settings;
	}

	foreach ($settings as &$setting) {
		if (($setting['id'] ?? '') === 'woocommerce_notify_no_stock_amount') {
			$setting['desc'] = ($setting['desc'] ?? '') . ' With Vital Stock active, this applies to regular seed packets only.';
		}
	}
	unset($setting);

	return array_merge($settings, vs_stock_setting_fields());
}
add_filter('woocommerce_get_settings_products', 'vs_inventory_settings', 10, 2);

// Defines the Vital Stock settings fields.
function vs_stock_setting_fields(): array
{
	return [
		['type' => 'title', 'id' => 'vs_stock_options', 'title' => 'Vital Stock (added by Vital Stock plugin)'],
		vs_threshold_field(
			'vs_large_seed_stock_threshold',
			'Large seed packet threshold',
			'Seed variations of size "large" go out of stock at this quantity.',
			'5'
		),
		vs_threshold_field(
			'vs_non_seed_stock_threshold',
			'Non-seed threshold',
			'Products outside the Seeds category go out of stock at this quantity.',
			'0'
		),
		[
			'type'    => 'checkbox',
			'id'      => 'vs_stock_debug',
			'title'   => 'Stock debug messages',
			'desc'    => 'Shows admins and shop managers which stock rule applies on product pages.',
			'default' => 'no',
		],
		['type' => 'vs_recalculate_button', 'id' => 'vs_recalculate_stock'],
		['type' => 'sectionend', 'id' => 'vs_stock_options'],
	];
}

// Builds a numeric threshold field.
function vs_threshold_field(string $id, string $title, string $help, string $default): array
{
	return [
		'type'              => 'number',
		'id'                => $id,
		'title'             => $title,
		'desc'              => $help,
		'default'           => $default,
		'custom_attributes' => ['min' => '0', 'step' => '1'],
	];
}

// Returns a whole number of 0 or more, else the fallback.
function vs_sanitize_threshold($value, int $default): int
{
	$value = trim((string) $value);

	return ctype_digit($value) ? (int) $value : $default;
}

// Cleans a Vital Stock threshold on save.
function vs_sanitize_threshold_option($value, $option, $raw_value): int
{
	return vs_sanitize_threshold($raw_value, (int) $option['default']);
}
add_filter('woocommerce_admin_settings_sanitize_option_vs_large_seed_stock_threshold', 'vs_sanitize_threshold_option', 10, 3);
add_filter('woocommerce_admin_settings_sanitize_option_vs_non_seed_stock_threshold', 'vs_sanitize_threshold_option', 10, 3);

// Cleans the core out of stock threshold on save.
// A cleared box would read as 0 and recalculation would put low seed stock back on sale shop-wide.
function vs_sanitize_core_threshold($value, $option, $raw_value): int
{
	return vs_sanitize_threshold($raw_value, absint(get_option('woocommerce_notify_no_stock_amount', 0)));
}
add_filter('woocommerce_admin_settings_sanitize_option_woocommerce_notify_no_stock_amount', 'vs_sanitize_core_threshold', 10, 3);

// Outputs the "Recalculate now" button.
function vs_render_recalculate_button(): void
{
	$url = wp_nonce_url(admin_url('admin-post.php?action=vs_recalculate_stock'), 'vs_recalculate_stock');
	?>
	<tr>
		<th scope="row">Stock statuses</th>
		<td>
			<a class="button" href="<?php echo esc_url($url); ?>">Recalculate now</a>
			<p class="description">Checks every product with managed stock and corrects any in stock or out of stock status that does not match its threshold. Stock quantities are not changed. Runs in the background and may take a few minutes. Save any threshold changes first.</p>
		</td>
	</tr>
	<?php
}
add_action('woocommerce_admin_field_vs_recalculate_button', 'vs_render_recalculate_button');

// Starts a recalculation from the button and returns to settings.
function vs_handle_recalculate_request(): void
{
	if (!current_user_can('manage_woocommerce')) {
		wp_die('Unauthorized');
	}
	check_admin_referer('vs_recalculate_stock');

	vs_start_stock_recalculation();

	wp_safe_redirect(admin_url('admin.php?page=wc-settings&tab=products&section=inventory&vs_recalculation=started'));
	exit;
}
add_action('admin_post_vs_recalculate_stock', 'vs_handle_recalculate_request');

// Confirms that a recalculation has started.
function vs_recalculation_notice(): void
{
	if (($_GET['vs_recalculation'] ?? '') === 'started') {
		echo '<div class="notice notice-success"><p>Vital Stock: recalculation started.</p></div>';
	}
}
add_action('admin_notices', 'vs_recalculation_notice');
