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
