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

Started 27 November 2026. The install steps below are done. Localization, roles, the design system, and the admin access check are not done.

Installed and locked:

- `laravel/laravel` v13.11.0 with `laravel/framework` v13.44.1
- `filament/filament` v5.12.0, panel id `admin`, path `/admin`, login enabled, registration omitted
- `livewire/livewire` v4.4.10
- `spatie/laravel-translatable` 6.15.0
- `spatie/laravel-permission` 8.5.1, config and migration published
- Tailwind CSS 4.3.5 and Vite 8.4.0, `package-lock.json` written

`php artisan test`: 2 passed (skeleton examples). Framework and permission migrations are applied to `ecom_fash_wom_db_01`.

Files created by the installer, beyond the docs:

- Laravel skeleton
- `app/Providers/Filament/AdminPanelProvider.php`
- `bootstrap/providers.php` registers the panel
- `config/permission.php`
- `database/migrations/2026_11_27_160914_create_permission_tables.php`
- `composer.json`, `composer.lock`, `package-lock.json`

The public homepage is still Laravel's welcome view. The Filament dashboard still contains the default account widget and Filament information widget. Those are scaffold, not the store.

### Remaining in this phase

- Add `canAccessPanel`, `locale`, and `is_active` on users.
- Seed roles and permissions.
- Add `app:create-admin`.
- Set the locale middleware, `lang/fr`, `lang/ar`, and the RTL document shell.
- Replace the welcome page with the storefront layout and design tokens.
- Point `.env.example` at the MariaDB production shape. Done: local `.env` uses `ecom_fash_wom_db_01`.
- Remove the Filament information widget when the first real dashboard page lands.
- Run migrations on the configured database.

## Phase 2 — Catalog

Not started. Categories, products, images, variants, activation rules, and the public shop.

## Phase 3 — Ordering

Not started. Product page, order action, delivery fees, confirmation page.

## Phase 4 — Administration

Not started. Dashboard metrics, order operations, customers, messages, settings.

## Phase 5 — Marketing

Not started. Pixel, Conversions API, attribution, queue job. Specified in [META_INTEGRATION.md](META_INTEGRATION.md).

## Phase 6 — Professionalization

Not started. Copy, RTL pass, SEO, security headers, and the automated tests listed in [TESTING.md](TESTING.md).

## Phase 7 — Deployment

Not started. The procedure is written in [DEPLOYMENT.md](DEPLOYMENT.md) so later work does not depend on Redis or a daemon. It has not been executed on a host.

## Known gaps

- No staff access check yet. Do not create an administrator until it exists.
- No GD, so image processing is not available on this machine.
- MariaDB database `ecom_fash_wom_db_01` is connected. Schema work beyond the framework tables has not started.
- Wilaya and commune reference data are not seeded. They need a list checked against the Journal officiel and a reviewed commune import.
- Store name, phone, address, and social links are not known yet. They will be empty settings, not invented contact details.
