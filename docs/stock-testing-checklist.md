# Stock threshold staging checklist

Defaults assumed: regular 10, large 5, non-seed 0. Run the rollout steps first.
Background actions can take a minute: WooCommerce → Status → Scheduled Actions.

| Check | Expected |
|---|---|
| Seed shared stock at 11, then 10, then 9 | Regular: in stock, out, out. Listing matches |
| Large own stock at 6, then 5, then 4 | Large: in stock, out, out |
| Shared stock 10, large 6 | Regular out; listing shows out of stock; large can be bought from the page |
| Shared stock 11, large 5 | Regular in stock; large out |
| Non-seed at 1, then 0 (simple and variable) | In stock, then out of stock |
| Non-seed with backorders allowed, at 0 | On backorder |
| Product with stock not managed | Status unchanged |
| Order takes a regular seed from 11 to 10 | Out of stock; out of stock email |
| Order takes a large packet from 7 to 6, then to 5 | No email, then out of stock email |
| Order takes a non-seed from 3 to 1, then to 0 | No email, then out of stock email |
| Regular seed with low stock amount 20, order leaves 15 | Low stock email |
| Restock or cancel an order | Back in stock |
| API upload of stock, single product and variation | Status follows the rules |
| API upload of stock, batch | Status follows the rules |
| Move a product into Seeds, then out | Status changes after background actions |
| Change the non-seed threshold and save | Non-seed statuses update |
| Change the Out of stock threshold and save | Regular seed statuses update |
| Press Recalculate now | Notice shown; no stock emails; no drafts published |
| Blank or negative value in a new threshold field | Reverts to the default |
| Clear the Out of stock threshold and save | Previous value kept |
| Debug on, as shop manager | Messages on simple and variable product pages |
| Debug on, logged out and as a customer | No messages |
| Debug off, as shop manager | No messages |
| Save a variable seed product in admin | Regular variation status matches the product |
