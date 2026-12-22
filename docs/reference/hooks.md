---
title: Hooks
menu_order: 20
redirect_from: developer/hooks-reference, hooks-and-events
---

# Hooks

Every filter and action that the CMS Framework fires, and the hooks it uses from other packages. Register callbacks with the global helpers from [`artisanpack-ui/hooks`](https://docs.artisanpackui.dev): `addFilter()` for filters and `addAction()` for actions.

```php
addAction( 'ap.cmsFramework.post.published', function ( Post $post ): void {
    Cache::forget( 'recent-posts' );
} );
```

A filter must return a value. An action's return value is ignored.

> **Note:** 2.5.0 moved most hooks to the `ap.cmsFramework.*` and `ap.rbac.*` names. The older names still work as deprecated aliases. See [Renamed hooks](#renamed-hooks).

## Content lifecycle

*Since 2.5.0.* `Post` and `Page` fire these actions through the `FiresLifecycleHooks` trait. `{type}` is `post` or `page`. A custom model that uses the trait picks its own prefix by implementing `lifecycleHookPrefix()`.

| Action | Arguments | Runs |
|---|---|---|
| `ap.cmsFramework.{type}.saving` | `Model $model` | Before the record is created or updated |
| `ap.cmsFramework.{type}.saved` | `Model $model` | After the record is written |
| `ap.cmsFramework.{type}.published` | `Model $model` | After a save that changes the status to `published`, including a first save as published. Later saves of a published record don't fire it |
| `ap.cmsFramework.{type}.trashed` | `Model $model` | After a soft delete. A force delete doesn't fire it |
| `ap.cmsFramework.{type}.restored` | `Model $model` | After a soft-deleted record is restored |

## Content permalinks

*Since 2.17.0.*

| Filter | Arguments | Returns |
|---|---|---|
| `ap.cmsFramework.post.permalink` | `string $url`, `Post $post` | The post's URL. The default is `/blog/{slug}` |
| `ap.cmsFramework.page.permalink` | `string $url`, `Page $page` | The page's URL. The default is the page's slug path under its ancestors, such as `/services/web-development` |

Both run every time `$post->permalink` or `$page->permalink` is read.

```php
addFilter( 'ap.cmsFramework.post.permalink', function ( string $url, Post $post ): string {
    return url( "/{$post->slug}" );
} );
```

Return an HTTP(S) URL or a root-relative path, which is made absolute. Anything else is ignored and the default is used. That includes a path with no leading slash, a protocol-relative URL and schemes such as `mailto:`.

> **Warning:** Build the URL from the model's fields. Reading `$post->permalink` inside the callback runs the filter again and never returns.

Everything built on the permalink follows the filter: `comments_url`, comment permalinks and reply links, page breadcrumbs, the `permalink` field in API resources and visual-editor's `PostResolver`. Category and tag archive permalinks aren't filtered.

## Queries

| Filter | Arguments | Runs | Since |
|---|---|---|---|
| `ap.cmsFramework.search.query` | `Builder $query`, `string $term`, `array $context` | When a post or page query has a search term, after the default `LIKE` clauses are added | 2.5.0 |
| `ap.cmsFramework.query.taxQuery` | `Builder $query`, `string $taxonomy`, `array $terms`, `string $operator`, `string $postType` | When a query loop filters by a taxonomy that `QueryRuntime` doesn't handle itself | 2.18.0 |

Change `$query` in place and return it. The framework ignores the final return value, so returning a different builder has no effect. You still have to return it, because the next callback receives what you return.

`$context` in `search.query` holds the calling `manager` class, the queried `model` class and the `filters` array.

### `ap.cmsFramework.query.taxQuery`

`QueryRuntime` handles `category`, `post_category`, `post_tag` and `tag`. The filter runs for any other taxonomy, when there is at least one term ID. With no callback, the query stays unfiltered.

- `$operator` is one of `IN`, `NOT IN`, `AND`, `EXISTS` or `NOT EXISTS`. Any other operator never reaches the filter. Return early on an operator you don't support.
- `$taxonomy` is 1–64 letters, digits, `_`, `-`, `.` or `:`. Check that it's yours and return `$query` untouched when it isn't.
- `$taxonomy` and `$operator` can come from visitors. Bind them as parameters and never put them in raw SQL.
- Wrap any `orWhere` in a closure. A top-level `orWhere` escapes the query's published constraint.

```php
addFilter( 'ap.cmsFramework.query.taxQuery', function ( Builder $query, string $taxonomy, array $terms, string $operator, string $postType ): Builder {
    if ( 'packages' !== $taxonomy || 'post' !== $postType || 'IN' !== $operator ) {
        return $query;
    }

    return $query->whereIn( 'id', PackageTerm::query()->whereIn( 'term_id', $terms )->select( 'post_id' ) );
} );
```

See [Query Runtime](../blog/query-runtime.md) for the full query loop.

## Comments

*Since 2.1.0, under these names since 2.5.0.*

| Filter | Arguments | Returns |
|---|---|---|
| `ap.cmsFramework.comments.store.defaultStatus` | `string $status`, `Request $request` | The status of a new comment whose request sets none. The default is approved for a user who can moderate comments and pending for everyone else |
| `ap.cmsFramework.comments.rateLimit.authenticated` | `int $perMinute` | Comments a signed-in user can post per minute. The default is `60` |
| `ap.cmsFramework.comments.rateLimit.guest` | `int $perMinute` | Comments one IP address can post per minute as a guest. The default is `10` |
| `ap.cmsFramework.comment.editLink` | `string $url`, `Comment $comment` | The admin edit URL. The default is `/admin/comments/{id}/edit` |

The [public comment filters](#public-comment-access) decide what guests can read and post.

## Content types, taxonomies and custom fields

*Since 1.0.0, unless noted.*

| Filter | Arguments | Returns |
|---|---|---|
| `ap.contentTypes.registeredContentTypes` | `array $contentTypes` | Content type definitions keyed by slug |
| `ap.contentTypes.registeredCustomFields` | `array $fields` | Custom field definitions keyed by field key |
| `ap.contentTypes.registeredFieldTypes` | `array $fieldTypes` | Field type definitions keyed by slug, each a `FieldTypeDefinition` or an array for `FieldTypeDefinition::fromArray()`. A type registered with `apRegisterFieldType()` wins over a filtered one with the same slug. *Since 2.4.0* |
| `ap.taxonomies.registeredTaxonomies` | `array $taxonomies` | Taxonomy definitions keyed by slug |

```php
addFilter( 'ap.contentTypes.registeredContentTypes', function ( array $contentTypes ): array {
    $contentTypes['products'] = [
        'name'          => 'Products',
        'slug'          => 'products',
        'table_name'    => 'products',
        'model_class'   => Product::class,
        'supports'      => [ 'title', 'editor', 'featured_image' ],
        'has_archive'   => true,
        'public'        => true,
        'show_in_admin' => true,
    ];

    return $contentTypes;
} );
```

These actions run when a record is changed through its manager:

| Action | Arguments | Runs |
|---|---|---|
| `ap.contentTypes.created` | `ContentType $contentType` | After a content type is created |
| `ap.contentTypes.updated` | `ContentType $contentType` | After a content type is updated |
| `ap.contentTypes.deleting` | `ContentType $contentType` | Before a content type is deleted |
| `ap.contentTypes.deleted` | `string $slug` | After a content type is deleted |
| `ap.contentTypes.customFieldCreated` | `CustomField $field` | After a custom field is created |
| `ap.contentTypes.customFieldUpdated` | `CustomField $field` | After a custom field is updated |
| `ap.contentTypes.customFieldDeleting` | `CustomField $field` | Before a custom field is deleted |
| `ap.contentTypes.customFieldDeleted` | `string $key` | After a custom field is deleted and its columns are removed |
| `ap.contentTypes.customFieldColumnAdded` | `CustomField $field`, `string $tableName` | After a field's column is added to a content type's table |
| `ap.contentTypes.customFieldColumnRemoved` | `CustomField $field`, `string $tableName` | After a field's column is removed from a content type's table |
| `ap.taxonomies.created` | `Taxonomy $taxonomy` | After a taxonomy is created |
| `ap.taxonomies.updated` | `Taxonomy $taxonomy` | After a taxonomy is updated |
| `ap.taxonomies.deleting` | `Taxonomy $taxonomy` | Before a taxonomy is deleted |
| `ap.taxonomies.deleted` | `string $slug` | After a taxonomy is deleted |

## Dynamic content

| Filter | Arguments | Returns | Since |
|---|---|---|---|
| `ap.cmsFramework.dynamicContent.registerTypes` | `array $types` | Dynamic content type definitions keyed by slug. If a callback throws, the framework logs a warning and uses the unfiltered types | 2.4.0 |

## Admin

| Filter | Arguments | Returns | Since |
|---|---|---|---|
| `ap.cmsFramework.admin.menu` | `array $menu` | The admin menu, after it's filtered by capability and sorted. The framework checks URLs and capabilities again on what you return | 1.0.0 |
| `ap.cmsFramework.admin.middleware` | `array $middleware` | The middleware for every admin page route | 2.13.0 |
| `ap.cmsFramework.admin.dashboardWidgets` | `array $widgets`, `?User $user` | The dashboard widgets the user can see | 2.5.0 |
| `ap.cmsFramework.admin.federatedPageAction` | `Closure $action`, `string $component`, `array $config` | The route action for a plugin admin page that declares a `component`. Anything but a `Closure` is ignored | 2.10.0 |

### `ap.cmsFramework.admin.middleware`

`$middleware` is the `cms.admin.middleware` config with non-string and empty entries dropped. An empty config becomes `['web', 'auth']`. Each page's `can:{capability}` check is added after the filtered list.

```php
addFilter( 'ap.cmsFramework.admin.middleware', function ( array $middleware ): array {
    $middleware[] = 'verified';

    return $middleware;
} );
```

> **Warning:** Keep an authentication middleware in the list. An empty result falls back to `['web', 'auth']`, but a non-empty one is used as it is.

### Content edit screen

*Since 2.4.0, under these names since 2.5.0.* `ContentEditExtensions` collects extensions to the edit screen from these filters. `$context['contentType']` is the slug of the content type being edited.

| Filter | Arguments | Returns |
|---|---|---|
| `ap.cmsFramework.admin.contentEdit.panels` | `array $panels`, `array $context` | Sidebar panels |
| `ap.cmsFramework.admin.contentEdit.tabs` | `array $tabs`, `array $context` | Tabs above the main editor |
| `ap.cmsFramework.admin.contentEdit.beforeEditor` | `array $blocks`, `array $context` | Content above the main editor |
| `ap.cmsFramework.admin.contentEdit.afterEditor` | `array $blocks`, `array $context` | Content below the main editor |
| `ap.cmsFramework.admin.contentEdit.saveData` | `array $data`, `array $context` | The data to save. Anything but an array is ignored |

Each entry in the first four needs a `slug` and a `component`. It can also have a `title`, an `order` (default `50`), a `capability` and a `contentTypes` list. Entries without a `slug` or `component` are dropped. See [Injecting edit-screen panels & tabs](../plugin-authoring.md#injecting-edit-screen-panels--tabs).

## Assets

*Since 1.0.0, under these names since 2.5.0.*

| Filter | Arguments | Returns |
|---|---|---|
| `ap.cmsFramework.admin.enqueuedAssets` | `array $assets` | Admin assets, keyed by handle |
| `ap.cmsFramework.public.enqueuedAssets` | `array $assets` | Public assets, keyed by handle |
| `ap.cmsFramework.auth.enqueuedAssets` | `array $assets` | Signed-in area assets, keyed by handle |

Each asset is an array with a `path` string and an `inFooter` boolean. The [asset helpers](functions.md#assets) are usually simpler.

## Settings

| Filter | Arguments | Returns | Since |
|---|---|---|---|
| `ap.settings.registeredSettings` | `array $settings` | Setting definitions keyed by setting key, each with `default`, `type` and `callback` | 1.0.0 |

See [Settings hooks and events](../settings/hooks-and-events.md).

## Users and roles

| Hook | Type | Arguments | Runs |
|---|---|---|---|
| `ap.rbac.roleRegistered` | Action | `Role $role` | After `ap_register_role()` or `RoleManager::register()` creates or finds a role |
| `ap.rbac.permissionRegistered` | Action | `Permission $permission` | After `ap_register_permission()` or `PermissionManager::register()` creates or finds a permission |

*Since 1.0.0, under these names since 2.5.0.*

## Notifications

*Since 1.0.0.*

| Hook | Type | Arguments | Runs |
|---|---|---|---|
| `ap.notifications.registeredNotifications` | Filter | `array $notifications` | When the registered notification types are read. Return the types keyed by notification key |
| `ap.notifications.sendNotification` | Action | `Notification $notification`, `array $userIds`, `string $key` | After a notification is sent |
| `ap.notifications.readNotification` | Action | `int $notificationId`, `int $userId` | After a user marks a notification as read |
| `ap.notifications.dismissNotification` | Action | `int $notificationId`, `int $userId` | After a user dismisses a notification |

See [Notifications hooks and events](../notifications/hooks-and-events.md) for examples.

## Plugins

| Action | Arguments | Runs |
|---|---|---|
| `ap.cmsFramework.plugin.installing` | `string $slug` | Before an extracted plugin is saved to the database |
| `ap.cmsFramework.plugin.installed` | `string $slug`, `Plugin $plugin` | After a plugin is installed |
| `ap.cmsFramework.plugin.activating` | `string $slug` | Before a plugin is activated |
| `ap.cmsFramework.plugin.hookRegistered` | `string $slug`, `array $hooks` | After an activated plugin's service provider has started. `$hooks` is the `hooks` list from `plugin.json`, or an empty array. *Since 2.5.0* |
| `ap.cmsFramework.plugin.activated` | `string $slug`, `Plugin $plugin` | After a plugin is activated |
| `ap.cmsFramework.plugin.deactivating` | `string $slug` | Before a plugin is deactivated |
| `ap.cmsFramework.plugin.deactivated` | `string $slug` | After a plugin is deactivated |
| `ap.cmsFramework.plugin.updating` | `string $slug`, `string $oldVersion`, `string $newVersion` | Before an available update is backed up and downloaded |
| `ap.cmsFramework.plugin.updated` | `string $slug`, `string $newVersion` | After an update is installed |
| `ap.cmsFramework.plugin.deleting` | `string $slug` | Before a plugin is torn down |
| `ap.cmsFramework.plugin.deleted` | `string $slug` | After the plugin's row and files are gone |
| `ap.cmsFramework.plugin.versionCheckSkipped` | `string $slug`, `array $details` | When a plugin's minimum version can't be compared, so activation goes ahead without the check. *Since 2.14.0* |

`$details` in `versionCheckSkipped` holds `constraint` (`framework` or `app`), `required_version`, `host_version` and `reason` (`unresolved` or `not_semver`).

> **Note:** A plugin's own `deleting` callback only runs if its service provider booted in the same request, which usually isn't the case for a plugin deactivated earlier. For cleanup a plugin owns, see [Uninstalling](../plugin-authoring.md#uninstalling).

| Filter | Arguments | Returns |
|---|---|---|
| `ap.plugins.federatedModules` | `array $modules` | Module Federation descriptors. The framework adds its plugins' modules to this filter, and the host application applies it. See [Federated React modules](../plugin-authoring.md#federated-react-modules) |

## Themes

| Action | Arguments | Runs |
|---|---|---|
| `ap.cmsFramework.theme.installing` | `string $slug`, `array $manifest` | Before an uploaded theme is installed. Throw an exception to cancel |
| `ap.cmsFramework.theme.installed` | `string $slug`, `array $manifest` | After a theme is installed |
| `ap.cmsFramework.theme.activating` | `string $slug`, `array $theme` | Before a theme is activated. Throw an exception to cancel |
| `ap.cmsFramework.theme.activated` | `string $slug`, `array $theme` | After a theme is activated |
| `ap.cmsFramework.theme.updating` | `string $slug`, `string $oldVersion`, `string $newVersion` | Before an available update is backed up and downloaded. Throw an exception to cancel. *Since 2.8.0* |
| `ap.cmsFramework.theme.updated` | `string $slug`, `string $newVersion`, `array $manifest` | After an update is installed. *Since 2.8.0* |

See [Lifecycle hooks](../themes/lifecycle-hooks.md) for the order they run in.

*Since 2.5.0*, the theme asset Blade directives filter what they print. Return an array. Anything else prints nothing.

| Filter | Arguments | Directive |
|---|---|---|
| `ap.themes.frontendStyles` | `array $entries`, `string $slug` | `@themeFrontendStyles` |
| `ap.themes.frontendScripts` | `array $entries`, `string $slug` | `@themeFrontendScripts` |
| `ap.themes.editorStyles` | `array $entries`, `string $slug` | `@themeEditorStyles` |

## Site editor

| Hook | Type | Arguments | Runs | Since |
|---|---|---|---|---|
| `ap.cmsFramework.siteEditor.blockContent` | Filter | `array $blocks`, `?array $storedBlocks`, `string $context` | Before block content is saved. Return the blocks to save. `$context` is `template`, `template-part`, `block` or `block-pattern` | 2.15.0 |
| `ap.cmsFramework.globalStyles.css` | Filter | `string $css`, `ResolvedGlobalStyles $styles` | Each time the global styles CSS is output. Your changes aren't cached. Anything but a string is ignored | 2.15.0 |
| `ap.cmsFramework.siteEditor.reverted` | Action | `string $type`, `?string $slug`, `string $theme` | After an override is deleted. `$type` is `template`, `template-part`, `global-styles` or `menu-location`. `$slug` is `null` for global styles | 2.16.0 |

See [Site editor hooks and events](../site-editor/hooks-and-events.md).

## Abilities

Each policy method passes the capability it checks through a filter, so an app can require a different one. The first argument is the default capability. Return the capability to check. *Under these names since 2.5.0.*

```php
addFilter( 'ap.cmsFramework.abilities.posts.publish', function ( string $capability, Post $post ): string {
    return 'press-release' === ( $post->metadata['type'] ?? null ) ? 'pressReleases.publish' : $capability;
} );
```

`updateOwn` and `deleteOwn` run only when the user doesn't have the wider capability, and only allow the record's own author.

#### Posts

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.posts.viewAny` | `posts.view` | None |
| `ap.cmsFramework.abilities.posts.view` | `posts.view` | `Post $post` |
| `ap.cmsFramework.abilities.posts.create` | `posts.create` | None |
| `ap.cmsFramework.abilities.posts.update` | `posts.edit` | `Post $post` |
| `ap.cmsFramework.abilities.posts.updateOwn` | `posts.editOwn` | `Post $post` |
| `ap.cmsFramework.abilities.posts.delete` | `posts.delete` | `Post $post` |
| `ap.cmsFramework.abilities.posts.deleteOwn` | `posts.deleteOwn` | `Post $post` |
| `ap.cmsFramework.abilities.posts.publish` | `posts.publish` | `Post $post` |

#### Post categories

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.postCategories.viewAny` | `postCategories.manage` | None |
| `ap.cmsFramework.abilities.postCategories.view` | `postCategories.manage` | `PostCategory $category` |
| `ap.cmsFramework.abilities.postCategories.create` | `postCategories.manage` | None |
| `ap.cmsFramework.abilities.postCategories.update` | `postCategories.manage` | `PostCategory $category` |
| `ap.cmsFramework.abilities.postCategories.delete` | `postCategories.manage` | `PostCategory $category` |

#### Post tags

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.postTags.viewAny` | `postTags.manage` | None |
| `ap.cmsFramework.abilities.postTags.view` | `postTags.manage` | `PostTag $tag` |
| `ap.cmsFramework.abilities.postTags.create` | `postTags.manage` | None |
| `ap.cmsFramework.abilities.postTags.update` | `postTags.manage` | `PostTag $tag` |
| `ap.cmsFramework.abilities.postTags.delete` | `postTags.manage` | `PostTag $tag` |

#### Comments

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.comments.moderate` | `comments.moderate` | `?Comment $comment = null`. Not always passed, so keep the default |
| `ap.cmsFramework.abilities.comments.viewAny` | `comments.view` | None |
| `ap.cmsFramework.abilities.comments.view` | `comments.view` | `Comment $comment` |
| `ap.cmsFramework.abilities.comments.create` | `comments.create` | None |
| `ap.cmsFramework.abilities.comments.update` | `comments.edit` | `Comment $comment` |
| `ap.cmsFramework.abilities.comments.updateOwn` | `comments.editOwn` | `Comment $comment` |
| `ap.cmsFramework.abilities.comments.delete` | `comments.delete` | `Comment $comment` |
| `ap.cmsFramework.abilities.comments.deleteOwn` | `comments.deleteOwn` | `Comment $comment` |

#### Pages

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.pages.viewAny` | `pages.view` | None |
| `ap.cmsFramework.abilities.pages.view` | `pages.view` | `Page $page` |
| `ap.cmsFramework.abilities.pages.create` | `pages.create` | None |
| `ap.cmsFramework.abilities.pages.update` | `pages.edit` | `Page $page` |
| `ap.cmsFramework.abilities.pages.updateOwn` | `pages.editOwn` | `Page $page` |
| `ap.cmsFramework.abilities.pages.delete` | `pages.delete` | `Page $page` |
| `ap.cmsFramework.abilities.pages.deleteOwn` | `pages.deleteOwn` | `Page $page` |
| `ap.cmsFramework.abilities.pages.publish` | `pages.publish` | `Page $page` |

#### Page categories

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.pageCategories.viewAny` | `pageCategories.manage` | None |
| `ap.cmsFramework.abilities.pageCategories.view` | `pageCategories.manage` | `PageCategory $category` |
| `ap.cmsFramework.abilities.pageCategories.create` | `pageCategories.manage` | None |
| `ap.cmsFramework.abilities.pageCategories.update` | `pageCategories.manage` | `PageCategory $category` |
| `ap.cmsFramework.abilities.pageCategories.delete` | `pageCategories.manage` | `PageCategory $category` |

#### Page tags

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.pageTags.viewAny` | `pageTags.manage` | None |
| `ap.cmsFramework.abilities.pageTags.view` | `pageTags.manage` | `PageTag $tag` |
| `ap.cmsFramework.abilities.pageTags.create` | `pageTags.manage` | None |
| `ap.cmsFramework.abilities.pageTags.update` | `pageTags.manage` | `PageTag $tag` |
| `ap.cmsFramework.abilities.pageTags.delete` | `pageTags.manage` | `PageTag $tag` |

#### Content types

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.contentTypes.viewAny` | `contentTypes.manage` | None |
| `ap.cmsFramework.abilities.contentTypes.view` | `contentTypes.manage` | `ContentType $contentType` |
| `ap.cmsFramework.abilities.contentTypes.create` | `contentTypes.manage` | None |
| `ap.cmsFramework.abilities.contentTypes.update` | `contentTypes.manage` | `ContentType $contentType` |
| `ap.cmsFramework.abilities.contentTypes.delete` | `contentTypes.manage` | `ContentType $contentType` |

#### Custom fields

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.customFields.viewAny` | `customFields.manage` | None |
| `ap.cmsFramework.abilities.customFields.view` | `customFields.manage` | `CustomField $customField` |
| `ap.cmsFramework.abilities.customFields.create` | `customFields.manage` | None |
| `ap.cmsFramework.abilities.customFields.update` | `customFields.manage` | `CustomField $customField` |
| `ap.cmsFramework.abilities.customFields.delete` | `customFields.manage` | `CustomField $customField` |

#### Taxonomies

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.taxonomies.viewAny` | `taxonomies.manage` | None |
| `ap.cmsFramework.abilities.taxonomies.view` | `taxonomies.manage` | `Taxonomy $taxonomy` |
| `ap.cmsFramework.abilities.taxonomies.create` | `taxonomies.manage` | None |
| `ap.cmsFramework.abilities.taxonomies.update` | `taxonomies.manage` | `Taxonomy $taxonomy` |
| `ap.cmsFramework.abilities.taxonomies.delete` | `taxonomies.manage` | `Taxonomy $taxonomy` |

#### Dynamic content types

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.dynamicContent.viewAny` | `manage_dynamic_content` | None |
| `ap.cmsFramework.abilities.dynamicContent.view` | `manage_dynamic_content` | `DynamicContentType $type` |
| `ap.cmsFramework.abilities.dynamicContent.create` | `manage_dynamic_content` | None |
| `ap.cmsFramework.abilities.dynamicContent.update` | `manage_dynamic_content` | `DynamicContentType $type` |
| `ap.cmsFramework.abilities.dynamicContent.delete` | `manage_dynamic_content` | `DynamicContentType $type` |

#### Dynamic content records

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.dynamicContent.record.viewAny` | `manage_dynamic_content` | `?DynamicContentType $type` |
| `ap.cmsFramework.abilities.dynamicContent.record.view` | `manage_dynamic_content` | `DynamicContentType $type` |
| `ap.cmsFramework.abilities.dynamicContent.record.create` | `manage_dynamic_content` | `?DynamicContentType $type` |
| `ap.cmsFramework.abilities.dynamicContent.record.update` | `manage_dynamic_content` | `DynamicContentType $type` |
| `ap.cmsFramework.abilities.dynamicContent.record.delete` | `manage_dynamic_content` | `DynamicContentType $type` |

#### Settings

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.settings.viewAny` | `settings.manage` | None |
| `ap.cmsFramework.abilities.settings.view` | `settings.manage` | `Setting $setting` |
| `ap.cmsFramework.abilities.settings.create` | `settings.manage` | None |
| `ap.cmsFramework.abilities.settings.update` | `settings.manage` | None |
| `ap.cmsFramework.abilities.settings.delete` | `settings.delete` | None |
| `ap.cmsFramework.abilities.settings.restore` | `settings.manage` | None |
| `ap.cmsFramework.abilities.settings.forceDelete` | `settings.delete` | None |

#### Users

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.user.viewAny` | `users.manage` | None |
| `ap.cmsFramework.abilities.user.view` | `users.manage` | None |
| `ap.cmsFramework.abilities.user.create` | `users.manage` | None |
| `ap.cmsFramework.abilities.user.update` | `users.manage` | None |
| `ap.cmsFramework.abilities.user.delete` | `users.delete` | None |

#### Roles

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.role.viewAny` | `roles.manage` | None |
| `ap.cmsFramework.abilities.role.view` | `roles.manage` | None |
| `ap.cmsFramework.abilities.role.create` | `roles.manage` | None |
| `ap.cmsFramework.abilities.role.update` | `roles.manage` | None |
| `ap.cmsFramework.abilities.role.delete` | `roles.delete` | None |
| `ap.cmsFramework.abilities.role.restore` | `roles.manage` | None |
| `ap.cmsFramework.abilities.role.forceDelete` | `roles.delete` | None |

#### Permissions

| Filter | Default capability | Extra argument |
|---|---|---|
| `ap.cmsFramework.abilities.permissions.viewAny` | `permissions.viewAny` | None |
| `ap.cmsFramework.abilities.permissions.view` | `permissions.view` | None |
| `ap.cmsFramework.abilities.permissions.create` | `permissions.create` | None |
| `ap.cmsFramework.abilities.permissions.update` | `permissions.update` | None |
| `ap.cmsFramework.abilities.permissions.delete` | `permissions.delete` | None |
| `ap.cmsFramework.abilities.permissions.restore` | `permissions.restore` | None |
| `ap.cmsFramework.abilities.permissions.forceDelete` | `permissions.forceDelete` | None |

#### Site editor

*Since 2.15.0.* These choose the ability each group of site editor routes needs.

| Filter | Default ability | Covers |
|---|---|---|
| `ap.cmsFramework.abilities.siteEditor.read` | `manage-content` | Every site editor route. A user with the structure ability also passes |
| `ap.cmsFramework.abilities.siteEditor.structure` | `manage-themes` | Changing templates, template parts, global styles, menus and menu locations |
| `ap.cmsFramework.abilities.siteEditor.content` | `manage-content` | Changing patterns |

### Public comment access

These filters return a boolean, not a capability. *Since 2.1.0, under these names since 2.5.0.*

| Filter | Arguments | Default | Controls |
|---|---|---|---|
| `ap.cmsFramework.abilities.comments.viewAny.public` | `bool $allowed` | `true` | Whether anyone can list approved comments |
| `ap.cmsFramework.abilities.comments.view.public` | `bool $allowed`, `Comment $comment` | `true` | Whether anyone can read an approved comment |
| `ap.cmsFramework.abilities.comments.create.public` | `bool $allowed` | `true` | Whether guests can post comments |

## Hooks for a host to apply

| Filter | Arguments | Returns |
|---|---|---|
| `ap.users.settings.sections` | `array $sections` | User settings tabs keyed by section key, each with a `label` and `order` |

The framework adds to this filter through `apRegisterUserSettingsSection()` but doesn't apply it. Apply it where your app renders the user settings screen:

```php
$sections = applyFilters( 'ap.users.settings.sections', [] );
```

## Hooks from other packages

The framework adds callbacks to these filters when `artisanpack-ui/visual-editor` is installed. That package owns and applies them.

| Filter | What the framework adds |
|---|---|
| `ap.visual-editor.resources` | `posts`, `pages` and custom content types that use `HasBlockContent` |
| `ap.visual-editor.templates` | Templates from the active theme and the database |
| `ap.visual-editor.template-parts` | Template parts from the active theme and the database |
| `ap.visual-editor.patterns` | Theme and user patterns |
| `ap.visual-editor.global-styles` | The active theme's resolved global styles |
| `ap.visual-editor.navigation` | Menus keyed by location |
| `ap.visualEditor.query.postTypes` | Custom content types for the Query Loop. *Since 2.19.1* |
| `ap.visualEditor.taxonomies` | Those content types' taxonomies. *Since 2.19.1* |

## Renamed hooks

2.5.0 renamed these hooks. The old names still work but are deprecated.

| Old name | New name |
|---|---|
| `ap.admin.menu` | `ap.cmsFramework.admin.menu` |
| `ap.admin.enqueuedAssets` | `ap.cmsFramework.admin.enqueuedAssets` |
| `ap.public.enqueuedAssets` | `ap.cmsFramework.public.enqueuedAssets` |
| `ap.auth.enqueuedAssets` | `ap.cmsFramework.auth.enqueuedAssets` |
| `ap.admin.contentEdit.{name}` | `ap.cmsFramework.admin.contentEdit.{name}` |
| `ap.dynamic_content.register-types` | `ap.cmsFramework.dynamicContent.registerTypes` |
| `ap.roleRegistered` | `ap.rbac.roleRegistered` |
| `ap.permissionRegistered` | `ap.rbac.permissionRegistered` |
| `plugin.{event}`, except `hookRegistered` | `ap.cmsFramework.plugin.{event}` |
| `theme.{event}`, except `updating` and `updated` | `ap.cmsFramework.theme.{event}` |
| `comment.editLink` | `ap.cmsFramework.comment.editLink` |
| `comments.store.defaultStatus` | `ap.cmsFramework.comments.store.defaultStatus` |
| `comments.rate-limit.guest` | `ap.cmsFramework.comments.rateLimit.guest` |
| `comments.rate-limit.authenticated` | `ap.cmsFramework.comments.rateLimit.authenticated` |
| `comments.form.action` | `ap.cmsFramework.comments.form.action`, which visual-editor fires |
| `{resource}.{ability}`, such as `posts.viewAny`, for the resources below | `ap.cmsFramework.abilities.{resource}.{ability}` |

The old ability names work for these resources only: `posts`, `pages`, `comments`, `postTags`, `postCategories`, `pageTags`, `pageCategories`, `contentTypes`, `taxonomies`, `customFields`, `dynamicContent`, `permissions`, `settings` and `role`. Other filters, such as the `user` and `siteEditor` ones, never had an old name.
