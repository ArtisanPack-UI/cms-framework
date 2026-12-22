---
title: Troubleshooting
menu_order: 99
---

# Troubleshooting

## "The CMS Framework user_model configuration is not set"

**Cause:** `user_model` has no default, and the framework checks it on every web request.

**Fix:** Publish the config with `php artisan vendor:publish --tag=cms-framework-config`, then set `user_model` in `config/artisanpack/cms-framework.php`. If it's already set, run `php artisan config:clear`.

## The API returns 401 with a valid token

**Cause:** Most endpoints use your app's default guard. Laravel's default is the session guard, which doesn't read tokens.

**Fix:** Sign in with a session, or use a default guard that accepts tokens. See [Authentication](reference/rest-api.md#authentication).

## The API returns 403 for a signed-in admin

**Cause:** Having the `admin` role isn't enough. The role needs the capability that the endpoint checks. The default seeders don't add the post, page, user or settings capabilities.

**Fix:** Find the capability in [Abilities](reference/hooks.md#abilities), then register it and add it to the role:

```php
ap_register_permission( 'users.manage', 'Manage users' );
ap_add_permission_to_role( 'admin', 'users.manage' );
```

## Class "ArtisanPackUI\MediaLibrary\Models\Media" not found

**Cause:** Posts and pages load their featured image from `artisanpack-ui/media-library`, which Composer doesn't install for you.

**Fix:** Run `composer require artisanpack-ui/media-library`, then `php artisan migrate`.

## An admin page returns 403

**Cause:** Admin pages need `access_admin_dashboard` unless you set another capability. The default seeders don't add it.

**Fix:** Register `access_admin_dashboard` and add it to the role, or set the page's `capability` option. See [Admin Authorization](admin/authorization.md).

## The API returns HTML or a redirect instead of an error

**Cause:** Laravel only returns JSON errors to requests that ask for JSON.

**Fix:** Send the `Accept: application/json` header.

## Theme endpoints return 404

**Cause:** They start with `/v1/themes`, not `/api/v1/themes`.

**Fix:** Use the paths in [Routes](reference/routes.md#themes).

## Plugin or theme assets return 404

**Cause:** A catch-all route in your app, such as `/{path}`, answers first. The plugin route is also off when `cms.plugins.assetRoute` is `false`.

**Fix:** Leave `plugins/` and `themes/` out of the catch-all route. See [Plugin asset route](reference/configuration.md#plugin-asset-route).

## A new plugin or theme doesn't show up

**Cause:** The list of plugins and themes is cached.

**Fix:** Run `php artisan cache:clear`. For a plugin copied to disk, also run `php artisan cms:plugins:sync`.

## An update stopped halfway

**Cause:** The process was killed, or a step failed.

**Fix:** Run `php artisan update:status` to see which step it reached. See [Long-running updates and interrupted processes](self-updater.md#long-running-updates-and-interrupted-processes).
