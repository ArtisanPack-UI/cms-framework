---
title: Installation
menu_order: 20
redirect_from: installation-guide
---

# Installation

## Requirements

- PHP 8.3 or higher
- Laravel 12 or 13
- A database that Laravel supports

Composer installs the other packages it needs, including Laravel Sanctum and `artisanpack-ui/rbac`.

## Install the package

```bash
composer require artisanpack-ui/cms-framework
```

Laravel finds the service provider by itself.

## Publish the configuration

```bash
php artisan vendor:publish --tag=cms-framework-config
```

This creates five files:

| File | What it sets |
|---|---|
| `config/artisanpack/cms-framework.php` | The user model and the OpenAPI documentation |
| `config/cms/admin.php` | The middleware for admin pages |
| `config/cms/themes.php` | Themes |
| `config/cms/plugins.php` | Plugins |
| `config/cms/updates.php` | The self-updater |

See [Configuration](reference/configuration.md) for the options.

## Set the user model

Set `user_model` in `config/artisanpack/cms-framework.php`. It has no default, and the app throws an exception on every web request until you set it.

```php
return [
    'user_model' => \App\Models\User::class,
];
```

Then add the `HasRolesAndPermissions` trait to the model:

```php
use ArtisanPackUI\CMSFramework\Modules\Users\Models\Concerns\HasRolesAndPermissions;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasRolesAndPermissions;
}
```

To use the [notification methods](notifications.md) on the model, add the `HasNotifications` trait too. To create API tokens, add Sanctum's `HasApiTokens` trait.

## Run the migrations

```bash
php artisan migrate
```

This creates the framework's tables. The role and permission tables come from `artisanpack-ui/rbac`.

## Add the default roles

The framework has `admin`, `editor` and `user` roles with a set of permissions. They're optional. To add them, call the seeders from your own seeder:

```php
use ArtisanPackUI\Database\Seeders\PermissionsTableSeeder;
use ArtisanPackUI\Database\Seeders\RolesTableSeeder;

$this->call( [
    RolesTableSeeder::class,
    PermissionsTableSeeder::class,
] );
```

> **Note:** These permissions cover plugins, themes, updates, AI and the site editor. Admin pages check `access_admin_dashboard` by default, and the post, page, user and settings policies check capabilities such as `posts.create` and `users.manage`. Register those yourself. See [Getting Started](getting-started.md) and the [full list](reference/hooks.md#abilities).

## Check the installation

```bash
php artisan route:list --path=api/v1/posts
```

If the post routes are listed, the framework is installed.

## Optional packages

| Package | What it adds |
|---|---|
| `artisanpack-ui/media-library` | Featured images. The post and page API endpoints fail without it, so install it if you use them |
| `artisanpack-ui/visual-editor` | Block editing for posts, pages and the site editor. See [Visual Editor Integration](site-editor/visual-editor-integration.md) |
| `artisanpack-ui/ai` | Writing suggestions. See [AI Features](ai-features.md) |

## Next steps

- [Getting Started](getting-started.md)
- [Configuration](reference/configuration.md)
- [Troubleshooting](troubleshooting.md)
