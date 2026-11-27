# Architecture

## Repository assessment

The workspace was empty on 27 November 2026. There was no existing application to preserve.

The official Laravel 13 skeleton (`laravel/laravel` v13.11.0) is installed at the project root, then the packages below were required and locked. `composer.lock` and `package-lock.json` are both present.

Verified install:

| Package | Locked version |
| --- | --- |
| php | 8.5.12 locally; constraint `^8.3` |
| laravel/framework | v13.44.1 |
| filament/filament | v5.12.0 |
| livewire/livewire | v4.4.10 |
| spatie/laravel-translatable | 6.15.0 |
| spatie/laravel-permission | 8.5.1 |
| phpunit/phpunit | 12.5.45 |
| tailwindcss | 4.3.5 |
| vite | 8.4.0 |
| @tailwindcss/vite | 4.3.5 |
| laravel-vite-plugin | 3.2.1 |

Filament 5.12 requires Livewire 4 and supports Laravel 13 from Filament 5.4 onward. Spatie Translatable 6.15 requires PHP 8.4+ and Laravel 12 or 13. This machine is PHP 8.5, so that constraint is satisfied. A cPanel host must offer PHP 8.4 or 8.5 if this package set stays. Laravel itself accepts PHP 8.3, but `spatie/laravel-translatable` 6.15 does not. That is an intentional compatibility choice: translations stay on the maintained Spatie release, and the host must be PHP 8.4+.

`php artisan test` covers authentication, authorization, localization, and the storefront shell. The suite uses SQLite in memory. `MARIADB_INTEGRATION=1 php artisan test --filter=MariaDbSchemaTest` reads `ecom_fash_wom_db_01` without migrating or writing.

MariaDB 13.0.2 is the local server. The application connects to `ecom_fash_wom_db_01` with Laravel's `mariadb` driver. The database charset is `utf8mb4_unicode_ci`. Tests remain SQLite in memory.

PHP extensions loaded and required by Laravel: ctype, curl, dom, fileinfo, filter, hash, mbstring, openssl, pdo_mysql, session, tokenizer, xml, intl, zip. `bcmath.so` and `exif.so` are installed on disk and not enabled. `gd` is not installed. Image re-encoding waits for `php-gd`.

Laravel Boost is not installed. The skeleton's agent bootstrap asked for it. It is a local AI helper, not part of the store, and it is outside the approved stack.

The abandoned package `filament/spatie-laravel-translatable-plugin` stops at Filament 3. The community fork `lara-zeus/spatie-translatable` supports Filament 5. This project does not depend on it. Admin translation tabs will be a small form schema on top of Spatie, which keeps the admin supply chain to Filament and Spatie.

## Application shape

One Laravel application. Blade renders the public HTML so product content is present without JavaScript. Livewire handles variant selection, delivery quotes, and the order form. Filament handles the back office. Business writes go through action classes, not through controllers or Blade.

```text
app/
  Actions/Orders/PlaceOrder.php
  Actions/Orders/TransitionOrderStatus.php
  Authorization/PermissionMatrix.php
  Console/Commands/CreateAdminCommand.php
  Enums/StaffRole.php
  Filament/Pages/Dashboard.php
  Filament/Pages/EditProfile.php
  Filament/Resources/Users
  Filament/Resources/Categories
  Filament/Resources/Products
  Http/Controllers/Storefront/HomeController.php
  Http/Controllers/Storefront/ProductIndexController.php
  Http/Controllers/Storefront/ProductController.php
  Http/Controllers/Storefront/CategoryController.php
  Http/Controllers/Storefront/ConfirmationController.php
  Catalog/ImageStorage.php
  Catalog/ReassignCategoryProducts.php
  Livewire/Storefront/VariantPicker.php
  Http/Middleware/SetLocale.php
  Http/Middleware/SetAdminLocale.php
  Http/Middleware/SecurityHeaders.php
  Http/Middleware/CaptureAttribution.php
  Models/User.php
  Models/Wilaya.php
  Models/Commune.php
  Models/Customer.php
  Models/Order.php
  Models/OrderItem.php
  Models/OrderStatusHistory.php
  Models/MarketingAttribution.php
  Models/MarketingEvent.php
  Models/Category.php
  Models/Product.php
  Models/ProductImage.php
  Models/ProductVariant.php
  Policies/UserPolicy.php
  Policies/CategoryPolicy.php
  Policies/ProductPolicy.php
  Policies/OrderPolicy.php
  Policies/WilayaPolicy.php
  Policies/CommunePolicy.php
  Policies/CustomerPolicy.php
  Support/LocaleUrl.php
  Support/Money.php
  Support/AlgerianMobile.php
  Support/UniqueSlug.php
lang/fr, lang/ar
resources/views/components
resources/views/storefront
resources/views/errors
resources/views/filament/dashboard
routes/web.php
public/fonts
public/uploads
```

