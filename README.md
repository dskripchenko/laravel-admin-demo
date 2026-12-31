# Laravel Admin — demo and documentation site

> 🌐 **English** · [Русский](docs/ru/README.md)

The public showcase of [dskripchenko/laravel-admin](https://github.com/dskripchenko/laravel-admin):
a Laravel 13 application whose admin panel *is* the documentation site.

- **A live panel** with a demo shop (category tree, products with images,
  customers, orders with a status flow) and a blog (Markdown posts, categories,
  tags, authors) — a few thousand records, the same on every reset. The
  System pages of the sister packs come with a week of history: failed jobs
  to retry, batches, health checks, telemetry and the audit log.
- **The documentation inside the admin.** The Markdown the package ships in
  `vendor/dskripchenko/laravel-admin/docs/{en,ru}` is rendered by
  `Layout::markdown()` in the panel's current language, with links between
  pages kept in the panel and an "Edit on GitHub" button.
- **The sister packs at work.** Orders run as a process
  ([laravel-admin-process](https://github.com/dskripchenko/laravel-admin-process):
  a diagram, what each order waits for, two incidents to settle), a small wiki
  about the stand whose pages are also the help of screens
  ([laravel-admin-wiki](https://github.com/dskripchenko/laravel-admin-wiki)), and
  the mascot in the corner
  ([laravel-admin-mascot](https://github.com/dskripchenko/laravel-admin-mascot)),
  whose menu opens that help and the personal notes (read-only on the stand). The Administrator also hears the remarks about slow
  requests ([laravel-telemetry](https://github.com/dskripchenko/laravel-telemetry)).
- **A showcase** where every example screen shows the PHP that built it.
- **Demo mode**: one-click Administrator / Editor / Viewer accounts, read-only
  protection, a banner with a countdown to the hourly reset.
- **A landing page** at `/` (English/Russian, light/dark, plain Blade).

## Run locally

```bash
git clone https://github.com/dskripchenko/laravel-admin-demo
cd laravel-admin-demo
composer setup          # install, .env, key, SQLite, demo:reset
php artisan serve
```

Open http://localhost:8000 (landing) or http://localhost:8000/admin/login.
PHP 8.4+ with `gd`, `pdo_sqlite` and `intl`; no Node.

## Demo accounts

| Role | Email | Password | Can |
|---|---|---|---|
| Administrator | `admin@demo.test` | `demo` | Everything, including users and roles |
| Editor | `editor@demo.test` | `demo` | Catalog, blog, boards and the wiki |
| Viewer | `viewer@demo.test` | `demo` | Every section, read-only (`admin.*.view`) |

The accounts and their roles are defined in `config/demo.php` and created by
`database/seeders/AccessSeeder.php`. The login page shows them as "Sign in as …"
buttons when `ADMIN_DEMO=true`. With `ADMIN_DEMO_READONLY=true` (the default)
nobody — the administrator included — can change users, roles, settings,
profiles or passwords; demo records stay editable.

## Reset

```bash
php artisan demo:reset --force
```

Wipes the generated media, runs `migrate:fresh --seed`, republishes the admin
frontend and clears the cache (about five seconds on SQLite). The seed is
deterministic; dates are relative to today, so the dashboards always look
current.

The reset runs from the Laravel scheduler (`DEMO_RESET_CRON`, hourly by default;
empty disables it), together with the health checks and the telemetry
aggregation of the sister packs (`routes/console.php`). On a server, add the
usual cron entry and a queue worker:

```cron
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

```bash
php artisan queue:work --queue=high,default,low --tries=3   # under supervisord/systemd
```

The Docker image runs both for you.

## Where things are

| Path | What |
|---|---|
| `app/Providers/AdminServiceProvider.php` | Resources, screens and the whole menu |
| `app/Admin/Resources/{Shop,Blog}` | Products, categories, orders, customers; posts, categories, tags, authors |
| `app/Admin/Dashboards/ShopDashboard.php` + `app/Admin/Widgets` | The home dashboard |
| `app/Docs/DocsCatalog.php` | The documentation pages, their order and menu groups |
| `app/Docs/DocsLibrary.php` | Reads a page, falls back to English (or Russian), rewrites links, caches |
| `app/Admin/Screens/Docs` | One screen per page (`/admin/screens/docs-concepts-menu`) and the contents page |
| `app/Admin/Showcase` | `ShowcaseScreen` + `ShowsSource` and the example screens |
| `app/Console/Commands/DemoResetCommand.php` | `demo:reset` |
| `database/seeders` | The seed; `SystemSeeder`, `TelemetrySeeder` and `ActivitySeeder` replay the week behind the System pages, `WikiSeeder` writes the wiki and `ProcessSeeder` starts the order processes |
| `app/Processes` | The order-fulfilment process and its effects (`config/admin-process.php` lets an operator start one by hand) |
| `config/admin-mascot.php` | What differs on the stand: the lens on, the support link |
| `app/Jobs` | The demo's queued jobs (harmless when retried: they deliver nothing) |
| `app/Support/PulseRecorders.php` | Jobs and exceptions on the Telemetry dashboard |
| `app/Http/Middleware/DemoNotice.php` | The banner text in the visitor's language and the countdown |
| `resources/views/landing.blade.php` | The landing page |
| `config/demo.php` | Demo accounts, reset schedule, docs repository |
| `lang/ru.json` | Russian for every string of the site |

### Documentation pages

A page is a file under `docs/{locale}/` of the installed package. To add one,
add an entry to `DocsCatalog::PAGES` and a three-line screen class in
`app/Admin/Screens/Docs/Pages`. Relative links to pages in the catalog become
links to their screens; links to anything else (sources, pages that are not in
the catalog) open on GitHub. Prepared pages are cached until the file changes.
A page missing in the panel's language falls back to English; the pages written
in Russian only (recipes, the HTTP API, the sister packs) are shown in Russian
with a note.

### Showcase screens

The showcase is split into groups (Dashboards, Forms, Spreadsheets, Grids,
Layouts, Actions, Navigation, Notifications); each lives in its own directory under
`app/Admin/Showcase` with a `*Group` class that lists its screens in reading
order, and `Showcase::GROUPS` orders the groups.

Extend `App\Admin\Showcase\ShowcaseScreen`, implement `demo()` and `group()`,
give it an `icon()` (and a `badge()` if it deserves one), and add the class to
its group's `screens()`. The page appends a "How it's built" block with the
class's source — or one method's, via `sourceMethod()` — read through
reflection; `sourceClasses()` adds tabs with the other classes the example is
made of (a resource, a widget, a job). A group's `resources()` are registered
with the panel and kept out of the menu: a grid example is a resource, opened
from its explainer screen.

### Translations

Strings are written in English in the code; `lang/ru.json` holds the Russian.
The admin translates resource, field, menu and action labels through it on its
own, and the landing page uses `__()`. Add a key to `lang/ru.json` whenever you
add a visible string.

## Tests

```bash
composer test                    # PHPUnit: accounts and roles, read-only guard, docs, showcase, reset
php artisan serve &
npm install && npx playwright install chromium
npm run crawl                    # signs in as each role, opens every menu entry and docs page
```

The crawler fails on JavaScript errors, console errors and HTTP 5xx, and saves
screenshots to `tests/e2e/screenshots/`. `LANDING_SHOTS=1 npm run crawl`
refreshes the screenshots of the landing page in `public/landing/`.

## Deploy

One container: FrankenPHP serves the app; supervisord runs the scheduler and
a queue worker; SQLite lives on the `/data` volume. Every start is a reset.

```bash
cp .env.docker.example .env.docker   # set APP_URL
docker compose up -d --build
curl -f http://127.0.0.1:8080/up
```

The container listens on port 8080 (`DEMO_PORT` changes the host port) and has
a health check on `/up`. Put a TLS-terminating proxy in front of it, e.g. Caddy:

```caddyfile
admin.example.com {
    reverse_proxy 127.0.0.1:8080
}
```

Keep `TRUSTED_PROXIES=*` only while the container's port is reachable from the
proxy alone. The application key is generated on the first start and kept in
the volume; nothing else needs a secret.

### The public stand

`deploy/` holds the stand's compose file (the demo plus Caddy with automatic
HTTPS) and `.github/workflows/deploy.yml` ships it: after a green CI on
`main` the image is built in GitHub Actions, pushed to GHCR and pulled on the
server, then `/up` is awaited. It needs the `DEMO_SSH_KEY` secret and the
`DEMO_HOST` / `DEMO_DOMAIN` variables; the server keeps `/opt/demo/.env.docker`.

## License

MIT
