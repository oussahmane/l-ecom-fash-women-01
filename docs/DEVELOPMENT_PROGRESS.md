# Development progress

## Phase 0 — Inspection and planning

Completed 27 November 2026.

The repository was empty. PHP 8.5.12, Composer 2.11.2, Node 26.13.1, and npm 12.2.2 are installed. MariaDB 13.0.2 is the local server, and the application now uses `ecom_fash_wom_db_01`. PHP `gd` is not installed. `bcmath` and `exif` exist as modules and are not enabled.

Compatibility was checked against current package metadata:

- Laravel 13.44 supports PHP 8.3–8.5.
- Filament 5.12 supports Laravel 13 and Livewire 4.
- Livewire 4.4.10 supports Laravel 13.
- Spatie Translatable 6.15 supports Laravel 13 and requires PHP 8.4+.
- Spatie Permission 8.5.1 supports Laravel 13.
- Tailwind 4 ships in the Laravel skeleton.

The architecture, ERD, table specs, order lifecycle, deployment plan, and business rules are in `docs/`. Decisions D-01 through D-28 are in [ARCHITECTURE.md](ARCHITECTURE.md).

No business feature was claimed as done in this phase.

## Phase 1 — Foundation

Completed 27 November 2026 and reviewed before Phase 2.

Installed and locked in Phase 0, then built on here:

- `laravel/laravel` v13.11.0 with `laravel/framework` v13.44.1
- `filament/filament` v5.12.0, panel id `admin`, path `/admin`, login and password reset enabled, registration omitted
- `livewire/livewire` v4.4.10
- `spatie/laravel-translatable` 6.15.0
- `spatie/laravel-permission` 8.5.1
- Tailwind CSS 4.3.5 and Vite 8.4.0

What this phase added:

- `User::canAccessPanel()` requires the admin panel, an active account, a staff role, and `dashboard.access`.
- Roles owner, manager, and staff, with the permission matrix in [SECURITY.md](SECURITY.md). Seeded by `RoleAndPermissionSeeder`. No user rows are seeded.
- `php artisan app:create-admin` creates the first owner. It refuses to run once an owner exists. The password is prompted, or passed as an option, and is never written into source.
- French and Arabic storefront copy, Laravel validation, auth, pagination, and password strings. Public URLs are `/fr/` and `/ar/`. `/` redirects to the locale cookie or French. Arabic sets `dir="rtl"` and Noto Naskh Arabic.
- Public layout: header, mobile menu, language switcher, footer, buttons, form controls, loading state, and a storefront 404.
- Filament uses the store name, rosewood primary, self-hosted Outfit, a collapsible sidebar, profile locale, and a dashboard with no statistics. User management is limited to `users.manage`.
- Incremental migration `2026_11_27_163000_add_profile_columns_to_users_table` adds `users.locale`, `users.is_active`, and `users.last_login_at`. Applied to `ecom_fash_wom_db_01`. No database was dropped or reset.
- Feature tests cover panel access, roles, disabled registration, both locales, RTL, language switching, and the owner command. `tests/Feature/MariaDbSchemaTest.php` reads the live schema only when `MARIADB_INTEGRATION=1`.

### Not in this phase

- Catalog, products, categories, orders, customers, and messages.
- Dashboard numbers. The dashboard states that those modules come later.
- A real store name, phone, address, or social URL. `STORE_NAME` defaults to `Boutique` until the owner sets it. Social links stay hidden while their env values are empty.
- Content-Security-Policy. The other security headers are in place. The pixel policy waits for Phase 5.

## Phase 2 — Catalog

Completed 27 November 2026 and reviewed before Phase 3.

What this phase added:

- Incremental migrations `2026_11_27_190000_create_categories_table`, `190100_create_products_table`, `190200_create_product_images_table`, and `190300_create_product_variants_table`. Applied to `ecom_fash_wom_db_01`. No existing table was dropped, truncated, or rebuilt.
- `Category`, `Product`, `ProductImage`, and `ProductVariant`, with Spatie translations, soft deletes on categories and products, and policies for `categories.manage` and `products.manage`.
- Filament category and product resources. Products are created inactive and edited with variant and image relation managers. A category that still has products asks for a destination category before it is deleted.
- `CategorySeeder` inserts Robe, Pantalon, Jupe, Pull, Ensemble, Chemise, and Vest once. A second run does not overwrite an edited or deactivated row.
- Public pages: `/fr/products`, `/ar/products`, `/fr/categories/{slug}`, `/ar/categories/{slug}`, `/fr/products/{slug}`, `/ar/products/{slug}`. The slug is shared. Inactive or missing pieces return the storefront 404 with `noindex`.
- Variant selection is a Livewire component. The price shown is the selected row in `product_variants`.
- Uploads are validated and stored under `public/uploads` with a random filename. They are not resized, because PHP GD is not installed.
- Feature tests cover categories, products, variants, the storefront, and catalog authorization. The MariaDB schema test also checks InnoDB, utf8mb4, `decimal(12,2)`, and the variant unique key when `MARIADB_INTEGRATION=1`.

