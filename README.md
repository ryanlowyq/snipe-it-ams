![AMS](public/img/ams.svg)

# Asset Management System (AMS)

Track equipment, software licenses, purchases and assignments in a web browser. AMS is a Nexianstack product and an independent fork of [Snipe-IT](https://github.com/grokability/snipe-it) by Grokability, Inc. and [its contributors](CONTRIBUTORS.md).

The initial AMS changes on 17 December 2026 adapt upstream [418042d](https://github.com/grokability/snipe-it/commit/418042d80f73f9efc9c74ad1db15bc7341dbfb38). They include the product identity, command names, PHP classes, JavaScript, translations and deployment defaults. The version and build numbers in the application identify the upstream base.

## Run locally with Docker Compose

Use a fresh directory and a new database for a first installation.

```sh
git clone https://github.com/ryanlowyq/snipe-it-ams.git
cd snipe-it-ams
cp .env.docker .env
docker compose build app
docker compose run --rm --no-deps app php artisan key:generate --show
```

Paste the generated value, including `base64:`, into `APP_KEY` in `.env`. Set different strong passwords for `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD`. Keep this file private and save a backup of the key. Then run `docker compose up -d` and complete setup at [localhost:8000](http://localhost:8000). Configure the mail server before sending notifications.

Compose builds the application from this checkout. For a manual installation, use the [upstream requirements and installation guide](https://snipe-it.readme.io/docs/installation) with this repository as the source. Build frontend changes with `npm ci` and `npm run prod`.

## Branding and compatibility

- Set `SITE_NAME` before setup. After setup, use the branding settings to change the display name, logo and favicon. The temporary artwork is in [public/img/ams.svg](public/img/ams.svg).
- Back up the database, uploads, OAuth keys and application key before moving an existing instance. Test the migration on a copy. Mount existing Docker storage at `/var/lib/ams` and retain the original database credentials and `APP_KEY`.
- Update scheduled commands from `snipeit:` to `ams:`. Run `php artisan list ams` for the list. Update MCP clients to `/mcp/ams`. The session cookie and cache prefix defaults have changed.
- New custom field columns use `_ams_`. Existing `_snipeit_` columns retain their stored names. Use the database column names returned by the API when updating assets.
- The original mobile OAuth scheme and external integration identifiers remain in place for compatibility.

## License and source

AMS is distributed under the [GNU Affero General Public License v3](LICENSE). If you run a modified version over a network, make the corresponding source available to its users. Set `APP_SOURCE_URL` to the public source for the version you run. Setup, sign-in and authenticated pages display this link.

## Support

See the [user manual](https://snipe-it.readme.io/docs/overview), [API reference](https://snipe-it.readme.io/reference/api-overview) and [common issues](https://snipe-it.readme.io/docs/common-issues) for shared features. These resources describe upstream Snipe-IT. Direct AMS-specific questions to your installation administrator. For private reports, see [SECURITY.md](SECURITY.md).

## Features

<table border="0" width="100%">
<tr>
<td valign="top" width="50%">

🎉 Mobile-friendly for asset updates on the go<br />
🎉 Runs on any Linux, Windows or Mac web server<br />
🎉 Web-based software so it works on any device<br />
🎉 Slack/Teams notification integration for check-in/check-out<br />
🎉 Tons of security features to keep your data safe<br />
🎉 Pre-defined "kits" for faster checkouts<br />
🎉 SAML SSO login<br />
🎉 JAMF integration via Jamf2Snipe or Jira<br />
🎉 Role-based groups with granular permissions<br />
🎉 Easy transferring of items between users<br />
🎉 Per-user light/dark mode<br />
🎉 Optional digital signatures on item acceptance<br />
🎉 Robust JSON REST API<br />

</td>
<td valign="top" width="50%">


🎉 Translated into over 55 languages for easy localization<br />
🎉 Per-user language support for distributed teams<br />
🎉 One-click (or cron) backups<br />
🎉 Active Directory/LDAP login & user sync<br />
🎉 Google Secure LDAP user sync<br />
🎉 SCIM support for automatic user provisioning<br />
🎉 Third-party integrations with RMMs, MDMs, and other cloud services<br />
🎉 CSV import for quickly getting up and running<br />
🎉 Supports multiple companies within one installation<br />
🎉 Native MDM/RMM sync adapters 🆕<br />
🎉 Calendar view 🆕<br />
🎉 Native MCP Server 🆕<br />

</td>
</tr>
</table>

## Sync adapters

AMS includes adapters for the following inventory and device management systems.

<table border="0" width="100%">
<colgroup>
<col width="50%" />
<col width="50%" />
</colgroup>
<tr>
<td valign="top">

🔄 Action1<br />
🔄 Addigy<br />
🔄 Apple Business Manager<br />
🔄 Custom HTTP<br />
🔄 Fleet<br />
🔄 Google Workspace (ChromeOS)<br />
🔄 Iru (Kandji)<br />
🔄 Jamf Platform<br />
🔄 Jamf Pro<br />
🔄 Jamf School<br />
🔄 JumpCloud<br />
🔄 Kaseya VSA 10<br />
🔄 Landscape<br />
🔄 Level.io<br />

</td>
<td valign="top">

🔄 ManageEngine Endpoint Central<br />
🔄 Meraki Systems Manager<br />
🔄 Microsoft Intune<br />
🔄 Mosyle Business<br />
🔄 Mosyle Manager<br />
🔄 NinjaOne<br />
🔄 Omnissa Workspace ONE<br />
🔄 osctrl<br />
🔄 Sophos Central<br />
🔄 UniFi<br />
🔄 UniFi Access<br />
🔄 Zentral<br />

</td>
</tr>
</table>

## MCP server

Authorized clients can query and update inventory through the Model Context Protocol endpoint at `/mcp/ams`.

## Upstream resources

See the [Snipe-IT project](https://github.com/grokability/snipe-it#readme) for the upstream demo, translations, mobile apps, community and third-party integrations. Check compatibility with AMS before connecting an integration.
