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

`php artisan test` passed the two skeleton examples after the install. The storefront tests do not exist yet.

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
  Actions/Customers/UpsertCustomer.php
  Console/CreateAdminCommand.php
  Enums/OrderStatus.php
  Filament/Resources, Pages, Widgets
  Http/Controllers/Storefront
  Http/Middleware/SetLocale.php
  Http/Requests
  Jobs/Marketing/SendMetaConversion.php
  Models
  Policies
  Services/Catalog
  Services/Delivery/DeliveryQuote.php
  Services/Marketing/MetaConversionsClient.php
  Services/Marketing/MetaUserDataHasher.php
  Support/Money.php
lang/fr, lang/ar
resources/views/components
resources/views/storefront
resources/views/errors
routes/web.php
public/uploads
```

The skeleton directories `app/Http`, `app/Models`, `app/Providers/Filament`, `routes`, and `resources` already exist. The domain directories above are the target and are not created yet, apart from the Filament panel provider.

## Request flow

Public routes live under `{locale}` where locale is `fr` or `ar`. A middleware sets `App::setLocale` and the HTML `dir` attribute. Filament stays at `/admin`, outside that prefix, and uses the administrator's locale.

`PlaceOrder` is the single order writer. `TransitionOrderStatus` is the single status writer. Both open a transaction and append history. Notifications and Meta jobs are dispatched after commit.

`Support\Money` wraps `brick/math`, which is already installed with Laravel. It accepts decimal strings and integers and returns decimal strings. It does not accept floats.

## Storefront design system

Implemented in Phase 1 and Phase 2, not in the current welcome page.

- Background `#F6F3EE`, surface `#FFFCF8`, ink `#1A1814`, muted `#6F675E`, line `#E6E0D6`, accent `#6E3B3B` used for the order action.
- Self-hosted fonts: Fraunces for headings, Outfit for UI text, Noto Naskh Arabic for Arabic. No Google Fonts request at runtime. The skeleton's Instrument Sans setting is replaced when the layout is built.
- Tailwind spacing stays on a 4-pixel scale. Motion is limited to color, opacity, and small transforms.
- Logical properties (`ms`, `me`, `ps`, `pe`, `text-start`) so Arabic alignment flips with `dir="rtl"`.
- Product page: gallery and facts first, order form in reach, sticky mobile bar that scrolls to `#order-form`.
- Filament's default amber primary and the Filament information widget are scaffold leftovers. The widget is removed when the real dashboard is built. The primary color moves to the same ink and rosewood pair.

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
| D-27 | Wilayas are seeded inactive until a fee is set. Communes are imported from a reviewed CSV or created by staff |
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
| Filament panel has no `canAccessPanel` yet | No staff user is created until Phase 1 adds the check |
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