### Not in this phase

- The order form, cart, delivery fees, and stock quantities.
- Image resizing or metadata stripping.
- Dashboard order counts.

## Phase 3 — Ordering

Implemented 27 November 2026. Reviewed before Phase 4.

What this phase added:

- Incremental migrations from `2026_11_27_200000_create_wilayas_table` through `2026_11_27_200800_create_marketing_events_table`. Applied to `ecom_fash_wom_db_01`. No existing table was dropped, truncated, or rebuilt.
- `WilayaSeeder` inserts codes 01–69 with a null fee and delivery closed. A second run does not overwrite a fee or the deliverable flag. Communes are not seeded.
- `PlaceOrder` creates the customer, one order line, the pending status history, attribution, and a pending `OrderSubmitted` event in one transaction. Prices and the delivery fee come from the database through Brick Math. The confirmation URL uses a random token.
- Repeating an idempotency key returns the original order. The same phone, variant, and quantity within three minutes does the same while the order is pending. MariaDB deadlocks are retried.
- Filament wilaya, order, and customer resources. Staff update status only along the allowed edges. Corrective changes require `orders.correct` and a note. The order list exports the filtered rows without the token.
- The product page form is French and Arabic, including RTL. The confirmation page omits the phone number and the address.
- `routes/console.php` runs `queue:work --stop-when-empty` every minute and prunes failed jobs weekly. Mail is sent only when `ORDER_NOTIFY_EMAIL` is set. The Meta job marks the event skipped and does not call Meta.

### Not in this phase

- Dashboard revenue or order counts.
- The settings table, contact messages, and activity logs.
- A commune import. Staff add communes.
- Pixel, the consent banner, and the Meta HTTP client. Those stay in Phase 5.

## Phase 4 — Administration

Implemented 27 November 2026. Pending review before Phase 5.

What this phase added:

- Migrations `2026_11_27_210000_create_messages_table` through `2026_11_27_210300_create_notifications_table`, applied to `ecom_fash_wom_db_01`. No existing table was dropped, truncated, or rebuilt.
- Dashboard widgets for order counts, delivered revenue, charts, and recent activity. Counts use `created_at`. Revenue uses status `delivered` and `delivered_at`. Periods are today, yesterday, 7 days, 30 days, this month, last month, and a custom range. Chart series are a display of those totals.
- Order columns for the product, size, color, and quantity. Search covers reference, name, and phone. Filters cover status, wilaya, and dates. CSV stays a panel action and adds the product, variant, quantity, and wilaya. The print sheet reads snapshots.
- Customer list aggregates and a detail page. Matching still uses the normalized mobile number.
- Public French and Arabic contact form, rate limit, honeypot, and a message inbox with read, unread, and archive.
- Owner settings for the store name, contact, social links, SEO, footer, logo, favicon, share image, and Pixel ID. The Conversions API token is encrypted and is not sent.
- Activity rows for catalog, delivery, orders, settings, users, and messages. Staff can read the log and cannot change it.
- Database notifications for new orders and new messages. They are queued after commit.

### Not in this phase

- Pixel, the consent banner, and any Meta HTTP request. Phase 5 has not been started.
- A commune import. Staff add communes.
- Moving `ORDER_MAX_QUANTITY` or `ORDER_NOTIFY_EMAIL` into the settings table.

## Phase 5 — Marketing

Not started. Pixel, Conversions API, attribution, queue job. Specified in [META_INTEGRATION.md](META_INTEGRATION.md).

## Phase 6 — Professionalization

Not started. Copy, RTL pass, SEO, security headers, and the automated tests listed in [TESTING.md](TESTING.md).

## Phase 7 — Deployment

Not started. The procedure is written in [DEPLOYMENT.md](DEPLOYMENT.md) so later work does not depend on Redis or a daemon. It has not been executed on a host.

## Known gaps

- PHP `gd` is not installed. Catalog uploads are validated and stored as originals. Resizing, re-encoding, and metadata stripping wait for `php-gd`.
- MariaDB `ecom_fash_wom_db_01` has the framework tables, the permission tables, the user profile columns, the catalog tables, the order tables, and the Phase 4 tables `messages`, `settings`, `activity_logs`, and `notifications`. The seven categories and 69 wilayas are seeded. Delivery is closed on every wilaya. No administrator, product, customer, order, message, or setting row is seeded.
- Communes are empty until staff add them. Do not import an unverified list of 1,541 communes.
- Store name, phone, address, and social links are not known yet. The public name comes from `STORE_NAME`. Social links come from `STORE_INSTAGRAM_URL` and `STORE_FACEBOOK_URL` and stay hidden when empty.
- Product and category slugs are shared by `/fr` and `/ar`, as decided in D-13. Confirmation URLs are `/fr/commande/{token}` and `/ar/commande/{token}`.
