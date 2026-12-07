<?php
PHP_SAPI === 'cli' || exit;

define('ABSPATH', __DIR__);
ini_set('assert.exception', '1');

$options = [];
$products = [];
$product_terms = [];
$term_ancestors = [];

function add_action() {}
function esc_html($text) { return htmlspecialchars($text, ENT_QUOTES); }
function add_filter() {}
function absint($value) { return abs((int) $value); }
function get_option($name, $default = false) { global $options; return $options[$name] ?? $default; }
function wc_get_product($id) { global $products; return $products[$id] ?? false; }
function wc_get_product_term_ids($id, $taxonomy) { global $product_terms; return $product_terms[$id] ?? []; }
function get_ancestors($id, $taxonomy, $type) { global $term_ancestors; return $term_ancestors[$id] ?? []; }

class WC_Product
{
	public $id = 0;
	public $parent_id = 0;
	public $type = 'simple';
	public $manage_stock = true;
	public $quantity = 0;
	public $backorders = false;
	public $attributes = [];
	public $status = 'instock';
	public $name = '';
	public $children = [];
	public $saves = 0;

	public function __construct(array $props = [])
	{
		foreach ($props as $key => $value) {
			$this->$key = $value;
		}
	}

	public function get_id() { return $this->id; }
	public function get_parent_id() { return $this->parent_id; }
	public function is_type($type) { return $this->type === $type; }
	public function get_manage_stock() { return $this->manage_stock; }
	public function managing_stock() { return (bool) $this->manage_stock; }
	public function get_stock_quantity() { return $this->quantity; }
	public function backorders_allowed() { return $this->backorders; }
	public function get_attributes() { return $this->attributes; }
	public function get_stock_status() { return $this->status; }
	public function set_stock_status($status) { $this->status = $status; }
	public function get_name() { return $this->name; }
	public function get_children() { return $this->children; }
	public function save() { $this->saves++; }
}

function fake_product(array $props, array $terms = []): WC_Product
{
	global $products, $product_terms;
	$product = new WC_Product($props);
	$products[$product->id] = $product;
	$product_terms[$product->id] = $terms;

	return $product;
}

$scheduled = [];
$unscheduled = [];
$post_ids = [];

function as_enqueue_async_action($hook, $args = []) { global $scheduled; $scheduled[] = [$hook, $args]; }
function as_unschedule_all_actions($hook) { global $unscheduled; $unscheduled[] = $hook; }
function get_posts($args) { global $post_ids; return array_slice($post_ids, ($args['paged'] - 1) * $args['posts_per_page'], $args['posts_per_page']); }
function get_post_type($id) { global $products; return isset($products[$id]) ? 'product' : 'post'; }

$can_manage = false;

function current_user_can($capability) { global $can_manage; return $capability === 'manage_woocommerce' && $can_manage; }
