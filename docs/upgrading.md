---
title: Upgrading
menu_order: 90
---

# Upgrading

How to move to a newer version, and the changes that may need work in your app. For everything else, see the [changelog](https://github.com/ArtisanPack-UI/cms-framework/blob/main/CHANGELOG.md).

## Every upgrade

```bash
composer update artisanpack-ui/cms-framework --with-dependencies
php artisan migrate
php artisan optimize:clear
```

Then compare your published config files with the package's. New options aren't added to files you've already published.

## Within 2.x

The newest version is first. Read every section for a version newer than the one you have.

### To 2.19.2

- **Composer can create `storage/composer`.** The framework uses it as Composer's home when a process, such as a queue worker, has neither `HOME` nor `COMPOSER_HOME`. Add it to your `.gitignore`. If your site installs private packages, set `CMS_UPDATES_COMPOSER_HOME` to the Composer home that holds your `auth.json`. See [Composer home directory](self-updater.md#composer-home-directory-2192).
- **Updates, rollbacks and plugin package installs can't overlap.** The second one to start is refused. Every user that runs one of them, such as the web server and cron users, needs to be able to read the [lock file](self-updater.md#concurrent-updates-271).

### To 2.18

- **Installing, updating, activating and removing plugins or themes takes longer.** The framework now restarts queue workers and rebuilds the config, route and event caches before the request ends.

### To 2.16

- **Installing a plugin also installs its Composer packages.** Those packages load on every request, even while the plugin is inactive. If you don't trust everyone who can install plugins, or your server can't run Composer, set `PLUGINS_AUTO_INSTALL_COMPOSER_DEPENDENCIES=false`.

### To 2.15

- **The site editor API checks permissions.** Any signed-in user could use it before. Reading now needs `manage-content` or `manage-themes`. Changing patterns needs `manage-content`. Changing templates, template parts, global styles and menus needs `manage-themes`. Give your roles those permissions, or [use your own](reference/hooks.md#site-editor-1).

### To 2.14

- **The `federated_module` rules in `plugin.json` are stricter.** A plugin that 2.13 accepted can fail to install, update or sync. See [Federated React modules](plugin-authoring.md#federated-react-modules).

### To 2.9

- **The user endpoints check permissions.** Give `users.manage`, and `users.delete` for deleting, to the roles that manage users.
- **`GET /api/v1/notifications/{id}` returns `404` for another user's notification.** It returned `403` before.

### To 2.8

- **The plugin, theme and AI endpoints check permissions.** They need `manage-plugins`, `manage-themes` and `cms.ai.use`, and nobody has them until you grant them.
- **There's no default theme.** If your app relied on the old default, `digital-shopfront`, set `CMS_DEFAULT_THEME`.
- **Failed plugin and theme actions return `422`** with Laravel's `errors` object. Activating a theme that doesn't exist returned `404` before.

### To 2.6

- **The `content` value in a content type's `supports` list is now `editor`.** `php artisan migrate` updates the content types in your database. Change it yourself in content types that you register in code. The database column is still `content`.

### To 2.5

- **Most hooks have new names.** The old ones still work, but they're deprecated and log a notice. See [Renamed hooks](reference/hooks.md#renamed-hooks).

## From 1.x to 2.0

In 2.0, roles and permissions moved to the shared [`artisanpack-ui/rbac`](https://github.com/ArtisanPack-UI/rbac) package. Composer installs `rbac` for you.

### Change the version constraint

`composer update` can't move past 1.x while your `composer.json` asks for `^1`. Change the constraint first:

```bash
composer require "artisanpack-ui/cms-framework:^2.0" --with-all-dependencies
```

If your `composer.json` also lists `artisanpack-ui/rbac`, change both. An older version of this guide told you to add `^0.1`, but the framework now needs `^1.0`:

```bash
composer require "artisanpack-ui/cms-framework:^2.0" "artisanpack-ui/rbac:^1.0" --with-all-dependencies
```

Then follow the remaining steps in [Every upgrade](#every-upgrade).

### What stays the same

- `Role`, `Permission` and `HasRolesAndPermissions` have the same names and namespaces. They now build on the `rbac` versions.
- `hasRole()` and `hasPermissionTo()` work as before. They now accept a slug or a name.
- Your existing role and permission tables. The `rbac` migrations skip a table that already exists.

### Add the new columns

New installs have `description` and `parent_id` columns on `roles` that a table from 1.x can lack. Because the `rbac` migrations skip existing tables, add any missing columns with your own migration. Compare your tables with the [`rbac` migrations](https://github.com/ArtisanPack-UI/rbac/tree/main/database/migrations) first.

### Sign in to use the API

The `users`, `roles` and `permissions` endpoints now need a signed-in user, and return `401` without one. They use your app's default guard.

The permission endpoints also check a capability:

| Endpoint | Capability |
|---|---|
| `GET /api/v1/permissions` | `permissions.viewAny` |
| `GET /api/v1/permissions/{id}` | `permissions.view` |
| `POST /api/v1/permissions` | `permissions.create` |
| `PUT /api/v1/permissions/{id}` | `permissions.update` |
| `DELETE /api/v1/permissions/{id}` | `permissions.delete` |

### Call the role seeders yourself

`php artisan db:seed` no longer adds the default roles and permissions. If you want them, see [Add the default roles](installation.md#add-the-default-roles).

### Update direct uses of `PermissionPolicy`

Its methods now take the user instead of a user ID:

```php
// Before
$policy->view( $user->id );

// After
$policy->view( $user );
```

### Removed migrations

The framework no longer has these migrations, because `rbac` owns the tables:

- `2025_09_15_215707_create_roles_table`
- `2025_09_15_215805_create_permissions_table`
- `2025_09_15_215844_create_user_role_permission_pivots`

### New: the `role` middleware

```php
Route::middleware( 'role:admin,editor' )->group( function (): void {
    // The user needs at least one of these roles.
} );
```
