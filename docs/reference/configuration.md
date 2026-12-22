---
title: Configuration
menu_order: 10
redirect_from: configuration
---

# Configuration

The CMS Framework provides flexible configuration options to customize its behavior for your specific application needs.

## Configuration Files

The framework publishes five configuration files. Publish all of them with the
umbrella tag:

```bash
php artisan vendor:publish --tag=cms-framework-config
```

| File | Config key | Also published by |
|---|---|---|
| `config/artisanpack/cms-framework.php` | `artisanpack.cms-framework` | `artisanpack-package-config` |
| `config/cms/admin.php` | `cms.admin` | `cms-admin-config` |
| `config/cms/themes.php` | `cms.themes` | `cms-themes-config` |
| `config/cms/plugins.php` | `cms.plugins` | `cms-plugins-config` |
| `config/cms/updates.php` | `cms.updates` | `cms-updates-config` |

The main configuration file is `config/artisanpack/cms-framework.php`, which
carries `user_model` and `openapi`.

The four `cms-*-config` tags each publish exactly the one file beside them.
`artisanpack-package-config` is shared across the whole ArtisanPack UI
ecosystem — it publishes this framework's config *and* the config of every
other installed ArtisanPack UI package.

## Configuration Options

### User Model

The most important configuration option is specifying your application's User model:

```php
<?php
return [
    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | This is the model that your application uses for users. It will be used
    | by the CMS framework to establish relationships and handle user logic.
    | You should update this value to point to your app's User model.
    |
    */
    'user_model' => \App\Models\User::class,
];
```

#### Requirements for User Model

Your User model must:

1. **Include the HasRolesAndPermissions trait:**
```php
use ArtisanPackUI\CMSFramework\Modules\Users\Models\Concerns\HasRolesAndPermissions;

class User extends Authenticatable
{
    use HasRolesAndPermissions;
    // ...
}
```

2. **Have the required fillable fields:**
```php
protected $fillable = [
    'name',
    'email',
    'password',
    // other fields...
];
```

3. **Use password hashing (usually already included in Laravel's User model):**
```php
protected $hidden = [
    'password',
    'remember_token',
];

protected function casts(): array
{
    return [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];
}
```

### Admin Page Middleware

*Since 2.13.0.* Every admin page registered through `AdminPageManager`,
including pages added by plugins, sits behind the `cms.admin.middleware`
stack, with the page's `can:{capability}` gate appended:

```php
// config/cms/admin.php
return [
    'middleware' => [
        'web',
        'auth',
        'verified',
        'two-factor',
    ],
];
```

Set it to match the stack your own admin routes use, so plugin pages can't be
reached by users who haven't verified their email or completed two-factor
enrolment. Keep an authentication middleware ( `auth` or `auth:<guard>` ) in
the list. An empty list, or one with no non-empty strings, falls back to
`web` + `auth`, but a non-empty list without `auth` ( e.g. `['web']` ) is used
as-is and leaves admin pages unauthenticated. The `ap.cmsFramework.admin.middleware` filter can change the
stack at runtime. See [Admin Authorization](../admin/authorization.md).

### Plugin Framework Cache Clearing

`cms.plugins.autoClearFrameworkCaches` ( env `PLUGINS_AUTO_CLEAR_FRAMEWORK_CACHES`,
default `false` ) runs `route:clear`, `config:clear` and `view:clear` after a
plugin is activated, deactivated or deleted, and since 2.13.0 after an
inactive plugin is updated ( an active plugin's update already clears through
its deactivate/activate ). It's convenient in development, but in production
it deletes the compiled caches that `route:cache` / `config:cache` built.
Since 2.18.0, a plugin or theme update rebuilds the caches the site had before
the update regardless of this flag, so production keeps its cached routes and
config.

### Host Application Version

`cms.plugins.appVersion` ( env `CMS_APP_VERSION`, default `null` ), *2.14.0*,
is the host application's own semver version. A plugin's `min_app_version`
manifest key is compared against it on activation. The framework cannot detect
it, so set `CMS_APP_VERSION`, or set the key from a service provider's
`register()` method: `config( [ 'cms.plugins.appVersion' => config( 'keystone.version' ) ] )`.
Don't read another file's key with `config()` inside `config/cms/plugins.php`:
config files load in name order, so the value may not exist yet and resolves to
`null`. While it is `null`,
`min_app_version` checks are skipped with a logged warning and the
`ap.cmsFramework.plugin.versionCheckSkipped` action. See
[Versioning & host compatibility](../plugin-authoring.md#versioning--host-compatibility).

### Plugin Asset Route

`cms.plugins.assetRoute` ( env `CMS_PLUGINS_ASSET_ROUTE`, default `true` ),
*2.14.0*, registers the public `GET /plugins/{slug}/assets/{path}` route
( `plugins.assets` ) that serves the build of a plugin whose
`federated_module.entry` is a relative path. Set it to `false` when the host
serves plugin assets itself. A host with a GET catch-all route must exclude the
`plugins/` prefix from it. See
[Serving your bundle](../plugin-authoring.md#serving-your-bundle).

### Self-updater

`config/cms/updates.php` sets the update source, backups, Composer, queued updates and caching. The options are explained in the file and in [Self-Updater](../self-updater.md).

## Environment variables

The published config files read these. Each has a matching option in the file.

| Variable | Default | What it sets |
|---|---|---|
| `CMS_OPENAPI_ENABLED` | `false` | Whether the [OpenAPI documentation](openapi.md) is available |
| `CMS_DEFAULT_THEME` | None | The theme to use until one is activated |
| `THEMES_CACHE_ENABLED` | `true` | Whether the list of themes is cached |
| `THEMES_PARSED_FILE_CACHE_ENABLED` | `true` | Whether parsed theme files are cached |
| `CMS_APP_VERSION` | None | Your app's version, which plugins can require a minimum of |
| `CMS_PLUGINS_ASSET_ROUTE` | `true` | Whether the framework serves plugin assets |
| `PLUGINS_CACHE_ENABLED` | `true` | Whether the list of plugins is cached |
| `PLUGINS_AUTO_CLEAR_FRAMEWORK_CACHES` | `false` | Whether plugin changes clear Laravel's caches |
| `PLUGINS_AUTO_INSTALL_COMPOSER_DEPENDENCIES` | `true` | Whether installing a plugin also installs its Composer packages |
| `PLUGINS_COMPOSER_BINARY` | None | The path to Composer for plugin packages |
| `UPDATE_SOURCE_URL` | None | Where the self-updater looks for updates |

The self-updater has more. See `config/cms/updates.php`.

## Related

- [Installation](../installation.md)
- [Self-Updater](../self-updater.md)
- [Themes](../themes.md#configuration)
- [Plugin Author Guide](../plugin-authoring.md)
