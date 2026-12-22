---
title: Routes
menu_order: 50
redirect_from: routes
---

# Routes

Every route the CMS Framework registers. For authentication, pagination and the response format, see [REST API](rest-api.md).

To see the routes in your own app, run:

```bash
php artisan route:list --path=api/v1
```

## Users and roles

Uses the `api` and `auth` middleware. `UserPolicy`, `RolePolicy` and `PermissionPolicy` check the [user, role and permission abilities](hooks.md#users).

| Method | Path | Description |
|---|---|---|
| GET | `/api/v1/users` | List users |
| POST | `/api/v1/users` | Create a user |
| POST | `/api/v1/users/bulk` | Run a bulk action on users |
| GET | `/api/v1/users/{user}` | Get a user |
| PUT, PATCH | `/api/v1/users/{user}` | Update a user |
| DELETE | `/api/v1/users/{user}` | Delete a user |
| GET | `/api/v1/roles` | List roles |
| POST | `/api/v1/roles` | Create a role |
| GET | `/api/v1/roles/{role}` | Get a role |
| PUT, PATCH | `/api/v1/roles/{role}` | Update a role |
| DELETE | `/api/v1/roles/{role}` | Delete a role |
| GET | `/api/v1/permissions` | List permissions |
| POST | `/api/v1/permissions` | Create a permission |
| GET | `/api/v1/permissions/{permission}` | Get a permission |
| PUT, PATCH | `/api/v1/permissions/{permission}` | Update a permission |
| DELETE | `/api/v1/permissions/{permission}` | Delete a permission |

## Blog

Uses the `api` and `auth` middleware. The policies check the [post abilities](hooks.md#posts). For the bulk endpoint, see [Bulk Actions](bulk-actions.md).

| Method | Path | Description |
|---|---|---|
| GET | `/api/v1/posts` | List posts |
| POST | `/api/v1/posts` | Create a post |
| GET | `/api/v1/posts/archives/author/{authorId}` | List an author's posts |
| GET | `/api/v1/posts/archives/category/{slug}` | List a category's posts |
| GET | `/api/v1/posts/archives/date/{year}/{month?}/{day?}` | List posts from a year, month or day |
| GET | `/api/v1/posts/archives/tag/{slug}` | List a tag's posts |
| POST | `/api/v1/posts/bulk` | Run a bulk action on posts |
| GET | `/api/v1/posts/{id}` | Get a post |
| PUT | `/api/v1/posts/{id}` | Update a post |
| DELETE | `/api/v1/posts/{id}` | Delete a post |
| GET | `/api/v1/post-categories` | List post categories |
| POST | `/api/v1/post-categories` | Create a post category |
| GET | `/api/v1/post-categories/{id}` | Get a post category |
| PUT | `/api/v1/post-categories/{id}` | Update a post category |
| DELETE | `/api/v1/post-categories/{id}` | Delete a post category |
| GET | `/api/v1/post-tags` | List post tags |
| POST | `/api/v1/post-tags` | Create a post tag |
| GET | `/api/v1/post-tags/{id}` | Get a post tag |
| PUT | `/api/v1/post-tags/{id}` | Update a post tag |
| DELETE | `/api/v1/post-tags/{id}` | Delete a post tag |

## Comments

*Since 2.1.0.* Listing, reading and posting are public. Editing and deleting use `auth`. Posting uses the `comments` rate limiter: 60 a minute for signed-in users and 10 a minute for guests. See [Comments](../blog/comments.md).

| Method | Path | Description |
|---|---|---|
| GET | `/api/v1/comments` | List comments |
| POST | `/api/v1/comments` | Create a comment |
| GET | `/api/v1/comments/{comment}` | Get a comment |
| PUT | `/api/v1/comments/{comment}` | Update a comment |
| PATCH | `/api/v1/comments/{comment}` | Update a comment |
| DELETE | `/api/v1/comments/{comment}` | Delete a comment |

## Pages

Uses the `api` and `auth` middleware. The policies check the [page abilities](hooks.md#pages).

| Method | Path | Description |
|---|---|---|
| GET | `/api/v1/pages` | List pages |
| POST | `/api/v1/pages` | Create a page |
| POST | `/api/v1/pages/bulk` | Run a bulk action on pages |
| POST | `/api/v1/pages/reorder` | Change the order of pages |
| GET | `/api/v1/pages/tree` | Get pages as a nested tree |
| GET | `/api/v1/pages/{id}` | Get a page |
| PUT | `/api/v1/pages/{id}` | Update a page |
| DELETE | `/api/v1/pages/{id}` | Delete a page |
| POST | `/api/v1/pages/{id}/move` | Move a page to another parent |
| GET | `/api/v1/page-categories` | List page categories |
| POST | `/api/v1/page-categories` | Create a page category |
| GET | `/api/v1/page-categories/{id}` | Get a page category |
| PUT | `/api/v1/page-categories/{id}` | Update a page category |
| DELETE | `/api/v1/page-categories/{id}` | Delete a page category |
| GET | `/api/v1/page-tags` | List page tags |
| POST | `/api/v1/page-tags` | Create a page tag |
| GET | `/api/v1/page-tags/{id}` | Get a page tag |
| PUT | `/api/v1/page-tags/{id}` | Update a page tag |
| DELETE | `/api/v1/page-tags/{id}` | Delete a page tag |

## Content types, custom fields and taxonomies

Uses the `api` and `auth` middleware. See [Content types](../content-types.md).

| Method | Path | Description |
|---|---|---|
| GET | `/api/v1/content-types` | List content types |
| POST | `/api/v1/content-types` | Create a content type |
| GET | `/api/v1/content-types/{slug}` | Get a content type |
| PUT | `/api/v1/content-types/{slug}` | Update a content type |
| DELETE | `/api/v1/content-types/{slug}` | Delete a content type |
| GET | `/api/v1/content-types/{slug}/custom-fields` | List a content type's custom fields |
| GET | `/api/v1/custom-fields` | List custom fields |
| POST | `/api/v1/custom-fields` | Create a custom field |
| GET | `/api/v1/custom-fields/{id}` | Get a custom field |
| PUT | `/api/v1/custom-fields/{id}` | Update a custom field |
| DELETE | `/api/v1/custom-fields/{id}` | Delete a custom field |
| GET | `/api/v1/taxonomies` | List taxonomies |
| POST | `/api/v1/taxonomies` | Create a taxonomy |
| GET | `/api/v1/taxonomies/content-type/{contentTypeSlug}` | List a content type's taxonomies |
| GET | `/api/v1/taxonomies/{slug}` | Get a taxonomy |
| PUT | `/api/v1/taxonomies/{slug}` | Update a taxonomy |
| DELETE | `/api/v1/taxonomies/{slug}` | Delete a taxonomy |

## Dynamic content

*Since 2.4.0.* Uses the `api` and `auth` middleware. The `resolve` endpoint allows 60 requests a minute.

| Method | Path | Description |
|---|---|---|
| GET | `/api/v1/dynamic-content/types` | List dynamic content types |
| POST | `/api/v1/dynamic-content/types` | Create a dynamic content type |
| GET | `/api/v1/dynamic-content/types/registered` | List types from the database and from code |
| GET | `/api/v1/dynamic-content/types/{type}` | Get a dynamic content type |
| PUT | `/api/v1/dynamic-content/types/{type}` | Update a dynamic content type |
| DELETE | `/api/v1/dynamic-content/types/{type}` | Delete a dynamic content type |
| GET | `/api/v1/dynamic-content/types/{type}/records` | List records |
| POST | `/api/v1/dynamic-content/types/{type}/records` | Create a record |
| GET | `/api/v1/dynamic-content/types/{type}/records/{record}` | Get a record |
| PUT | `/api/v1/dynamic-content/types/{type}/records/{record}` | Update a record |
| DELETE | `/api/v1/dynamic-content/types/{type}/records/{record}` | Delete a record |
| POST | `/api/v1/dynamic-content/resolve` | Render dynamic content tokens in a string |

## Settings

Uses the `api` and `auth` middleware. See [Site Settings](../settings/site-settings.md) for the `site` endpoints, added in 2.0.0.

| Method | Path | Description |
|---|---|---|
| PUT | `/api/v1/settings` | Update several settings |
| GET | `/api/v1/settings` | List settings |
| POST | `/api/v1/settings` | Create a setting |
| GET | `/api/v1/settings/{setting}` | Get a setting |
| PUT, PATCH | `/api/v1/settings/{setting}` | Update a setting |
| DELETE | `/api/v1/settings/{setting}` | Delete a setting |
| GET | `/api/v1/settings/site` | Get the site settings |
| PUT | `/api/v1/settings/site` | Update the site settings |

## Notifications

Uses the `api` and `auth:sanctum` middleware. Each endpoint works on the signed-in user's own notifications.

| Method | Path | Description | Route name |
|---|---|---|---|
| GET | `/api/v1/notifications` | List notifications | `api.notifications.index` |
| POST | `/api/v1/notifications/dismiss-all` | Dismiss all notifications | `api.notifications.dismissAll` |
| POST | `/api/v1/notifications/mark-all-as-read` | Mark all notifications as read | `api.notifications.markAllAsRead` |
| GET | `/api/v1/notifications/unread-count` | Get the number of unread notifications | `api.notifications.unreadCount` |
| GET | `/api/v1/notifications/{id}` | Get a notification | `api.notifications.show` |
| POST | `/api/v1/notifications/{id}/dismiss` | Dismiss a notification | `api.notifications.dismiss` |
| POST | `/api/v1/notifications/{id}/mark-as-read` | Mark a notification as read | `api.notifications.markAsRead` |

## Plugins

Uses the `auth` middleware. Routes marked with a permission also need `manage-plugins`.

| Method | Path | Description | Permission | Route name |
|---|---|---|---|---|
| GET | `/api/v1/plugins` | List plugins | None | `api.plugins.index` |
| POST | `/api/v1/plugins/check-dependencies` | Check a plugin's dependencies | None | `api.plugins.checkDependencies` |
| POST | `/api/v1/plugins/install` | Install a plugin from a ZIP file | `manage-plugins` | `api.plugins.install` |
| GET | `/api/v1/plugins/updates` | List plugin updates | `manage-plugins` | `api.plugins.updates` |
| GET | `/api/v1/plugins/{slug}` | Get a plugin | None | `api.plugins.show` |
| DELETE | `/api/v1/plugins/{slug}` | Delete a plugin | `manage-plugins` | `api.plugins.destroy` |
| POST | `/api/v1/plugins/{slug}/activate` | Activate a plugin | `manage-plugins` | `api.plugins.activate` |
| POST | `/api/v1/plugins/{slug}/deactivate` | Deactivate a plugin | `manage-plugins` | `api.plugins.deactivate` |
| GET | `/api/v1/plugins/{slug}/dependencies` | List what a plugin depends on | None | `api.plugins.dependencies` |
| GET | `/api/v1/plugins/{slug}/dependents` | List what depends on a plugin | None | `api.plugins.dependents` |
| POST | `/api/v1/plugins/{slug}/update` | Install a plugin update | `manage-plugins` | `api.plugins.update` |

## Themes

Uses the `auth:sanctum` middleware. Routes marked with a permission also need `manage-themes`.

> **Warning:** These routes start with `/v1`, not `/api/v1` like the rest of the API.

| Method | Path | Description | Permission | Route name |
|---|---|---|---|---|
| GET | `/v1/themes` | List themes | None | `themes.index` |
| POST | `/v1/themes` | Install a theme from a ZIP file | `manage-themes` | `themes.upload` |
| GET | `/v1/themes/updates` | List theme updates | `manage-themes` | `themes.updates` |
| GET | `/v1/themes/{slug}` | Get a theme | None | `themes.show` |
| POST | `/v1/themes/{slug}/activate` | Activate a theme | `manage-themes` | `themes.activate` |
| POST | `/v1/themes/{slug}/update` | Install a theme update | `manage-themes` | `themes.update` |

## Site editor

*Since 2.0.0.* Uses the `auth:sanctum` middleware. Since 2.15.0, each route also checks a site editor ability. See the [site editor API reference](../site-editor/api-reference.md) for request and response shapes.

| Method | Path | Description | Ability |
|---|---|---|---|
| GET | `/api/v1/templates` | List templates | `read` |
| POST | `/api/v1/templates` | Create a template | `structure` |
| GET | `/api/v1/templates/{slug}` | Get a template | `read` |
| PUT | `/api/v1/templates/{slug}` | Create or update a template | `structure` |
| DELETE | `/api/v1/templates/{slug}` | Go back to the theme's template | `structure` |
| GET | `/api/v1/template-parts` | List template parts | `read` |
| POST | `/api/v1/template-parts` | Create a template part | `structure` |
| GET | `/api/v1/template-parts/{slug}` | Get a template part | `read` |
| PUT | `/api/v1/template-parts/{slug}` | Create or update a template part | `structure` |
| DELETE | `/api/v1/template-parts/{slug}` | Go back to the theme's template part | `structure` |
| GET | `/api/v1/blocks` | List synced patterns | `read` |
| POST | `/api/v1/blocks` | Create a synced pattern | `content` |
| GET | `/api/v1/blocks/{slug}` | Get a synced pattern | `read` |
| PUT | `/api/v1/blocks/{slug}` | Update a synced pattern | `content` |
| DELETE | `/api/v1/blocks/{slug}` | Delete a synced pattern | `content` |
| GET | `/api/v1/block-patterns/patterns` | List unsynced patterns | `read` |
| POST | `/api/v1/block-patterns/patterns` | Create an unsynced pattern | `content` |
| GET | `/api/v1/block-patterns/patterns/{slug}` | Get an unsynced pattern | `read` |
| PUT | `/api/v1/block-patterns/patterns/{slug}` | Update an unsynced pattern | `content` |
| DELETE | `/api/v1/block-patterns/patterns/{slug}` | Delete an unsynced pattern | `content` |
| GET | `/api/v1/global-styles` | Get the active theme's resolved styles | `read` |
| PUT | `/api/v1/global-styles` | Save customized styles | `structure` |
| DELETE | `/api/v1/global-styles` | Go back to the theme's styles | `structure` |
| GET | `/api/v1/global-styles/css` | Get the styles as CSS | `read` |
| GET | `/api/v1/global-styles/variations` | List the theme's style variations | `read` |
| GET | `/api/v1/menus` | List menus | `read` |
| POST | `/api/v1/menus` | Create a menu | `structure` |
| GET | `/api/v1/menus/{idOrSlug}` | Get a menu | `read` |
| PUT | `/api/v1/menus/{idOrSlug}` | Update a menu | `structure` |
| DELETE | `/api/v1/menus/{idOrSlug}` | Delete a menu | `structure` |
| GET | `/api/v1/menu-items` | List menu items | `read` |
| POST | `/api/v1/menu-items` | Create a menu item | `structure` |
| GET | `/api/v1/menu-items/{id}` | Get a menu item | `read` |
| PUT | `/api/v1/menu-items/{id}` | Update a menu item | `structure` |
| DELETE | `/api/v1/menu-items/{id}` | Delete a menu item | `structure` |
| GET | `/api/v1/menu-locations` | List menu locations and their menus | `read` |
| PUT | `/api/v1/menu-locations/{location}` | Assign a menu to a location | `structure` |
| DELETE | `/api/v1/menu-locations/{location}` | Clear a location | `structure` |

## AI

*Since 2.3.0.* Uses the `api` and `auth:sanctum` middleware, and needs the `cms.ai.use` permission. See [AI Features](../ai-features.md).

| Method | Path | Description |
|---|---|---|
| POST | `/api/v1/cms/ai/excerpt` | Generate an excerpt |
| GET | `/api/v1/cms/ai/features` | List AI features and whether each is enabled |
| POST | `/api/v1/cms/ai/post-title` | Suggest post titles |
| POST | `/api/v1/cms/ai/suggest-category` | Suggest a category |
| POST | `/api/v1/cms/ai/suggest-slug` | Suggest a slug |
| POST | `/api/v1/cms/ai/suggest-tags` | Suggest tags |

## Web routes

These are outside the API. The asset routes are public. The OPcache route only accepts a signed URL, which the updater creates for itself.

| Method | Path | Description | Route name |
|---|---|---|---|
| GET | `/plugins/{slug}/assets/{path}` | Serve a plugin's build files. *Since 2.14.0* | `plugins.assets` |
| GET | `/themes/{slug}/assets/{path}` | Serve a theme's asset files. *Since 2.5.0* | `themes.assets` |
| GET | `/cms-framework/updates/opcache-reset` | Clear OPcache after an update. *Since 2.16.0* | `cms.updates.opcache-reset` |