Controllers stay thin. Filament resources cover users, categories, products, wilayas, orders, and customers. Orders and customers cannot be created in the admin. The Meta HTTP client is not in the tree. `SendMetaConversion` only marks the stored event skipped.

## Localization

French is the default (`config/app.php` locale and fallback). Arabic is the second locale.

- `GET /` redirects to `/fr` or `/ar`. The choice is the `locale` cookie when its value is `fr` or `ar`, otherwise French.
- Public pages live under `/{locale}` with `whereIn` limited to those two values. `SetLocale` sets the application locale and queues the `locale` cookie for one year.
- The language switcher replaces the first path segment and keeps the query string. Product and category URLs are `/{locale}/products/{slug}` and `/{locale}/categories/{slug}`. The slug is shared, so `/fr/products/robe-elegante` and `/ar/products/robe-elegante` are the same piece.
- `dir` is `rtl` when the locale is `ar`, and `ltr` otherwise. The Arabic document uses Noto Naskh Arabic for body and display text. French display text uses Fraunces. UI text uses Outfit.
- A missing public URL renders `errors.404` inside the storefront layout. If the first segment is `fr` or `ar`, that locale is used. `/admin` 404s stay with Filament.
- Validation, auth, password, and pagination strings are real translations in `lang/fr` and `lang/ar`. The validation files follow Laravel-Lang MIT commit `8d5af55156159255a8df79d7a6ff9179a184cef5`. Store and admin copy is written for this shop. No placeholder translations are shipped.
- The panel does not use the public prefix. `SetAdminLocale` reads `users.locale` after authentication.

## Layouts

The public shell is `resources/views/layouts/storefront.blade.php`. It includes the header, the mobile menu, the language switcher, the main region, and the footer. Social links render only when `STORE_INSTAGRAM_URL` or `STORE_FACEBOOK_URL` is set. Reusable pieces are `x-button`, `x-language-switcher`, `x-form.input`, `x-form.textarea`, `x-form.select`, and `x-loading`.

The admin shell is the Filament panel. Brand text is `config('store.name')`. The primary color is `#6E3B3B`. Outfit and Noto Naskh Arabic are self-hosted from `public/fonts/brand.css` through Filament's local font provider, so the panel does not call a font CDN. The sidebar collapses on desktop. Navigation contains the dashboard, the catalog, commandes for `orders.view`, livraison for `delivery.manage`, and Utilisateurs for `users.manage`. The dashboard view is `resources/views/filament/dashboard/home.blade.php`. It greets the signed-in person and does not show revenue or order counts. Profile editing includes the locale.

## Request flow

Public routes live under `{locale}` where locale is `fr` or `ar`. A middleware sets `App::setLocale` and the HTML `dir` attribute. Filament stays at `/admin`, outside that prefix, and uses the administrator's locale.

`PlaceOrder` is the single order writer. `TransitionOrderStatus` is the single status writer. Both open a transaction and append history. Notifications and Meta jobs are dispatched after commit.

`Support\Money` wraps `brick/math`, which is already installed with Laravel. It accepts decimal strings and integers and returns decimal strings. It does not accept floats. Catalog display uses a non-breaking space for thousands, a comma for a non-zero fraction, and the suffix `DZD`.

`Catalog\ImageStorage` checks size, MIME type via `finfo`, and dimensions via `getimagesize`. It stores the original file on the `uploads` disk (`public/uploads`). It does not re-encode. `php-gd` is not installed.

`Livewire\Storefront\VariantPicker` keeps the selected size and color and loads the matching active variant from the database when it renders. It has no price property. The order form on that component posts to `PlaceOrder`. Quantity, the wilaya fee, and the total are calculated on the server with `Support\Money`.

## Storefront design system

The public layout uses these tokens in `resources/css/app.css`:

- Background `#F6F3EE`, surface `#FFFCF8`, ink `#1A1814`, muted `#6F675E`, line `#E6E0D6`, rosewood `#6E3B3B` and `#562E2E` for the order action.
- Self-hosted fonts: Fraunces for French headings, Outfit for UI text, Noto Naskh Arabic for Arabic. Storefront faces are bundled by Vite from `@fontsource`. The panel uses the same faces from `public/fonts`. No Google Fonts request at runtime.
- Tailwind spacing stays on a 4-pixel scale. Motion is limited to color and opacity.
- Logical properties (`start`, `end`, `text-start`) so Arabic alignment flips with `dir="rtl"`.
- The homepage is the house introduction, the active categories, featured products, new arrivals, and an empty contact statement. The collection sentence stays when no piece is published. It does not invent products or contact details.
- The product page renders the gallery, title, description, variant picker, and the order form. A sticky order button on small screens scrolls to the form. There is no cart.

