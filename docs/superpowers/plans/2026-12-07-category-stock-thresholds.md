# Category Stock Thresholds Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give regular seed packets, large seed packets and non-seed products their own out of stock thresholds in the `vital-stock` plugin.

**Architecture:** Pure rule functions decide a product's group, limit and status. Thin WooCommerce hooks apply them on save, to stock emails, to background recalculation, to settings and to debug output.

**Tech Stack:** Plain PHP WordPress plugin, WooCommerce, Action Scheduler (ships with WooCommerce). Tests are plain PHP scripts: no Composer, no framework.

**Spec:** `docs/superpowers/specs/2026-12-07-category-stock-thresholds-design.md`

## Global Constraints

- Keep complexity to a minimum; build only what the spec asks for.
- Separate concerns into files under `includes/`; small, clearly named functions with the `vs_` prefix.
- Comments follow `../.agents/skills/minimalist-code-commenting/SKILL.md`: plus, per the owner, a purpose comment atop each include and on each function (prefer one line); otherwise only a non-obvious why; no docblocks or section headers. Read it before writing code.
- Do not reuse `vs_product_is_tshirt`, `vs_clothing_stock_notification`, `vs_get_clothing_is_in_stock`, `vs_clothing_stock_notice`.
- Leave `includes/wholesale_coupon.php` alone. Keep the plugin header. Do not change the tweaks plugin.
- Seeds category: term ID `276`, in one constant, including subcategories.
- Out of stock when quantity is at or below the limit. Defaults: core option 10 (shop's value), large 5, non-seed 0.
- No hard purchase limit, no per-product override.
- Every PHP file in `includes/` starts with the `ABSPATH` guard; every file in `tests/` starts with `PHP_SAPI === 'cli' || exit;`.
- Commit on `feature/category-stock-thresholds`; do not push. End commit messages with a `Co-Authored-By` line for the model used.

**Prerequisite:** `php` 8.x on the PATH (not installed on the owner's machine at planning time; ask before installing).

## Review Focus

- A regular seed with a per-product low stock amount above 10 must still get its low stock email (Task 2).
- A large variation sharing the parent's stock must be treated as regular (Task 1).
- A product in a subcategory of Seeds is a seed; a product with no category is not (Task 2).
- A product that does not manage stock must keep whatever status it has (Task 2).
- A blank or negative threshold typed into settings must not silently become a surprising limit (Task 4).

## Files

| File | Responsibility |
|---|---|
| `includes/stock_rules.php` | Pure decisions, no WordPress calls |
| `includes/stock_products.php` | Reads a `WC_Product` and the options into the rules |
| `includes/stock_status.php` | Sets status on save |
| `includes/stock_emails.php` | Holds back admin stock emails |
| `includes/stock_recalculation.php` | Background batches, setting and category triggers |
| `includes/stock_settings.php` | Inventory settings fields and recalculate button |
| `includes/stock_debug.php` | Staff-only product page messages |
| `includes/large_packet_stock.php` | Deleted in Task 2 |
| `tests/stubs.php`, `tests/*_test.php` | CLI tests with minimal WordPress fakes |

---

### Task 1: Stock rules

**Files:** Create `includes/stock_rules.php`, `tests/stock_rules_test.php`

**Interfaces (produces):**
- `vs_stock_group(bool $is_seed, bool $is_variation, $manage_stock, string $size): string` returns `'seed regular'`, `'seed large'` or `'non-seed'`
- `vs_stock_limit(string $group, array $limits): int` where `$limits` is keyed by those three strings
- `vs_stock_status(float $quantity, int $limit, bool $backorders): string` returns `'instock'`, `'onbackorder'` or `'outofstock'`
- `vs_hold_stock_email(string $group, float $quantity, int $limit): bool`

- [ ] **Step 1: Write the failing test.** The script defines `ABSPATH`, requires the rules file, runs with `assert.exception=1` and prints `OK` at the end.

```php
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
```

- [ ] **Step 2:** Run `php -d zend.assertions=1 tests/stock_rules_test.php`. Expected: fatal error, file or function missing.
- [ ] **Step 3:** Implement the four functions. Large requires seed, variation, `$manage_stock === true` and size `large`.
- [ ] **Step 4:** Run the same command. Expected: `OK`.
- [ ] **Step 5:** Commit `Add stock threshold rules`.

### Task 2: Apply rules to status and emails

**Files:** Create `includes/stock_products.php`, `includes/stock_status.php`, `includes/stock_emails.php`, `tests/stubs.php`, `tests/stock_status_test.php`. Modify `vital-stock.php`. Delete `includes/large_packet_stock.php`.

**Interfaces:**
- Consumes: Task 1.
- Produces:
  - `const VS_SEEDS_CATEGORY_ID = 276;`
  - `vs_is_seed_product(WC_Product $product): bool` (a variation uses `get_parent_id()`)
  - `vs_product_group(WC_Product $product): string` (size is `get_attributes()['pa_size'] ?? ''`)
  - `vs_stock_limits(): array`: `seed regular` = `absint(get_option('woocommerce_notify_no_stock_amount', 0))`, `seed large` = option `vs_large_seed_stock_threshold` (default 5), `non-seed` = option `vs_non_seed_stock_threshold` (default 0)
  - `vs_product_limit(WC_Product $product): int`
  - `vs_expected_stock_status(WC_Product $product): ?string`, null when `!$product->managing_stock()`
  - `vs_apply_stock_status(WC_Product $product): void`
  - `vs_filter_stock_email(bool $send, int $product_id): bool`

- [ ] **Step 1: Write stubs and the failing test.** Stubs: no-op `add_action`/`add_filter`; `get_option`, `absint`, `wc_get_product`, `wc_get_product_term_ids`, `get_ancestors` backed by global arrays; a `WC_Product` fake with the getters used above plus `set_stock_status`/`get_stock_status`. Cases, with core option 10:

| Product | Assert |
|---|---|
| term 276, qty 10 | status becomes `outofstock` |
| child term of 276, qty 8 | `vs_product_limit` is 10 |
| no terms, qty 3, stored `outofstock` | status becomes `instock` |
| seed large variation, own stock, qty 6, categories on parent only | `instock` |
| unmanaged, stored `outofstock` | expected status `null`; stored unchanged |
| regular seed, qty 15 | `vs_filter_stock_email(true, id) === true` |
| non-seed, qty 3 | `false` |
| unknown product ID | `$send` returned unchanged |
| any product, `$send = false` | stays `false` |

- [ ] **Step 2:** Run `php -d zend.assertions=1 tests/stock_status_test.php`. Expected: fatal, missing function.
- [ ] **Step 3:** Implement. Hook `vs_apply_stock_status` on `woocommerce_before_product_object_save` (variations use this hook too; it runs after core's `validate_props()`). Hook `vs_filter_stock_email` on `woocommerce_should_send_no_stock_notification` and `woocommerce_should_send_low_stock_notification` (priority 10, 2 args); leave unmanaged products unchanged. Replace the `large_packet_stock.php` require with requires for the four new `stock_*` files so far.
- [ ] **Step 4:** Run both tests and `php -l` on every changed file. Expected: `OK` twice, no syntax errors.
- [ ] **Step 5: Confirm API uploads are covered.** Read `class-wc-rest-products-controller.php` and `class-wc-rest-product-variations-controller.php` (and the V2 classes they extend) in `woocommerce/woocommerce` under `plugins/woocommerce/includes/rest-api/Controllers/`. Expected: stock is set with setters then `save()`, including batch. If any path writes stock without `save()`, stop and tell the owner.
- [ ] **Step 6:** Commit `Apply category stock thresholds to status and emails`.

### Task 3: Recalculation

**Files:** Create `includes/stock_recalculation.php`, `tests/stock_recalculation_test.php`. Modify `vital-stock.php`, `tests/stubs.php`.

**Interfaces:**
- Consumes: `vs_expected_stock_status()`.
- Produces:
  - `vs_start_stock_recalculation(): void`: `as_unschedule_all_actions('vs_recalculate_stock_batch')`, then enqueue page 1
  - `vs_recalculate_stock_batch(int $page): void`: 100 IDs of `product` and `product_variation`, any status, ordered by ID; enqueues the next page after a full batch
  - `vs_recalculate_product(int $product_id): void`: saves only when the expected status is non-null and differs from the stored one

- [ ] **Step 1: Write the failing test.** Assert: a product with a wrong status is saved once; a correct one and an unmanaged one are not saved; a batch of 100 enqueues page 2, a batch of 99 enqueues nothing.
- [ ] **Step 2:** Run it. Expected: fatal, missing function.
- [ ] **Step 3:** Implement, plus triggers:
  - `update_option_{name}` and `add_option_{name}` for the three threshold options call `vs_start_stock_recalculation()`.
  - `set_object_terms`, when taxonomy is `product_cat`, the object is a product and the term IDs changed: enqueue `vs_recalculate_product` for the product and each of its children. Enqueue rather than save inline, because this fires in the middle of a product save.
- [ ] **Step 4:** Run all tests. Expected: `OK` for each.
- [ ] **Step 5:** Commit `Recalculate stock status after threshold or category changes`.

All managed products are recalculated on a threshold change, not just the affected group: simpler, and unchanged ones are not saved.

### Task 4: Settings

**Files:** Create `includes/stock_settings.php`, `tests/stock_settings_test.php`. Modify `vital-stock.php`.

**Interfaces:**
- Consumes: `vs_start_stock_recalculation()`.
- Produces:
  - `vs_inventory_settings(array $settings, string $section): array`
  - `vs_sanitize_threshold($value, int $default): int`
  - options `vs_large_seed_stock_threshold`, `vs_non_seed_stock_threshold`, `vs_stock_debug` (`'yes'`/`'no'`, default `'no'`)

- [ ] **Step 1: Write the failing test.** `vs_sanitize_threshold('', 5) === 5`; `('-3', 5) === 5`; `('0', 5) === 0`; `('7', 0) === 7`. `vs_inventory_settings` leaves other sections unchanged; for `inventory` it adds the three option IDs and appends to the core threshold's `desc`.
- [ ] **Step 2:** Run it. Expected: fatal, missing function.
- [ ] **Step 3:** Implement on filter `woocommerce_get_settings_products` (2 args). A `title` group named `Vital Stock`, then number fields (`min` 0, `step` 1), a checkbox, a `vs_recalculate_button` field and `sectionend`. Sanitise via `woocommerce_admin_settings_sanitize_option_{id}`. Exact copy:
  - `Large seed packet threshold`: `Added by Vital Stock. Seed variations of size "large" go out of stock at this quantity.`
  - `Non-seed threshold`: `Added by Vital Stock. Products outside the Seeds category go out of stock at this quantity.`
  - Both number fields also say: `If higher than the Out of stock threshold above, the out of stock email is sent late.`
  - `Stock debug messages`: `Added by Vital Stock. Shows admins and shop managers which stock rule applies on product pages.`
  - Appended to `woocommerce_notify_no_stock_amount`: ` With Vital Stock active, this applies to regular seed packets only.`
- [ ] **Step 4:** Add the button: render on `woocommerce_admin_field_vs_recalculate_button` as a nonced link, labelled `Recalculate now`, to `admin-post.php?action=vs_recalculate_stock`. The `admin_post_vs_recalculate_stock` handler checks `manage_woocommerce` and the nonce, starts recalculation and redirects back with a "recalculation started" notice.
- [ ] **Step 5:** Run all tests and `php -l`. Expected: all `OK`, no syntax errors.
- [ ] **Step 6:** Commit `Add Vital Stock inventory settings`.

### Task 5: Debug messages

**Files:** Create `includes/stock_debug.php`, `tests/stock_debug_test.php`. Modify `vital-stock.php`.

**Interfaces:**
- Consumes: `vs_product_group()`, `vs_product_limit()`.
- Produces: `vs_stock_debug_line(WC_Product $product): string`, `vs_stock_debug_enabled(): bool`

- [ ] **Step 1: Write the failing test.** A non-seed with 3 gives exactly `Stock debug (Vital Stock): non-seed, limit 0, 3 in stock`; an unmanaged product gives `Stock debug (Vital Stock): stock not managed`. Enabled only when the option is `'yes'` and the user can `manage_woocommerce` (assert all four combinations).
- [ ] **Step 2:** Run it. Expected: fatal, missing function.
- [ ] **Step 3:** Implement; print with `wc_print_notice(..., 'notice')` on `woocommerce_before_single_product`. For a variable product print the parent line and one per variation, prefixed with the variation's name.
- [ ] **Step 4:** Run all tests and `php -l`. Expected: all `OK`.
- [ ] **Step 5:** Commit `Add staff-only stock debug messages`.

### Task 6: Documentation

**Files:** Modify `README.md`, `vital-stock.php` (header `Description` mentions category stock thresholds). Create `docs/stock-testing-checklist.md`.

- [ ] **Step 1:** README covers: the three rules; how seed and large are identified; each setting and its location; the changed meaning of the core threshold; the listing case (shared stock at or below 10 with large above 5 shows out of stock); emails; recalculation; debug messages; running the tests; rollout (spec's three steps); that deactivating leaves stored statuses until products are saved.
- [ ] **Step 2:** Checklist for staging, each with its expected result: every rule at, above and below its limit; an order reducing stock; a restock; an API upload, single and batch; shared stock 10 and 11 with large above and below 5; a category change; a threshold change; "Recalculate now" sends no emails and publishes no drafts; debug on and off as staff and shopper; the live WooCommerce version syncs the parent status to the regular variation.
- [ ] **Step 3:** Run all tests: `for f in tests/*_test.php; do php -d zend.assertions=1 "$f" || exit 1; done`. Expected: `OK` for each.
- [ ] **Step 4:** Commit `Document category stock thresholds`.
