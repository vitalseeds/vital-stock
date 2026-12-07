# Vital Stock

Custom stock management for the Vital Seeds WooCommerce shop: stock thresholds
by product type, and automatic wholesale coupons.

## Out of stock thresholds

A product is out of stock (or on backorder, if allowed) when its quantity is at
or below its threshold.

| Product | Default | Set by |
|---|---|---|
| Regular seed packet | 10 (the shop's value) | WooCommerce "Out of stock threshold" |
| Large seed packet | 5 | Large seed packet threshold |
| Everything else | 0 | Non-seed threshold |

- **Seed**: in the Seeds product category (ID 276) or a subcategory of it.
- **Large**: a seed variation with size (`pa_size`) `large` that holds its own stock.
  A large variation sharing the product's stock is treated as regular.
- Products that do not manage stock are not changed.

Thresholds are not purchase limits: with 11 in stock and a threshold of 10, one
order can still buy all 11.

**Shop listings:** when a seed product's shared stock is at or below the regular
threshold, it shows as out of stock in listings (and is hidden if "Hide out of
stock items" is on), even if large packets can still be bought on its page.

## Settings added to WooCommerce

Under **WooCommerce → Settings → Products → Inventory**, below the "Vital Stock (added by Vital Stock plugin)"
heading:

| Setting | Default | Effect |
|---|---|---|
| Large seed packet threshold | 5 | Threshold for large seed packets |
| Non-seed threshold | 0 | Threshold for products outside Seeds |
| Stock debug messages | off | Shows the rule, threshold and quantity on product pages to admins and shop managers only |
| Recalculate now | | Reapplies thresholds to all products |

The existing **Out of stock threshold** now applies to regular seed packets only,
and its help text says so. Clearing it keeps the previous value.

## Emails

Out of stock and low stock emails for large packets and non-seeds are held back
while the quantity is above their threshold. Regular seed emails are unchanged.

WooCommerce only raises the out of stock email at or below its own threshold, so
a large or non-seed threshold set higher than that is emailed late.

## Recalculation

Statuses are set when a product is saved, including by orders and API uploads.
Changing any threshold or a product's categories recalculates in the background
(Action Scheduler). Progress is under WooCommerce → Status → Scheduled Actions.

## Rollout

1. Deactivate the clothing stock snippet, and "Large pack minimum stock_quantity 5"
   if it is still active.
2. Deploy the plugin.
3. Press **Recalculate now**.

Deactivating the plugin leaves stored statuses as they are until each product is
saved again.

## Tests

PHP 8 command line, no other dependencies:

```sh
for f in tests/*_test.php; do php -d zend.assertions=1 "$f" || exit 1; done
```

These use stand-ins for WordPress. Check behaviour on a staging site with
[the checklist](docs/stock-testing-checklist.md).