## Decisions

| ID | Decision |
| --- | --- |
| D-01 | Laravel 13, Filament 5.12, Livewire 4.4, Tailwind 4, PHPUnit 12, PHP 8.4+ in production because of Spatie Translatable |
| D-02 | No cart. One order line, enforced by a unique `order_items.order_id` |
| D-03 | No inventory |
| D-04 | `DECIMAL(12,2)` and brick/math |
| D-05 | DZD, Western digits in both locales |
| D-06 | Customer identity is the normalized mobile number |
| D-07 | Delivery fee per wilaya. 69 wilayas. Communes are address data |
| D-08 | `Purchase` fires at the configured status, default Delivered |
| D-09 | `OrderSubmitted` is a custom event on successful create |
| D-10 | Pixel and CAPI run only after consent. Both ship disabled |
| D-11 | Human reference plus a separate confirmation token |
| D-12 | Idempotency key and a three-minute duplicate window |
| D-13 | Locale-prefixed URLs and one shared slug |
| D-14 | French default, Arabic RTL |
| D-15 | Roles owner, manager, staff |
| D-16 | No public registration |
| D-17 | Public images in `public/uploads`, so cPanel does not need a storage symlink |
| D-18 | Inactive products return 404 with an unavailable view |
| D-19 | A product cannot be activated without an active variant |
| D-20 | Category deletion reassigns products first |
| D-21 | Soft-delete products and categories. Do not delete orders |
| D-22 | Revenue uses delivered orders and `delivered_at` |
| D-23 | Database queue and scheduler cron. No resident worker and no Redis |
| D-24 | Build Vite assets before upload. The server does not need Node |
| D-25 | Homepage blocks and legal pages are structured settings, not a page builder |
| D-26 | No customer email field. Admin mail is optional and queued |
| D-27 | Wilayas are seeded with a null fee and delivery closed. A fee does not open delivery by itself. Communes are created by staff. No commune file is imported |
| D-29 | `ORDER_MAX_QUANTITY` and `ORDER_NOTIFY_EMAIL` stay in config. Store name, contact, social links, SEO, footer, logo, and the Pixel ID live in `settings`. The Conversions API token is encrypted there and is not sent. Meta HTTP stays off |
| D-30 | Status and payment method are database enums. This Laravel release has no schema check builder |
| D-28 | Laravel Boost and the Filament translation plugin are not dependencies |

## Risks

| Risk | Response |
| --- | --- |
| Shared hosts still on PHP 8.3 | Host must provide 8.4 or 8.5. Documented in deployment. Do not downgrade Translatable to an unmaintained major to chase 8.3 |
| `php-gd` missing locally and possibly on the host | Block image derivatives until GD is installed. Do not pretend re-encoding works |
| Local MariaDB is ahead of the 10.11 production target | Keep SQL valid on MariaDB 10.11. Run the test suite against MariaDB before launch, in addition to SQLite |
| 1,541 communes and the April 2026 wilaya split are easy to get wrong | Seed wilaya codes from a list checked against the Journal officiel. Accept communes only from a reviewed import or manual entry. Delivery stays off until fees exist |
| Consent reduces Meta match rate | Accepted. Documented for the media buyer. The owner can enable CAPI only after agreeing to the privacy note |
| `Purchase` on delivery is later than media buyers expect | The status trigger is a setting. The default matches cash collected. The confirmation page does not emit `Purchase` |
| A user row without a role could reach `/admin` | `canAccessPanel()` requires an active staff role and `dashboard.access`. Registration is off |
| Node 26 is newer than many Vite guides | The lockfile installed Vite 8.4 and Tailwind 4.3 cleanly. Rebuild if a later Node change breaks the build |
| cPanel `symlink()` disabled | Avoided by storing public images under `public/uploads` |
| cPanel has no long-running process | `schedule:run` every minute invokes `queue:work --stop-when-empty` |
| SQLite tests hiding MariaDB issues | Run the suite against MariaDB once before launch |
| Third-party admin plugins | Not added. Revisit only if hand-built translation tabs become a maintenance problem |

## Layering rules

- Controllers and Livewire components validate through form requests or Livewire rules, then call an action.
- Actions return models or a result object. They do not return views.
- Blade does not query the database.
- Filament resources do not duplicate order arithmetic. They call `TransitionOrderStatus` and the catalog actions.
- Configuration that the shop owner should change is a setting, not a constant in PHP.
