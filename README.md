# Women's fashion direct-order store

Commercial storefront and administration for an Algerian women's clothing business. Customers order from the product page. There is no shopping cart and no online payment. Payment is cash on delivery.

French is the default language. Arabic is supported with a right-to-left layout.

## Status

Phase 0 is complete and the application foundation is installed. The storefront, catalog, and order flow are not built yet. See [docs/DEVELOPMENT_PROGRESS.md](docs/DEVELOPMENT_PROGRESS.md).

## Stack

| Layer | Choice |
| --- | --- |
| PHP | 8.3–8.5 (developed on 8.5.12) |
| Framework | Laravel 13.44 |
| Admin | Filament 5.12 |
| Storefront interactivity | Livewire 4.4, Alpine.js where a small behavior is needed |
| Styling | Tailwind CSS 4, Vite 8 |
| Translations | Spatie Laravel Translatable |
| Permissions | Spatie Laravel Permission |
| Database | MariaDB 10.11 or newer, InnoDB, `utf8mb4` |
| Tests | PHPUnit 12 |
| Queue | Database queue, run from cPanel cron |

## Documentation

| Document | Purpose |
| --- | --- |
| [docs/PROJECT_REQUIREMENTS.md](docs/PROJECT_REQUIREMENTS.md) | What the business requires |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Structure, decisions, and risks |
| [docs/DATABASE.md](docs/DATABASE.md) | Table specifications |
| [docs/ERD.md](docs/ERD.md) | Entity relationships |
| [docs/BUSINESS_RULES.md](docs/BUSINESS_RULES.md) | Rules the code must enforce |
| [docs/ORDER_WORKFLOW.md](docs/ORDER_WORKFLOW.md) | Direct ordering and status lifecycle |
| [docs/META_INTEGRATION.md](docs/META_INTEGRATION.md) | Pixel, Conversions API, attribution |
| [docs/SECURITY.md](docs/SECURITY.md) | Security controls |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | cPanel shared hosting |
| [docs/TESTING.md](docs/TESTING.md) | Test plan and current results |
| [docs/DEVELOPMENT_PROGRESS.md](docs/DEVELOPMENT_PROGRESS.md) | Phase log |

## Local commands

```bash
composer install
npm install
php artisan migrate
php artisan test
npm run dev
php artisan serve
```

Local and production both use MariaDB. The configured database is `ecom_fash_wom_db_01`. Automated tests still use SQLite in memory. See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

Create the first administrator only with an artisan command. There is no public registration page.

```bash
php artisan app:create-admin
```

The command asks for the name, email, and password. It creates one owner and stops if an owner already exists. Do not commit the password.

## Before go-live

- Install and enable PHP `gd` and `exif` on the server.
- Point the application at MariaDB.
- Replace placeholder store name and contact details.
- Enter delivery fees for the wilayas the business actually serves.
- Import or create the communes used at checkout.
- Set the Meta Pixel ID only after the consent behavior in [docs/META_INTEGRATION.md](docs/META_INTEGRATION.md) is accepted.
