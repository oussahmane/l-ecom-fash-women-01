# Deployment

Target: cPanel shared hosting, Ubuntu, Apache or LiteSpeed, PHP-FPM, MariaDB 10.11 or newer, HTTPS. No root access, no Redis, no Docker, and no resident worker.

Production PHP must be 8.4 or 8.5. Laravel 13 accepts 8.3, and `spatie/laravel-translatable` 6.15 requires 8.4. In MultiPHP Manager, select 8.4 or 8.5 and enable `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `curl`, `fileinfo`, `gd`, `exif`, and `bcmath`.

## Layout

Keep the application outside the web root.

```text
/home/ACCOUNT/boutique/          Laravel root (artisan, app, vendor, .env)
/home/ACCOUNT/public_html/       contents of Laravel's public directory
```

If the host forces the site to live in `public_html`, put the Laravel root in `/home/ACCOUNT/boutique` and set the domain's document root to `/home/ACCOUNT/boutique/public`. That is the preferred cPanel setup when "document root" can be edited.

When the document root cannot be changed:

1. Upload the Laravel project to `/home/ACCOUNT/boutique`.
2. Copy `public/.htaccess`, `public/index.php`, and the built assets into `public_html`.
3. Edit `public_html/index.php` so the bootstrap paths point at `/home/ACCOUNT/boutique/bootstrap/app.php` and `/home/ACCOUNT/boutique/vendor/autoload.php`.
4. Do not copy `.env`, `app`, `vendor`, or `storage` into `public_html`.

## First install

On a machine with Composer and Node, from a clean checkout:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan filament:assets
```

Upload the project, including `vendor` and `public/build`, if the host cannot run Composer or Node. Prefer running Composer on the host when SSH or the cPanel terminal is available.

On the server:

```bash
cp .env.example .env
php artisan key:generate
```

Set `.env`:

```text
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com
APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr

DB_CONNECTION=mariadb
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=account_boutique
DB_USERNAME=account_boutique
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_HOST=localhost
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=...
MAIL_FROM_NAME="${APP_NAME}"
```

`mariadb` is Laravel's driver for this database. It uses the same `pdo_mysql` extension. `app:create-admin` creates the first owner after the migrations. It prompts for the password and does not store one in the repository.

```bash
php artisan migrate --force
php artisan app:create-admin
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

`storage:link` is still run because Laravel uses `storage/app/public` for Livewire temporary-adjacent public files if any are configured later. Catalog images are stored in `public/uploads` and do not depend on that symlink. If `storage:link` fails because `symlink()` is disabled, catalog images still work. Livewire temporary files stay on the private disk.

Create `public/uploads` with permissions `755` for directories and `644` for files. The directory contains an `.htaccess` that denies script execution.

## Cron

cPanel → Cron Jobs → once per minute:

```text
/usr/local/bin/php /home/ACCOUNT/boutique/artisan schedule:run >> /dev/null 2>&1
```

Use the PHP binary selected for 8.4 or 8.5. `which php` inside the cPanel terminal shows the path. Some hosts use `/opt/cpanel/ea-php84/root/usr/bin/php`.

`routes/console.php` schedules:

```text
php artisan queue:work --stop-when-empty --max-time=55 --tries=3
```

every minute without overlapping. That drains the database queue and exits. It is safe on shared hosting. Mail, the admin database notifications, and later Meta jobs use this queue. A missed cron delays them. It does not lose orders or contact messages, because those rows are committed before notifications are dispatched.

The scheduler also runs `php artisan queue:prune-failed --hours=168` weekly so `failed_jobs` does not grow forever. Leave `ORDER_NOTIFY_EMAIL` empty until a real desk address exists. `META_CAPI_ENABLED` stays false. Neither value is invented in the repository.

## HTTPS

Enable AutoSSL or the host's Let's Encrypt tool in cPanel. Force HTTPS with the host toggle or with these lines at the top of the public `.htaccess`, above Laravel's front-controller rules:

```apache
RewriteEngine On
RewriteCond %{HTTPS} !=on
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

Set `SESSION_SECURE_COOKIE=true` only after HTTPS works.

## Backups

1. cPanel Backup Wizard: full account backup on a schedule the host allows.
2. Database backup before every deploy:

```bash
mysqldump --single-transaction --quick --routines \
  -u DB_USERNAME -p DB_DATABASE > boutique-$(date +%F).sql
```

3. Copy `public/uploads` with the files. A database dump without that directory loses product photography.
4. Restore by importing the SQL file and copying `public/uploads` back, then `php artisan config:cache`.

## Deploying a new version

1. Dump the database and copy `public/uploads`.
2. Put the site in maintenance mode: `php artisan down`.
3. Upload the new release, keeping `.env` and `public/uploads`.
4. `composer install --no-dev --optimize-autoloader` when Composer is available.
5. `php artisan migrate --force`
6. `php artisan filament:assets`
7. Upload a fresh `public/build` if Node did not run on the server.
8. `php artisan optimize`
9. `php artisan up`

## Rollback

Keep the previous release directory. If a migration is backward-incompatible, restore the SQL dump, restore `public/uploads`, and point the document root back at the previous release. Do not edit production data by hand to "undo" a migration.

## Checks after deploy

- `https://example.com/up` returns 200.
- `/fr` renders the homepage.
- `/admin` shows the login form and no registration link.
- The owner can open `/admin/settings`. A manager or staff account receives 403.
- A test order on a deliverable wilaya creates one row and one history row.
- A contact message creates one `messages` row and does not create a public export file.
- Cron log or `jobs` emptying confirms the scheduler ran.
- `APP_DEBUG` is false by triggering a 404 and confirming the page hides the stack trace.
