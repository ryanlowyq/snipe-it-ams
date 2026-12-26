# Asset Management System (AMS) Stack & Tooling

## Frontend Is Laravel Mix, Not Vite

- Assets are built with **Laravel Mix (webpack)** via `webpack.mix.js`. This project has no `vite.config.js` and no Vite manifest.
- There is **no `npm run build` script**. Ignore any generic guidance that tells you to run it. Use:
    - `npm run dev` — development build
    - `npm run watch` — rebuild on change
    - `npm run prod` — production build
- Compiled files in `public/js/dist` and `public/css/dist` are committed. Edit the sources in `resources/assets`.
- If the user doesn't see a frontend change, ask them to run `npm run dev` or `npm run watch`.

## UI Layer

- **AdminLTE 2 / Bootstrap 3** Blade views. There is no Inertia.
- **Livewire v4 is installed** and used for discrete widgets in `app/Livewire` (e.g. `Importer`, `CustomFieldEditor`, `LdapSettings`). It is not the primary UI layer.
- Default to a Blade view plus a standard controller. Only reach for Livewire when extending an existing Livewire component or when the user asks for it.

## Charts

- **Chart.js v2.9.4**, bundled at `public/js/dist/Chart.min.js`.
- Use the **v2 API**, not v3. For example, the chart type is `horizontalBar` (v3 removed it in favor of `indexAxis`).
- Use `Helper::defaultChartColors()` for the 10-color palette.

## Commands

```bash
# Tests. .env.testing must exist or the suite aborts. Its example defaults to MySQL;
# set DB_CONNECTION=sqlite_testing for in-memory SQLite.
cp .env.testing.example .env.testing
php artisan test --parallel                                  # full suite, as CI runs it
php artisan test --compact tests/Unit/Helpers                # one file or directory
php artisan test --compact --filter=test_requires_permission # by name
php artisan test --exclude-group=ldap                        # without the LDAP extension

# Static analysis, required by CI. Only findings missing from the baselines fail.
composer analyse            # both
composer analyse:phpstan
composer analyse:phpmd

# Regenerate _ide_helper_models.php (read by PHPStan) after changing model columns
composer ide-helper

# Clear caches after config/route changes
php artisan optimize:clear

# Coverage reports (needs Laravel Herd)
composer coverage:herd:html

# Run the app without Herd. Source is copied into the image, so rebuild after changes.
docker compose -f dev.docker-compose.yml up --build
```

- CI runs the tests on SQLite and MySQL for every pull request. The Postgres workflow only runs when started by hand, and some search and sort SQL is MySQL-specific, so treat Postgres as unproven. Avoid adding driver-specific SQL.
- The Compose images install Composer packages with `--no-dev`, so run tests and static analysis with PHP and Composer on the host.
- Boost's MCP tools and skills are installed per machine and are not in the repository. If they are missing, use Artisan and the package source in `vendor/`.

## Changing This Guidance

The `<laravel-boost-guidelines>` block in `CLAUDE.md` and `AGENTS.md` is generated. Edit `.ai/guidelines/`, then run `php artisan boost:install --guidelines`. See `.ai/README.md`.
