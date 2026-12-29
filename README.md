# Chanse Clinic website

Public website and booking desk for Chanse Physician & Children's Clinic, Namulanda.
Laravel 13 with Blade, plain CSS and JavaScript, and MySQL 8, on PHP 8.4 with Node 22.12 or later.

## Run it locally

1. In Laragon, start MySQL and create a database called `chanse_clinic`.
2. `composer install && npm install`
3. `cp .env.example .env && php artisan key:generate`
4. `php artisan migrate --seed`
5. `npm run build`
6. `php artisan clinic:create-admin`
7. `php artisan serve`, then open http://localhost:8000. Staff sign in at `/admin`.

While working on styles or scripts, run `npm run dev` in a second terminal.

## Tests

`php artisan test` uses an in-memory SQLite database, so PHP needs `pdo_sqlite`. If it
is not enabled in php.ini: `php -d extension=pdo_sqlite vendor/bin/phpunit`

## Where things are

| Change | Where |
|---|---|
| Team, services and their photos | `/admin` |
| Visit requests, staff accounts, newsletter list | `/admin` |
| Phone numbers, email | `.env`, with defaults in `config/clinic.php`. On the live server, run `php artisan optimize` afterwards or nothing changes. |
| Booking options and how far ahead patients can book | `config/clinic.php` |
| Page wording | `resources/views/pages` |
| Colors and shadows, light and dark | `resources/css/tokens.css` |
| Layout | `resources/css/site.css` and `resources/css/admin.css` |
| Icons | Lucide lines in `components/sprite.blade.php`, full-color ones in `resources/views/pictures` |

`design/refined/` holds the approved design as static pages.

`old-site/` keeps the previous static website. Nothing in the Laravel site uses it. GitHub Pages still
shows it, through the forwarding `index.html` in the root. Once the new site is live, turn Pages off
in the repository settings and delete both.

## Go live

1. Point the domain at `public/`, with HTTPS on, and have the host redirect HTTP to HTTPS.
2. In `.env`, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://chansepc.com`, the database
   and `CLINIC_NOTIFICATION_EMAIL`. For email, set `MAIL_MAILER=smtp`, the `MAIL_*` server
   details and `MAIL_FROM_ADDRESS`; until then, alerts only go to the log.
   On the first install only, run `php artisan key:generate`. Never run it again.
3. `composer install --no-dev --optimize-autoloader`
4. Run `npm ci && npm run build`, or upload `public/build` if the host has no Node.
5. Let PHP write to `storage/`, `bootstrap/cache/` and `public/photos/`, then run
   `php artisan migrate --force --seed && php artisan optimize`. On the first install, also run
   `php artisan clinic:create-admin`. Repeat `optimize` after any change to `.env` or the code.
6. Add a cron job that runs every minute: `php /path/to/site/artisan schedule:run`.
   Alert emails depend on it.
7. Back up the database and `public/photos/uploads` daily. Keep `APP_KEY` somewhere safe and separate: without it,
   patients' notes cannot be read, even from a backup.
8. Point an uptime monitor at `/up`.

9. If the host puts a proxy or CDN in front of the site, set `TRUSTED_PROXIES`, or every visitor
   will share one booking limit.
10. Check that `/.env` and `/.git/config` both answer 404, and that `http://` addresses move to `https://`.
11. Before announcing the site, book a visit, check that the alert email arrives, and open a wrong
    address: it must show the clinic's own "not found" page, not a debug page.

PHP's `upload_max_filesize` should be at least 6M and `post_max_size` 8M.
