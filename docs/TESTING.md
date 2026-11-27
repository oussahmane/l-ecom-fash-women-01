# Testing

Runner: PHPUnit 12, as installed by the Laravel 13 skeleton. `php artisan test` is the command. Tests use SQLite in memory, the sync queue, and the array mailer, already set in `phpunit.xml`.

A feature is not complete until the cases below that apply to it are green. The skeleton's two example tests passed on 27 November 2026. They do not cover the store.

## Catalog

- Creating a product with translations persists French and Arabic.
- A product without an active variant cannot be activated.
- Variant prices differ and the selected variant supplies the price.
- Deactivating a product removes it from the shop and category queries.
- An inactive product URL returns 404 and does not create an order.
- A category with products cannot be deleted until products are reassigned.
- Public queries do not load inactive categories.

## Ordering

- A valid submission writes customer, order, one item, history, and attribution, and redirects to the token URL.
- The stored total equals database unit price times quantity, plus the wilaya fee.
- A tampered price in the request does not change the stored total.
- A variant from another product is rejected.
- An inactive product or variant is rejected.
- An undeliverable wilaya is rejected.
- A commune from another wilaya is rejected.
- An invalid phone is rejected.
- Repeating the idempotency key returns the same reference and does not insert a second order.
- The duplicate window returns the pending order.
- A thrown mail or Meta client inside the after-commit path leaves the order in place. The transaction test forces a failure before commit and expects zero orders.
- Changing the catalog price after the order does not change `order_items.unit_price`.
- Deactivating the product after the order leaves the admin order readable.

## Administration

- Guests receive the Filament login redirect for `/admin`.
- A user without a staff role cannot access the panel.
- Staff can update an order along an allowed edge and cannot skip from pending to delivered.
- A corrective transition without a note fails.
- Owners can correct with a note, and the history contains both rows.
- Managers cannot update marketing secrets.
- Messages can be marked read and archived.

## Marketing

- UTM parameters and `fbclid` from the first request are copied onto the order.
- Without consent, the marketing event row is `skipped` and the HTTP client is not called.
- With consent and CAPI enabled, one queue job is pushed and a second dispatch does not create a second event row.
- A Meta HTTP failure marks the event failed after retries and the order still exists.
- `Purchase` is not created on submit. It is created when the status becomes the configured purchase status.

## Security

- Order and contact posts without a CSRF token fail.
- The order rate limiter returns 429 on the excess request.
- Upload validation rejects an SVG and an oversized file.
- The confirmation token for one order does not reveal another order.
- A sequential guess of `/commande/1` is a 404.

## What Phase 3 runs

`php artisan test` uses SQLite in memory. It covers placement, phone matching, delivery rejection, snapshots, rollback, the duplicate window, status transitions, revenue by `delivered_at`, the confirmation page, role access, the rate limit, the honeypot, and French and Arabic form copy.

`MARIADB_INTEGRATION=1 php artisan test --filter=MariaDb` reads `ecom_fash_wom_db_01` without refreshing it. `MariaDbSchemaTest` checks InnoDB, utf8mb4, `decimal(12,2)`, the status enum, and the unique order line. `MariaDbOrderConcurrencyTest` starts two PHP processes against that database. The same idempotency key produces one order. Two phones produce two references. The same phone, variant, and quantity inside the duplicate window produces one order. The test deletes the rows it creates.

SQLite does not prove the row locks. The concurrency result is the MariaDB run.

## What Phase 4 runs

`php artisan test` adds `tests/Feature/Admin/OperationsTest.php`. It checks an empty dashboard, delivered-only revenue dated by `delivered_at`, a reversed custom range, contact validation, the honeypot, the 3-per-10-minute limit, the public Livewire form, owner-only settings, encrypted token storage, order search, the print view, CSV export inside the panel, a guest miss on `/orders.csv`, the order notification payload, and refusal to delete a wilaya or commune that an order uses.

`MariaDbSchemaTest` now also checks `messages`, `settings`, `activity_logs`, and `notifications` for InnoDB and utf8mb4. It does not refresh the live database.

A live Meta HTTP call is still Phase 5. A Meta failure after several HTTP retries is not claimed here, because this phase does not call Meta.
