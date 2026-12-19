# Auditoria Noturna

My entry for the Papo de Dev RJ Christmas Hackathon 2026 (theme: public safety).

You walk a street at night, in a group or on the route you already take, and mark what makes it feel unsafe: a broken street light, a blind corner, an isolated bus stop. The app turns those points into a score for the area and a request for each city body that can fix them. A few months later you walk the same street again and compare.

It follows the women's safety audit method created by METRAC and promoted by UN-Habitat and UN Women. The spec is in [docs/spec.md](docs/spec.md) and the decisions in [docs/decisions.md](docs/decisions.md).

Work in progress. The full README (answers, bibliography, AI use) comes before submission on 2026-12-21.

## Running locally

You need PHP 8.3 or newer with the `pdo_sqlite`, `mbstring` and `intl` extensions, and Composer.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Then open http://localhost:8000. Location from the phone only works over HTTPS or on localhost. Without it, a point can use a typed reference instead.

Tests use an in-memory SQLite database:

```sh
php artisan test
```

## Configuration

Every variable is described in [.env.example](.env.example). In production, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` with `https://`, and the MySQL connection created in cPanel. Never commit `.env`.

Against abuse, each visitor can start `LIMIT_AUDITS_PER_HOUR` audits an hour and send `LIMIT_WRITES_PER_MINUTE` points or other changes a minute, and forms carry a hidden field that only bots fill in. The limiter keys on a hash of the IP made with `APP_KEY`, which expires with the window, and no IP is saved with an audit. If the site sits behind a proxy, put its ranges in `TRUSTED_PROXIES`. Otherwise every visitor shows up with the proxy's IP and they all share one limit.

With `APP_DEMO=true`, `php artisan demo:load` creates a made-up audit of a made-up street and a re-audit a month later, and the home page links to it ("Ver um exemplo"). Every page of the example says the data is fictitious, its points have no coordinates, and nobody can edit or redo it. The deploy runs the command each time, which replaces the old example. With the flag off, it does nothing.

## Deploying to HostGator

The account is shared hosting with cPanel, so there's no Docker, but it has SSH on port 2222. The [Deploy workflow](.github/workflows/deploy.yml) runs only when started by hand. It installs the dependencies without dev packages, sends the app to `~/auditoria` and `public/` to `~/public_html` over SSH, points `public_html/index.php` at `../auditoria`, and then runs `php artisan migrate --force` and `php artisan optimize` on the server. `.env` and `storage/` stay where they are between deploys.

It needs these repository secrets: `SSH_HOST`, `SSH_PORT`, `SSH_USER`, `SSH_KEY` (the private half of a key pair made only for deploys, with the public half authorized in cPanel under SSH Access) and `SSH_KNOWN_HOSTS` (the output of `ssh-keyscan -p 2222 <host>`). On the server, plain `php` is 8.3, so the workflow calls cPanel's PHP 8.4 (`/opt/cpanel/ea-php84/root/usr/bin/php`), the same version the site runs on. The repository variable `PHP_BIN` overrides that path.

On the server, once:

1. Create the MySQL database and user in cPanel.
2. Create `~/auditoria/.env` from `.env.example`, with the MySQL details and an `APP_KEY` (run `php artisan key:generate --show` locally and paste the value). The workflow stops if this file is missing.

## Backups

`php artisan backup:database` writes a gzipped SQL dump to `storage/app/backups/` and keeps the last 7. It's plain PHP, not `mysqldump`, so it works on shared hosting. The deploy installs a cron job that runs it every day at 04:00 (server time). The folder survives deploys. To restore, import the file in phpMyAdmin, or run `gunzip -c backup-....sql.gz | mysql <database>`. The tests restore a backup into an empty database and compare it with the original.

## Open311

Published audits can be read through [Open311 GeoReport v2](https://wiki.open311.org/GeoReport_v2/), in JSON only:

- `GET /open311/v2/services.json`: one service per checklist category
- `GET /open311/v2/requests.json`: points from published audits, filterable by `service_code`, `service_request_id`, `status`, `start_date` and `end_date`
- `GET /open311/v2/requests/{id}.json`: a single point

Coordinates are rounded to three decimals (about 100 m), and notes and typed references are left out. Every point has the status `open`, because the app has no way to know when the city fixed something.

## Adapting the checklist

The categories, their questions and the city body each one goes to live in [config/checklist.php](config/checklist.php). Edit that file to use the app in another city or group; nothing else needs to change.

## Stack

PHP 8.4, Laravel 13, Blade, MySQL (SQLite in development and tests).
