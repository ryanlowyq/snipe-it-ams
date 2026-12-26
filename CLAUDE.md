# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

<laravel-boost-guidelines>
=== .ai/ams-architecture rules ===

# Asset Management System (AMS) Architecture

## Product Name and Upstream

- The product is **Asset Management System (AMS)** by **Nexianstack**, a fork of Snipe-IT. Use the full name where the product introduces itself (site name, setup, README) and "AMS" elsewhere.
- Do not show the Snipe-IT name in the application UI. Keep the Snipe-IT and Grokability attribution, copyright, and license notices in `README.md`, `LICENSE`, `CONTRIBUTORS.md`, `SECURITY.md`, and source files.
- `Snipe*` classes and `snipeit*` files are renamed to `Ams*` and `ams*` (`AmsModel`, `AmsPermissionsPolicy`, `ams.js`). Artisan commands use the `ams:` prefix. Translate the names when following upstream docs or porting an upstream commit.
- These `snipeit` names are kept for compatibility. Do not rename them: `_snipeit_*` custom field columns on existing installs, the mobile OAuth scheme, and the `create_snipeit_assets_on_pull` sync setting.
- `config/version.php` holds the upstream base version, not an AMS version.

## Controllers

Two parallel controller trees:

- `app/Http/Controllers/` — web/UI controllers returning Blade views.
- `app/Http/Controllers/Api/` — REST API controllers returning JSON, consumed by datatables and select2.

The web tree groups most entities into subdirectories (`Assets/`, `Licenses/`, `Users/`, ...). The API tree is flat.

## API Transformers

Every API controller returns data through a **Transformer** in `app/Http/Transformers/`. Never return raw model attributes from an API controller. `DatatablesTransformer` wraps paginated results.

```php
return (new AssetsTransformer)->transformAssets($assets, $assets->count());
```

## Authorization

- All authorization goes through **Policies** in `app/Policies/`.
- `CheckoutablePermissionsPolicy` is the base for assets, licenses, accessories, components, and consumables.
- Its `checkout()` / `checkin()` methods accept `$item = null`, so `@can('checkout', \App\Models\Asset::class)` works without an instance.

## Routes

- UI routes live in `routes/web.php` **and** in the per-entity files under `routes/web/` (`hardware.php`, `users.php`, `licenses.php`, `accessories.php`, `components.php`, `consumables.php`, `kits.php`, `models.php`, `fields.php`, `locations.php`). Check both when adding or locating a UI route.
- API routes are in `routes/api.php`. MCP and its OAuth routes are in `routes/ai.php`, SCIM in `routes/scim.php`.
- Breadcrumbs are defined inline with `->breadcrumbs(fn (Trail $trail) => ...)` from `tabuna/breadcrumbs`. **Every UI route should have a breadcrumb.**
- Some route names contain slashes rather than dots. For example, use `route('reports/unaccepted_assets')`.

## Full Multiple Company Support (FMCS)

`Setting::getSettings()->full_multiple_companies_support == '1'` gates company scoping, which is a security boundary:

- `CompanyableTrait` adds the global `CompanyableScope`, so queries on those models are already limited to the actor's companies.
- Users belong to companies through the `company_user` pivot and can have several. Do not scope users by a `company_id` column.
- Before any checkout, call `$item->canCheckoutTo($target)` to reject cross-company targets.
- Never use `whereDoesntHave()` on `company`, `companies`, `user`, or `users`. The scope applies again inside the subquery and leaks other companies' rows. Query the pivot directly. `tests/Unit/Codebase/ForbiddenFmcsPatternsTest.php` enforces this.

Some select2 endpoints (`selectlist()` methods) accept a `companyId` query param, set from Blade with `data-company-id` or `data-company-ids`. The assets and users endpoints accept a comma-separated list.

## Select2 AJAX Dropdowns

Use `class="js-data-ajax"` with `data-endpoint="hardware|licenses|consumables|..."`. `resources/assets/js/ams.js` auto-initializes these, forwarding `data-company-id` as `companyId` and `data-asset-status-type` as `statusType` to the API.

## Checkout and Checkin

