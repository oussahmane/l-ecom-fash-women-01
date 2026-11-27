# Security

## Authentication

- Administrators are `users` rows. Customers do not have accounts.
- Filament login is mounted at `/admin/login`. There is no registration page and no public account route. `GET /admin/register` returns 404.
- `User` implements `Filament\Models\Contracts\FilamentUser`. `canAccessPanel()` allows the request only when all of these are true: the panel id is `admin`, `is_active` is true, the user has the owner, manager, or staff role, and the user has `dashboard.access`.
- A guest who opens `/admin` or `/admin/users` is redirected to `/admin/login`. An authenticated user who fails `canAccessPanel()` receives 403, including a direct request to those URLs.
- Password reset is enabled for an existing staff email. Filament does not reveal whether the address exists. Reset does not create an account.
- Passwords use Laravel's hashed cast. `Password::defaults()` requires at least 12 characters. The factory password used in tests is the framework's hashed `password` string and is not a production credential.
- Login attempts use Filament's rate limiter. A successful login records `users.last_login_at`.
- The administrator's `locale` (`fr` or `ar`) is applied by `SetAdminLocale` after authentication. Arabic renders the panel with `dir="rtl"`.

### First owner

No administrator is seeded. Create the first one on the server, after migrations:

```bash
php artisan app:create-admin
```

The command seeds roles and permissions, then prompts for the name, email, and password, and asks for the password again. It assigns `owner` and does not print the password. Non-interactive use passes `--name`, `--email`, and `--password`. Do not put that password in a committed file. The command stops if an owner already exists, so it cannot be used to add a second account or to replace the password. Further accounts are created by the owner in `/admin/users`.

The last owner cannot be deleted, deactivated by themselves, or demoted. An owner cannot delete their own row.

## Authorization

Spatie Laravel Permission, guard `web`. Policies call permissions. Filament resources authorize through those policies.

| Permission | Owner | Manager | Staff |
| --- | --- | --- | --- |
| dashboard.access | yes | yes | yes |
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

`App\Http\Middleware\SecurityHeaders` sets `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, and `X-Frame-Options: SAMEORIGIN` on the storefront and the panel. Content-Security-Policy is not set yet. It will be added with the pixel work, so the header is not a false sense of coverage today.

Validation errors are shown to visitors. Exception details are logged, not rendered, when debug is off.

## Secrets

- `.env` is not committed.
- The Meta token uses Laravel's `encrypted` cast in `settings.secret`.
- Public Blade views receive the Pixel ID only. They do not receive the token.
- Log formatters must not print the token. The Meta client redacts query strings before logging.

## Rate limits

| Action | Limit |
| --- | --- |
| Place order, per IP | 5 per minute. A replay of an existing idempotency key does not consume this limit |
| Place order, per phone | 3 per hour. The same replay exception applies |
| Contact form, per IP | 3 per 10 minutes |
| Admin login | Filament default limiter |

## Backups

cPanel backups are the supported restore path, plus a documented `mysqldump` command in [DEPLOYMENT.md](DEPLOYMENT.md). Uploads under `public/uploads` must be included in the file backup because they are not in the database.

## Current gap

Panel access is enforced. No owner row is created by the application itself. Run `app:create-admin` once, on the machine that holds the database, when an operator is ready to hold that password.

Catalog, delivery, order, customer, and message resources use the permissions above. Staff can view and update orders, view customers, and manage messages. Staff cannot open delivery settings, store settings, or record a corrective status. Managers can manage delivery and cannot use `orders.correct`, `settings.manage`, `marketing.manage`, or `users.manage`. Settings, including the encrypted Conversions API token, are owner-only. Activity logs are visible to anyone with `dashboard.access` and have no create, edit, or delete page.

The public confirmation page is authorized by the 64-character token only. A reference or numeric id is not a URL. The order form does not accept a price, a delivery fee, or a total. CSV export is a panel action on the order list. It is not a public URL and it omits the confirmation token. A hidden honeypot field rejects scripted contact posts. The contact limit is 3 requests per 10 minutes per IP after validation. The Meta HTTP client is still a later phase.
