---
title: Updating an Installed Theme
menu_order: 20
---

# Updating an Installed Theme

Themes can be updated in place from a GitHub or GitLab Release, with the same
check → download → verify → install → roll back path plugins have. Before this
existed, updating an installed theme meant deleting its directory by hand and
re-uploading — on a server with no repo checked out, an SFTP session.

> **Added in 2.8.0.**

## Declaring an update source

Add an optional `update` object to your `theme.json`. It is spelled exactly like
the plugin manifest key, so the two never drift:

```json
{
    "slug": "artisanpack-ui",
    "name": "ArtisanPack UI",
    "version": "1.0.0",
    "update": {
        "github": "ArtisanPack-UI/artisanpack-ui-theme"
    }
}
```

| Key      | Value | Notes |
| -------- | ----- | ----- |
| `github` | `owner/repo`, or a full `https://github.com/owner/repo` URL | Shorthand for the GitHub Releases source. |
| `url`    | Absolute `https://` URL | Handed to the source detector as-is, so GitLab repository URLs and custom JSON endpoints work through the same key. |

Both forms are https-only, and the requirement is re-checked on every read
rather than trusted from install time. An update seats a new manifest on disk,
and a plaintext metadata fetch lets a network attacker choose both the download
URL *and* the `sha256` it is verified against — the digest and the archive come
from the same document, so verification would confirm the attacker's own
archive.

A theme with no `update` key simply has no update source, exactly as before.
Nothing about existing themes changes.

## Publishing a release

Publishing an update is `git tag` plus a release. **Attach a real ZIP asset**
whose single top-level directory is your theme slug. The updater walks your
releases, skips prereleases, and picks the first asset ending in `.zip`,
falling back to the generated `zipball_url` — whose root directory is named for
the repository and commit rather than your slug, which is the wrong directory
name for a theme.

### Checksums

The downloaded archive is verified against a SHA-256 digest resolved from
either a `{your-asset}.zip.sha256` sidecar asset or a `SHA-256: <64 hex chars>`
line in the release description. With the shipped defaults
(`cms.updates.verify_checksum = true`, `cms.updates.allow_unverified_updates =
false`) a release publishing neither is refused. Add a step to your release
workflow:

```bash
sha256sum my-theme.zip | cut -d' ' -f1 > my-theme.zip.sha256
```

This is an integrity check, not an authenticity check — the digest comes from
the same release as the archive. It catches truncation and CDN corruption; it
does not defend against a compromised release-editor account.

## Checking and installing

```php
use ArtisanPackUI\CMSFramework\Modules\Themes\Managers\UpdateManager;

$updateManager = app(UpdateManager::class);

// Every installed theme that has a newer release, keyed by slug.
$updates = $updateManager->checkForUpdates();

// One theme; null when it declares no source or is already current.
$updateInfo = $updateManager->checkThemeUpdate('artisanpack-ui');

// Returns false when the theme is already current.
$updateManager->updateTheme('artisanpack-ui');
```

Checks are cached for `cms.themes.updateCacheTtl` (12 hours by default),
including negative results, and forgotten automatically after a successful
update.

A check that could not be completed — a rate-limited or unreachable source, a
malformed response — **throws** rather than returning null, and is not cached.
"The source says nothing is newer" and "we never reached the source" are
different answers, and reporting the second as the first would tell you your
theme is current when nothing was ever checked. `checkForUpdates()` is the
exception: it logs and skips an unreachable theme so one broken repository
cannot hide every other theme's available update.

### REST endpoints

Both sit behind the same `auth:sanctum` group as the rest of the themes API.
Since 2.8.0, the mutating routes (`POST /v1/themes/{slug}/update`, as well as
`POST /v1/themes/{slug}/activate` and the upload endpoint) additionally require
the `manage-themes` permission — deny-by-default and seeded to the `admin` role.
`GET /v1/themes/updates` stays auth-only.

```text
GET  /v1/themes/updates
POST /v1/themes/{slug}/update
```

