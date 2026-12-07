# Category stock thresholds: design

Date: 2026-12-07. Plugin: `vital-stock`. Branch: `feature/category-stock-thresholds`.

Items marked **(call)** were chosen by the designer and not discussed with the owner; check them.

## Intent

Vital Seeds mostly sells seed. The WooCommerce "Out of stock threshold" (10) leaves a margin for inaccurate stock records, so that nothing is sold which cannot be sent. Large seed packets use 5. Other products (for example clothing) do not need that margin and should sell down to 0.

Today the large packet rule applies to any variation with size `large`, whatever its category, and non-seed behaviour is being attempted with a separate code snippet that this work replaces.

## The rules

| Product | Out of stock when quantity is at or below | Value comes from |
|---|---|---|
| Seed, regular | 10 by default | WooCommerce "Out of stock threshold" (existing) |
| Seed, large | 5 by default | new setting |
| Not seed | 0 by default | new setting |

- **Seed** means the product is in the `seeds` product category (term ID 276) or any subcategory of it, even if it is also in other categories. A variation takes its parent product's categories.
- Match the category by ID 276, held in one constant **(call: survives a rename)**.
- **Large** means a seed variation whose `pa_size` attribute is `large`.
- Above the limit: in stock. At or below: on backorder if backorders are allowed, otherwise out of stock. This mirrors WooCommerce.
- Products that do not manage stock are left alone.
- A variation that shares its parent's stock follows the parent's limit and status.
- The large limit applies only to a large variation that holds its own stock.
- A product whose stock is held on a variable parent is judged at parent level with the seed or non-seed limit, never the large one.

## How seed stock is set up and updated

Stated by the owner:

- Every seed product holds stock on the main (variable) product. The regular variation shares it. Only the large variation has its own stock.
- Stock quantities mainly arrive by upload from an offline stock system through the WooCommerce API.

From WooCommerce trunk source:

- A parent that manages stock gets its status from its own quantity only; variations are not consulted.
- After saving a variable product, `sync_managed_variation_stock_status()` writes the parent's status directly (not through `save()`) onto variations that do not manage their own stock. So **the parent's status is the regular packet's status**. Never force the parent in stock because a large packet is available: that would put regular packets back on sale below their limit.
- A parent that is out of stock does not stop an in-stock large variation being shown or bought on the product page.

Consequence: when shared stock is at or below 10 but large stock is above 5, the product shows as out of stock in listings (and is hidden if "hide out of stock" is on), while the large packet can still be bought from its page. This is today's behaviour and is kept **(call)**.

API uploads save through WooCommerce, so the status rules apply to them without a scheduled recalculation. The builder should confirm this in the REST controller source, including batch updates.

## Goals

1. The stored stock status follows the rules, so product pages, shop listings, "hide out of stock" and admin agree (see the one exception for large packets below).
2. The limits are editable in WooCommerce, with help text, and visibly belong to Vital Stock.
3. A debug option shows which rule applies, for testing.
4. The README documents what the plugin adds to WooCommerce settings.

## Non-goals

- **No hard purchase limit.** A customer may still buy into the margin, as now (11 in stock with limit 10: all 11 can be bought). The owner accepts this. It was evaluated and rejected: WooCommerce has no single enforcement point.
- No per-product override of limits.
- No change to the wholesale coupon feature.
- No change to the tweaks plugin.

## Anti-goals

- Listings and product pages disagreeing about stock, beyond the large packet case described below.
- Shoppers ever seeing debug messages.
- A changed setting that silently does nothing until each product is edited.

## Approaches considered

- **A. Set the status when the product is saved (chosen).** WooCommerce computes the status in `validate_props()`, then fires `woocommerce_before_product_object_save`; the plugin corrects the status there. Everything agrees. Costs: existing products need recalculating, and deactivating the plugin leaves stored statuses until products are saved again.
- **B. Override `woocommerce_product_is_in_stock` when read (what large packets do now).** Smaller, but the stored status stays wrong, so listings and filters can disagree with the product page.
- **Hard purchase limit (rejected,** see Non-goals).

## Behaviour

### Status

- Apply the rules on every product and variation save, including the saves WooCommerce makes when orders reduce or restore stock.
- Remove the existing `woocommerce_product_is_in_stock` override for large packets.
- A variable product's own status must still reflect its variations after a change.
- Changing a product's categories must recalculate that product and its variations. Note that categories may be written after the before-save hook, and variations are not necessarily saved with the parent.

### Recalculation

