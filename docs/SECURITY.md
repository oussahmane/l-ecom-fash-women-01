# Security

## Authentication

- Administrators are `users` rows. Customers do not have accounts.
- Filament login is mounted at `/admin`. Registration is not enabled.
- `User` must implement Filament's panel access check: the user is active and has the owner, manager, or staff role. This check is a Phase 1 task and is not in the scaffold yet. No administrator account exists yet.
- The first account is created with `php artisan app:create-admin`, which will be added in Phase 1. It prompts for name, email, and password and assigns `owner`.
- Passwords use Laravel's hashed cast.
- Login attempts use Filament's rate limiting.
- Password reset, when added, is available only to existing staff email addresses.

## Authorization

Spatie Laravel Permission, guard `web`. Policies call permissions. Filament resources authorize through those policies.

| Permission | Owner | Manager | Staff |
| --- | --- | --- | --- |
| products.manage | yes | yes | |
| categories.manage | yes | yes | |
| delivery.manage | yes | yes | |
| orders.view | yes | yes | yes |
| orders.update | yes | yes | yes |
| orders.correct | yes | | |
| customers.view | yes | yes | yes |
| messages.manage | yes | yes | yes |
| pages.manage | yes | yes | |
| settings.manage | yes | | |
| marketing.manage | yes | | |
| users.manage | yes | | |

`marketing.manage` is the only permission that can read or replace the Conversions API token.

## Request integrity

- CSRF protection stays on the web middleware group.
- Form requests validate every order, contact, and admin write.
- Eloquent and the query builder are the only data access paths. Raw SQL, if a check constraint needs it, is a static string in a migration.
- Route models for public products resolve active, non-deleted rows. Inactive products are handled by the 404 path in the business rules.
- Confirmation pages query by `access_token`, not by numeric id.
- Admin order routes are behind Filament authentication. Ids in the admin are not a public IDOR surface.

## Money and identity

- Unit price, fee, and total are loaded inside the order transaction from locked rows.
- Phone numbers are normalized before lookup so `0550...` and `+213550...` hit one customer.
- Idempotency keys and the duplicate window are enforced with unique indexes plus the application checks.

## Uploads

- Product, category, logo, and favicon uploads accept JPEG, PNG, and WebP only.
- Maximum size 4 MB. Maximum edge 6000 px. Product images minimum edge 600 px.
- SVG is rejected.
- Stored names are random. The original filename is discarded.
- Files live in `public/uploads`, which is web-accessible on purpose.
- An `.htaccess` in that directory denies PHP execution, for Apache and LiteSpeed.
- Re-encoding through GD strips embedded metadata. GD is therefore required before the upload features are turned on. `exif` should be enabled as well.
- Livewire temporary uploads use the private local disk and are cleaned by the framework.

## Session, cookies, and errors

Production environment:

- `APP_DEBUG=false`
- `APP_ENV=production`
- `SESSION_ENCRYPT=true`
- `SESSION_SECURE_COOKIE=true`
- `SESSION_SAME_SITE=lax`
- HTTPS only

A security-headers middleware sets `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: SAMEORIGIN`, and a Content-Security-Policy that allows the storefront, Livewire, and `connect.facebook.net` only after consent loads the pixel. The policy is added with the layout, not before the pixel design exists, so it is not a false sense of coverage today.

Validation errors are shown to visitors. Exception details are logged, not rendered, when debug is off.

## Secrets

- `.env` is not committed.
- The Meta token uses Laravel's `encrypted` cast in `settings.secret`.
- Public Blade views receive the Pixel ID only. They do not receive the token.
- Log formatters must not print the token. The Meta client redacts query strings before logging.

## Rate limits

| Action | Limit |
| --- | --- |
| Place order, per IP | 5 per minute |
| Place order, per phone | 3 per hour |
| Contact form, per IP | 3 per 10 minutes |
| Admin login | Filament default limiter |

## Backups

cPanel backups are the supported restore path, plus a documented `mysqldump` command in [DEPLOYMENT.md](DEPLOYMENT.md). Uploads under `public/uploads` must be included in the file backup because they are not in the database.

## Current gap

The installed panel can accept any future `users` row until `canAccessPanel` and the roles exist. Do not create a staff account before that check is merged.