`GET /v1/themes/updates` returns updates keyed by slug, in the same shape the
plugins endpoint returns, so one admin component can render both extension
types:

```json
{
    "updates": {
        "artisanpack-ui": {
            "version": "2.0.0",
            "current": "1.0.0",
            "download_url": "https://github.com/owner/repo/releases/download/v2.0.0/theme.zip",
            "changelog": "…",
            "release_date": "2026-08-01T00:00:00Z",
            "sha256": "…",
            "file_size": 24576,
            "metadata": { "source": "github" }
        }
    }
}
```

`POST /v1/themes/{slug}/update` returns `updated: false` when the theme is
already current, and a `ValidationException` error bag (HTTP 422, keyed `slug`)
both when the slug is not installed and when the update itself fails — so host
apps using Inertia get a working error bag instead of an unhandled response.
The unknown-slug case matches `activate()` and the plugin module: the slug is
form input there, not a resource path.

When an update was installed, the response also carries
`opcache_reset_method` (`web-request`, `fastcgi`, `loopback`, `command`, or
`null`) and `php_reload_required`. When no OPcache reset reached the web
server, `php_reload_required` is `true` and a translated `warning` tells the
admin to reload PHP-FPM. *2.18.0*

When a failed update was rolled back and no OPcache reset reached the web
server, the 422's error bag also carries a `php_reload_required` message, and
the 500 for an unexpected failure carries `opcache_reset_method` and
`php_reload_required`. *2.18.0*

`POST /v1/themes` (install) and `POST /v1/themes/{slug}/activate` return the
same `opcache_reset_method`, `php_reload_required` and `warning` fields:
installs and activations get the same refresh as step 7 below, and
`ThemeManager::opcacheResetMethod()` and `phpReloadRequired()` report it.
*2.18.0*

## What happens during an update

1. `ap.cmsFramework.theme.updating` fires with `( $slug, $oldVersion,
   $newVersion )`. Listeners may veto by throwing; nothing has changed yet, so
   a veto costs nothing.
2. The archive is downloaded — streamed to disk, https enforced across the
   request and every redirect — and checksum-verified.
3. It is extracted into `themes/.updates/` and fully validated there: ZIP-slip
   guard, schema validation, strict manifest validation, and the assertion that
   the manifest slug matches both the extracted directory *and* the theme being
   updated. A bad archive is rejected here, before anything touches the live
   theme.
4. The installed directory is archived to `cms.themes.backupPath`
   (`storage/theme-backups` by default). This happens *after* staging, not
   before: there is no point copying the whole theme for an update that never
   produced a valid replacement, and a release published without a checksum
   fails on every retry — backing up first would write another full copy each
   time.
5. The staged directory is swapped into place.
6. The discovery and update caches are forgotten, view paths are re-registered,
   and the compiled view cache is cleared if the updated theme is active.
7. The site is pointed at the new files (*2.18.0*): the config, route and
   event caches that existed before the update are rebuilt in a fresh process,
   the web server's OPcache is reset (in a web request with `opcache_reset()`,
   from the CLI or a queue worker through `cms.updates.opcache.fpm_socket`, the
   signed loopback route, then `cms.updates.php_reload_command`), and
   `queue:restart` signals the workers. None of this fails the update.
8. `ap.cmsFramework.theme.updated` fires with `( $slug, $newVersion, $manifest )`.

A failure at or after step 5 restores from the backup. The restore deletes the
live directory outright before re-extracting, so files the failed update
*added* are removed rather than left orphaned alongside the restored ones. The
restored files then get step 7's refresh, so PHP-FPM serves the restored
version rather than bytecode compiled from the failed one (*2.18.0*).

## Updating the active theme

The active theme can be updated without dropping the site into maintenance
mode. That is a deliberate choice, not an accident of implementation.

The application updater uses maintenance mode because it also runs migrations
and `composer install` — a window measured in minutes during which the app is
genuinely inconsistent. A theme update replaces static files, and the staging
step above means the swap is two `rename()` calls on the same filesystem: the
installed directory is moved aside, then the staged directory takes its name.
The window during which the active theme's directory does not exist is a single
syscall wide, rather than however long it takes to delete and re-extract a
theme's worth of files.