- Saving a changed value of any of the three limits (including the core one) recalculates the affected products in the background, in batches (Action Scheduler ships with WooCommerce).
- A "Recalculate now" button on the settings screen does the same for all products. Use it after first install.
- Include unpublished products **(call)**.
- Recalculation must not send stock emails **(call)**.

### Emails

- Out of stock and low stock admin emails are held back while the quantity is above the product's limit (the current large packet behaviour, extended to non-seeds).
- Result for non-seeds with defaults: an out of stock email at 0 and no low stock warning. The owner accepted this.
- Regular seeds: WooCommerce behaviour unchanged.
- Known limitation: WooCommerce only triggers the out of stock email at or below the core threshold. A large or non-seed limit set higher than the core threshold changes status at the right point but emails late. Say so in the help text **(call)**.

### Settings

Location: WooCommerce > Settings > Products > Inventory, grouped under a "Vital Stock" subheading **(call: this is the attribution)**.

| Field | Default | Help text (draft) |
|---|---|---|
| Large seed packet threshold | 5 | Added by Vital Stock. Seed variations of size "large" go out of stock at this quantity. |
| Non-seed threshold | 0 | Added by Vital Stock. Products outside the Seeds category go out of stock at this quantity. |
| Stock debug messages | off | Added by Vital Stock. Shows admins and shop managers which stock rule applies on product pages. |

- Quantities are whole numbers of 0 or more.
- Also extend the help text of the core "Out of stock threshold" to say that, with Vital Stock active, it applies to regular seed packets only **(call)**.

### Debug messages

- Off by default.
- Shown only to users who can manage WooCommerce, on single product pages.
- State the rule, limit and quantity, for example `Stock debug: non-seed, limit 0, 3 in stock`. For a variable product, one line per variation.
- Clearly worded as debug output from Vital Stock.

### README

Document the three rules, how a seed and a large packet are identified, each setting and where it is, the changed meaning of the core threshold, emails, recalculation, debug messages, the rollout steps and what deactivating leaves behind.

## What the old snippets do

- **Clothing snippet** (in Code Snippets on the live site, not in a repository): for products in the `clothing` category it reports them in stock while quantity is above 0, holds back out of stock and low stock emails above 0, and prints a test notice on matching pages. The rules and debug messages above cover all of it. It checks the category on the product's own ID, so it likely misses variations.
- **"Large pack minimum stock_quantity 5"** (snippet 39 in the tweaks plugin's export): reports `large` variations in stock above 5. Covered by the large seed packet rule.

## Rollout

1. Deactivate the clothing stock snippet, and the older "Large pack minimum stock_quantity 5" snippet if still active on the live site.
2. Deploy the plugin.
3. Press "Recalculate now".

## Constraints

- WordPress plugin, plain PHP in `includes/`, matching the existing `vs_` prefix. Do not reuse the function names in the old snippet (`vs_product_is_tshirt`, `vs_clothing_stock_notification`, `vs_get_clothing_is_in_stock`, `vs_clothing_stock_notice`), which may still be loaded during rollout.
- The WooCommerce behaviour described here was read from trunk source, not tested against the live version.
- The repository has no automated tests or local WordPress setup.

## Code quality (required)

Mandated by the owner. The implementation plan and any review must hold the build to this.

- Keep complexity to a minimum. Build only what this design asks for.
- Separate concerns into files under `includes/` (for example: stock rules, status updates, recalculation, emails, settings, debug output).
- Use small, clearly named functions. The rule deciding a product's limit lives in one place, used by status, emails and debug output.
- Comment consistently and concisely using the `minimalist-code-commenting` skill (`.agents/skills/minimalist-code-commenting/SKILL.md`, in the folder above this repository). The owner's additions override the skill's no-comments default: each include starts with a comment stating its purpose, and each function has a purpose comment, preferably one line. Otherwise comment only a non-obvious why; no docblock paragraphs, section headers, change narration or commented-out code.
- Apply this to new and replaced code, including the replacement for `large_packet_stock.php`. Leave `wholesale_coupon.php` alone. Keep the WordPress plugin header.

## Left to the builder

- File names and function boundaries within the rules above, hook choices beyond those named, and batch size.
- How to test. At least cover the rule decision, and give a manual checklist for a staging site: each row of the rules table at, above and below its limit; an order reducing stock; a restock; an API stock upload; shared stock at 10 and 11 with the large packet above and below 5; a category change; a settings change; debug on and off, as staff and as a shopper.
- Verify in WooCommerce source before relying on: API saves, the settings filter, and that the live WooCommerce version syncs shared stock as described.