Web controllers, API controllers, MCP tools, and CSV importers each have their own checkout path. A rule change usually has to reach all four.

- Assets: use `AssetCheckoutService` or `Asset::checkOut()`. These write the action log and fire the event.
- Other item types: the caller writes the action log through the `Loggable` trait (`logCheckout()`, `logAndSave()`, or `setLogActionType()` before `save()`), then fires `CheckoutableCheckedOut` / `CheckoutableCheckedIn`. Follow the existing controller for that type.
- Listeners on those events send mail and webhooks, close matching checkout requests, and retire pending acceptances. Despite their names, the `*LogCheckout` and `*LogCheckin` listeners do not write the action log.

## Custom Fields

Creating a `CustomField` runs `ALTER TABLE assets` to add a real column. Read its name from `$field->db_column`; never build it from the field name.

## CSV Import

`app/Importer/<Type>Importer.php` classes extend `ItemImporter`, except `AssetHistoryImporter`, which extends `Importer` directly. The web and API import goes through `ItemImportRequest`, and the CLI through `ams:import`.

## Sync Adapters

Each MDM/RMM integration is a `*Adapter.php` class in its own folder under `app/SyncAdapters/`, found by directory scan, so there is no registry to update. Extend `SyncAdapter` for pull only, or `PushableSyncAdapter` for pull and push. `ams:pull-inventory` and `ams:push-inventory` run them daily.

## MCP Server

`/mcp/ams` is served by `app/Mcp/Servers/AmsMCPServer.php`. A new tool in `app/Mcp/Tools/` must also be added to the server's `$tools` array and to `ToolScopeMap::MAP`. Tools must check permissions themselves, because the token scope check does not replace policies.

## Checkout Redirect Flow

After checkout, `Helper::getRedirectOption()` reads `$request->redirect_option`. To redirect back to the assigned user, the form must set:

- `redirect_option=target`
- `checkout_to_type=user`
- `assigned_user={{ $user->id }}`

## Global View Variables

`$amsSettings` is shared with every view by `SettingsServiceProvider`. Use it directly in Blade — do not pass `Setting::getSettings()` from the controller.

## Key Helper Methods (`app/Helpers/Helper.php`)

- `Helper::deployableStatusLabelList()` — status labels for checkout forms.
- `Helper::defaultChartColors(int $index = 0)` — 10-color chart palette.
- `Helper::getRedirectOption($request, $id, $table, $item_id = null)` — post-checkout redirect logic.

=== .ai/ams-stack rules ===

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

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application that MUST run on PHP 8.2 through 8.5. `composer.json` requires `"php": "^8.2"` and `config.platform.php = "8.2"` keeps the lockfile 8.2-compatible, so never use syntax or APIs that require PHP 8.3+. Always use the APIs that match the installed major version of each package. Do not assume a newer version just because your local PHP is newer.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== herd rules ===

# Laravel Herd

- The application is served by Laravel Herd at `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate valid URLs. Never run commands to serve the site. It is always available.
- Use the `herd` CLI to manage services, PHP versions, and sites (e.g. `herd sites`, `herd services:start <service>`, `herd php:list`). Run `herd list` to discover all available commands.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

=== laravel/v12 rules ===

# Laravel 12

- CRITICAL: ALWAYS use `search-docs` tool for version-specific Laravel documentation and updated code examples.
- This project upgraded from Laravel 10 without migrating to the new streamlined Laravel file structure.
- This is perfectly fine and recommended by Laravel. Follow the existing structure from Laravel 10. We do not need to migrate to the new Laravel structure unless the user explicitly requests it.

## Laravel 10 Structure

- Middleware typically lives in `app/Http/Middleware/` and service providers in `app/Providers/`.
- There is no `bootstrap/app.php` application configuration in a Laravel 10 structure:
    - Middleware registration happens in `app/Http/Kernel.php`
    - Exception handling is in `app/Exceptions/Handler.php`
    - Console commands and schedule register in `app/Console/Kernel.php`
    - Rate limits likely exist in `RouteServiceProvider` or `app/Http/Kernel.php`

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

</laravel-boost-guidelines>