If the second rename fails, the first is undone and the installed theme is left
exactly as it was.

The staging root lives at `themes/.updates/` rather than under `storage/` so
those renames are guaranteed to stay on one filesystem even when
`cms.themes.directory` points at an external mount. It is created on demand,
its contents are cleaned up after every update, and it is skipped by theme
discovery.

## Private repositories

Public repositories need no credentials. For a private one, the host adds a
token keyed by theme slug:

```php
// config/cms.php
'themes' => [
    'updateTokens' => [
        'my-private-theme' => env( 'MY_PRIVATE_THEME_UPDATE_TOKEN' ),
    ],
],
```

Tokens live in host config, never in `theme.json` — the manifest ships inside
the distributed ZIP. They are deliberately per-slug rather than one global
token: a theme names its own update host in its own manifest, so a shared token
would be handed to whatever host any installed theme asks for.

### Header auth for custom JSON feeds (2.12.0)

A string token is sent by GitHub and GitLab sources as their own auth header,
and by a custom JSON feed as the `?token=` query parameter. To keep a custom
feed's credential out of URLs and access logs, give an array with a `headers`
key instead:

```php
// config/cms.php
'themes' => [
    'updateTokens' => [
        'my-licensed-theme' => [
            'headers' => [
                'Authorization' => 'Bearer ' . env( 'MY_LICENSE_KEY' ),
            ],
        ],
    ],
],
```

The headers are sent with the feed request and with the archive download, scoped
to the feed's own origin ( scheme, host and port ): if `download_url`, or a
redirect from it, names a different host, the headers are dropped for that
request. The feed URL itself must answer directly — redirects are not followed
while credential headers are configured.

## Scheduled update checks

Update checks run on demand and are cached for `cms.themes.updateCacheTtl`. To
keep those answers warm, schedule the built-in command ( *2.12.0* ):

```php
// routes/console.php
Schedule::command( 'cms:themes:check-updates' )->daily();
```

It re-checks every installed theme, bypassing the cached answers, and caches
what it learns. One theme's source failing does not stop the others from being
checked; the command reports each failure and exits non-zero.

The command wraps `UpdateManager::refreshUpdateChecks()`, which a host can call
directly:

```php
use ArtisanPackUI\CMSFramework\Modules\Themes\Managers\UpdateManager;

$result = app( UpdateManager::class )->refreshUpdateChecks();

$result['updates'];  // array<string, array> — available updates, keyed by theme slug
$result['failures']; // array<string, string> — failure messages, keyed by theme slug
```

A failed check is reported in `failures` rather than thrown, and leaves that
theme's previously cached answer in place.

## Configuration

| Key | Default | Purpose |
| --- | ------- | ------- |
| `cms.themes.updateCacheTtl` | `43200` | Seconds an update check is cached. |
| `cms.themes.backupPath` | `theme-backups` | Backup directory, relative to `storage_path()`. |
| `cms.themes.maxUpdateSize` | `52428800` | Size ceiling for a downloaded update archive. Separate from `maxUploadSize`, which is an abuse control on the upload endpoint — a theme shipping images and fonts clears 10MB easily, and gating updates on the upload ceiling would leave it permanently un-updatable. |
| `cms.themes.updateTokens` | `[]` | Per-slug credentials for private update sources: a token string, or a `['headers' => [...]]` array for a custom JSON feed. |
| `cms.updates.verify_checksum` | `true` | Shared with the application and plugin updaters. |
| `cms.updates.allow_unverified_updates` | `false` | Shared; allows a release with no published digest. |

## Related

- [Installing From Zip](installing-from-zip.md) — first-time install of a theme from a ZIP
- [Lifecycle Hooks](lifecycle-hooks.md) — the full set of theme lifecycle hooks
- [plugin-authoring](../plugin-authoring.md) — the plugin-side equivalent of this guide
