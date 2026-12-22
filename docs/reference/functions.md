---
title: Functions
menu_order: 30
redirect_from: helpers
---

# Functions

The global helper functions that the CMS Framework adds. Your app can replace any of them by defining a function with the same name first.

## Settings

See [Settings](../settings.md) for the full guide.

### `apRegisterSetting()`

Registers a setting with its default value, sanitizer and type.

```php
apRegisterSetting( string $key, mixed $defaultValue, callable $callback, SettingType $type = SettingType::String ): void
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$key` | `string` | Required | The setting key |
| `$defaultValue` | `mixed` | Required | The value to use until one is saved |
| `$callback` | `callable` | Required | Receives a new value and returns the sanitized value to save |
| `$type` | `SettingType` | `SettingType::String` | How the value is cast. See [`SettingType`](enums.md#settingtype) |

**Since:** 1.0.0

```php
use ArtisanPackUI\CMSFramework\Modules\Settings\Enums\SettingType;

apRegisterSetting(
    key: 'site.posts_per_page',
    defaultValue: 10,
    callback: fn ( $value ): int => max( 1, (int) $value ),
    type: SettingType::Integer,
);
```

### `apGetSetting()`

Gets a setting.

```php
apGetSetting( string $key, mixed $default = null ): mixed
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$key` | `string` | Required | The setting key |
| `$default` | `mixed` | `null` | The value to return when none is saved. It wins over the registered default |

**Returns:** The saved value, then `$default`, then the registered default.

**Since:** 1.0.0

```php
$perPage = apGetSetting( 'site.posts_per_page' );
```

### `apUpdateSetting()`

Sanitizes and saves a setting. A registered setting uses its own sanitizer and type. An unregistered one is saved as it is.

```php
apUpdateSetting( string $key, mixed $value ): void
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$key` | `string` | Required | The setting key |
| `$value` | `mixed` | Required | The new value |

**Since:** 1.0.0

```php
apUpdateSetting( 'site.posts_per_page', 20 );
```

## Users, roles and permissions

See [Roles and Permissions](../users/roles-and-permissions.md) for the full guide.

### `ap_register_role()`

Creates a role, or finds the existing one with that slug.

```php
ap_register_role( string $slug, string $name ): Role
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The role slug |
| `$name` | `string` | Required | The display name, used only when the role is created |

**Returns:** The `Role` model.

**Since:** 1.0.0

```php
ap_register_role( 'editor', 'Editor' );
```

### `ap_register_permission()`

Creates a permission, or finds the existing one with that slug.

```php
ap_register_permission( string $slug, string $name ): Permission
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The permission slug, which is also its Gate ability |
| `$name` | `string` | Required | The display name, used only when the permission is created |

**Returns:** The `Permission` model.

**Since:** 1.0.0

```php
ap_register_permission( 'posts.publish', 'Publish posts' );
```

### `ap_add_permission_to_role()`

Gives a role a permission. Throws `ModelNotFoundException` if either doesn't exist.

```php
ap_add_permission_to_role( string $roleSlug, string $permissionSlug ): void
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$roleSlug` | `string` | Required | The role slug |
| `$permissionSlug` | `string` | Required | The permission slug |

**Since:** 1.0.0

```php
ap_add_permission_to_role( 'editor', 'posts.publish' );
```

### `apRegisterUserSettingsSection()`

Adds a tab to the user settings screen. The host application renders that screen. See [Hooks for a host to apply](hooks.md#hooks-for-a-host-to-apply).

```php
apRegisterUserSettingsSection( string $key, string $label, int $order = 50 ): void
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$key` | `string` | Required | The section key |
| `$label` | `string` | Required | The tab label |
| `$order` | `int` | `50` | The sort order. Lower numbers come first |

**Since:** 1.0.0

```php
apRegisterUserSettingsSection( 'profile', __( 'Profile' ), 10 );
```

## Admin menu and pages

See [Menu and Pages](../admin/menu-and-pages.md) for the full guide.

### `apAddAdminSection()`

Adds a section that groups pages in the admin menu.

```php
apAddAdminSection( string $slug, string $title, int $order = 99 ): void
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The section slug |
| `$title` | `string` | Required | The section heading |
| `$order` | `int` | `99` | The sort order |

**Since:** 1.0.0

```php
apAddAdminSection( 'content', __( 'Content' ), 10 );
```

### `apAddAdminPage()`

Adds a page to the admin menu and registers its route under `/admin`.

```php
apAddAdminPage( string $title, string $slug, ?string $sectionSlug, array $options = [] ): void
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$title` | `string` | Required | The page title |
| `$slug` | `string` | Required | The URL path under `/admin` |
| `$sectionSlug` | `?string` | Required | The section to put the page in, or `null` for the top level |
| `$options` | `array` | `[]` | See the options below |

**Since:** 1.0.0

```php
apAddAdminPage( __( 'Posts' ), 'posts', 'content', [
    'action'     => [ PostController::class, 'index' ],
    'icon'       => 'fas.file-lines',
    'capability' => 'posts.view',
    'order'      => 10,
] );
```

| Option | Default | Description |
|---|---|---|
| `action` | None | The route action: a closure, an invokable class, a `Class@method` string or a `[ Class::class, 'method' ]` array. A Blade view name doesn't work |
| `icon` | `fas.users` | The icon name |
| `capability` | `access_admin_dashboard` | The ability a user needs to see and open the page |
| `order` | `99` | The sort order |
| `menuTitle` | The page title | A different title for the menu |

### `apAddSubAdminPage()`

Adds a page under another admin page. Takes the same options as `apAddAdminPage()`, plus `showInMenu` (default `true`). Set it to `false` to register the route without a menu item.

```php
apAddSubAdminPage( string $title, string $slug, string $parentSlug, array $options = [] ): void
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$title` | `string` | Required | The page title |
| `$slug` | `string` | Required | The URL path under `/admin` |
| `$parentSlug` | `string` | Required | The parent page's slug |
| `$options` | `array` | `[]` | See above |

**Since:** 1.0.0

```php
apAddSubAdminPage( __( 'Add post' ), 'posts/create', 'posts', [
    'action'     => [ PostController::class, 'create' ],
    'capability' => 'posts.create',
] );
```

### `apGetAdminMenu()`

Gets the admin menu for the current user.

```php
apGetAdminMenu(): array
```

**Returns:** The sorted menu, without the pages the user can't open.

**Since:** 1.0.0

```php
$menu = apGetAdminMenu();
```

## Assets

Each area of a site has its own set of asset helpers. See [Core Assets](../core/assets.md) for the full guide.

| Area | Add | Remove | List |
|---|---|---|---|
| Admin | `apAdminEnqueueAsset()` | `apAdminDequeueAsset()` | `apAdminAssets()` |
| Public site | `apPublicEnqueueAsset()` | `apPublicDequeueAsset()` | `apPublicAssets()` |
| Signed-in area | `apAuthEnqueueAsset()` | `apAuthDequeueAsset()` | `apAuthAssets()` |

All three sets have the same signatures:

```php
apAdminEnqueueAsset( string $handle, string $path, bool $inFooter = false ): void
apAdminDequeueAsset( string $handle ): void
apAdminAssets(): array
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$handle` | `string` | Required | A unique name for the asset |
| `$path` | `string` | Required | The asset's URL or path |
| `$inFooter` | `bool` | `false` | Whether to load it in the footer |

**Returns:** the list helpers return assets keyed by handle, each with a `path` and `inFooter`.

**Since:** 1.0.0

```php
apPublicEnqueueAsset( 'site', Vite::asset( 'resources/js/app.js' ), true );
```

## Content types and fields

See [Content types](../content-types.md) for the full guide.

### `getContentType()`

Gets a content type.

```php
getContentType( string $slug ): ?ContentType
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The content type slug |

**Returns:** The `ContentType`, or `null` if there isn't one.

**Since:** 1.0.0

```php
$contentType = getContentType( 'products' );
```

### `contentTypeExists()`

Checks whether a content type exists.

```php
contentTypeExists( string $slug ): bool
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The content type slug |

**Returns:** `true` if it exists.

**Since:** 1.0.0

```php
if ( contentTypeExists( 'products' ) ) {
    // ...
}
```

### `apRegisterFieldType()`

Registers a custom field type. See [Registering custom field types](../plugin-authoring.md#registering-custom-field-types).

```php
apRegisterFieldType( string $slug, FieldTypeDefinition|array $definition ): FieldTypeDefinition
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The field type slug |
| `$definition` | `FieldTypeDefinition\|array` | Required | The definition. An array can have `label`, `column_type`, `validation_rules`, `editor_component`, `renderer_component` and `meta` |

**Returns:** The registered `FieldTypeDefinition`.

**Since:** 2.4.0

```php
apRegisterFieldType( 'rating', [
    'label'            => __( 'Rating' ),
    'column_type'      => 'integer',
    'validation_rules' => [ 'integer', 'min:1', 'max:5' ],
] );
```

### `apGetFieldType()`

Gets a registered field type.

```php
apGetFieldType( string $slug ): ?FieldTypeDefinition
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The field type slug |

**Returns:** The `FieldTypeDefinition`, or `null` if there isn't one.

**Since:** 2.4.0

```php
$rating = apGetFieldType( 'rating' );
```

### `apRegisteredFieldTypes()`

Gets every registered field type.

```php
apRegisteredFieldTypes(): array
```

**Returns:** `FieldTypeDefinition` objects keyed by slug.

**Since:** 2.4.0

```php
$fieldTypes = apRegisteredFieldTypes();
```

## Blog

See [Blog](../blog.md) for the full guide.

### `getPost()`

Gets a post by ID.

```php
getPost( int $id, array|string $with = [] ): ?Post
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$id` | `int` | Required | The post ID |
| `$with` | `array\|string` | `[]` | Relationships to load |

**Returns:** The `Post`, or `null` if there isn't one.

**Since:** 1.0.0

```php
$post = getPost( 1, [ 'author', 'categories' ] );
```

### `getPostBySlug()`

Gets a post by slug.

```php
getPostBySlug( string $slug, array|string $with = [] ): ?Post
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The post slug |
| `$with` | `array\|string` | `[]` | Relationships to load |

**Returns:** The `Post`, or `null` if there isn't one.

**Since:** 1.0.0

```php
$post = getPostBySlug( 'hello-world' );
```

### `getRecentPosts()`

Gets the newest published posts.

```php
getRecentPosts( int $limit = 10, array|string $with = [] ): Collection
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$limit` | `int` | `10` | The most posts to return |
| `$with` | `array\|string` | `[]` | Relationships to load |

**Returns:** A collection of `Post` models.

**Since:** 1.0.0

```php
$posts = getRecentPosts( 5, 'author' );
```

### `getBlogArchive()`

Gets posts that match a set of filters.

```php
getBlogArchive( array $filters = [] ): Collection
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$filters` | `array` | `[]` | Any of `status`, `category`, `tag`, `author`, `year`, `month`, `day`, `search` and `limit` |

**Returns:** A collection of `Post` models.

**Since:** 1.0.0

```php
$posts = getBlogArchive( [ 'category' => 'news', 'year' => 2026 ] );
```

### `postExists()`

Checks whether a post exists.

```php
postExists( int|string $identifier ): bool
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$identifier` | `int\|string` | Required | The post ID or slug |

**Returns:** `true` if it exists.

**Since:** 1.0.0

```php
postExists( 'hello-world' );
```

### `getPostCategory()`

Gets a post category by ID.

```php
getPostCategory( int $id, array|string $with = [] ): ?PostCategory
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$id` | `int` | Required | The category ID |
| `$with` | `array\|string` | `[]` | Relationships to load |

**Returns:** The `PostCategory`, or `null` if there isn't one.

**Since:** 1.0.0

```php
$category = getPostCategory( 1 );
```

### `getPostCategoryBySlug()`

Gets a post category by slug.

```php
getPostCategoryBySlug( string $slug, array|string $with = [] ): ?PostCategory
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The category slug |
| `$with` | `array\|string` | `[]` | Relationships to load |

**Returns:** The `PostCategory`, or `null` if there isn't one.

**Since:** 1.0.0

```php
$category = getPostCategoryBySlug( 'news' );
```

### `postCategoryExists()`

Checks whether a post category exists.

```php
postCategoryExists( int|string $identifier ): bool
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$identifier` | `int\|string` | Required | The category ID or slug |

**Returns:** `true` if it exists.

**Since:** 1.0.0

```php
postCategoryExists( 'news' );
```

### `getPostTag()`

Gets a post tag by ID.

```php
getPostTag( int $id, array|string $with = [] ): ?PostTag
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$id` | `int` | Required | The tag ID |
| `$with` | `array\|string` | `[]` | Relationships to load |

**Returns:** The `PostTag`, or `null` if there isn't one.

**Since:** 1.0.0

```php
$tag = getPostTag( 1 );
```

### `getPostTagBySlug()`

Gets a post tag by slug.

```php
getPostTagBySlug( string $slug, array|string $with = [] ): ?PostTag
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The tag slug |
| `$with` | `array\|string` | `[]` | Relationships to load |

**Returns:** The `PostTag`, or `null` if there isn't one.

**Since:** 1.0.0

```php
$tag = getPostTagBySlug( 'news' );
```

### `postTagExists()`

Checks whether a post tag exists.

```php
postTagExists( int|string $identifier ): bool
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$identifier` | `int\|string` | Required | The tag ID or slug |

**Returns:** `true` if it exists.

**Since:** 1.0.0

```php
postTagExists( 'news' );
```

## Pages

### `getPage()`

Gets a page by slug.

```php
getPage( string $slug ): ?Page
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The page slug |

**Returns:** The `Page`, or `null` if there isn't one.

**Since:** 1.0.0

```php
$page = getPage( 'about' );
```

### `getPageTree()`

Gets top-level pages with their child pages nested under them.

```php
getPageTree( array $filters = [] ): Collection
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$filters` | `array` | `[]` | Any of `status`, `author`, `template` and `search` |

**Returns:** A collection of `Page` models.

**Since:** 1.0.0

> **Warning:** The filters apply only to top-level pages. Child pages are always included, even drafts, so filter them yourself before you show the tree to visitors.

```php
use ArtisanPackUI\CMSFramework\Modules\Pages\Models\Page;
use Illuminate\Support\Collection;

$withoutDrafts = function ( Collection $pages ) use ( &$withoutDrafts ): Collection {
    return $pages
        ->filter( fn ( Page $page ): bool => 'published' === $page->status->value )
        ->each( fn ( Page $page ) => $page->setRelation( 'children', $withoutDrafts( $page->children ) ) )
        ->values();
};

$pages = $withoutDrafts( getPageTree( [ 'status' => 'published' ] ) );
```

## Dynamic content

### `apRegisterDynamicContentType()`

Registers a dynamic content type in code.

```php
apRegisterDynamicContentType( string $slug, array $definition ): void
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$slug` | `string` | Required | The type slug |
| `$definition` | `array` | Required | Can have `name`, `description`, `icon`, `cardinality` (`singleton`, the default, or `collection`), `fields` and `records`. Each field needs a `slug` and can have a `label`, `type`, `options`, `default` and `required` |

**Since:** 2.4.0

```php
apRegisterDynamicContentType( 'business', [
    'name'   => __( 'Business details' ),
    'fields' => [
        [ 'slug' => 'phone', 'label' => __( 'Phone' ), 'type' => 'text' ],
    ],
] );
```

### `apRenderContent()`

Replaces dynamic content tokens such as `{{business.phone}}` in a string.

```php
apRenderContent( string $content, array $context = [] ): string
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$content` | `string` | Required | The text with tokens |
| `$context` | `array` | `[]` | Extra details for log entries |

**Returns:** The text with each token replaced. The text around the tokens isn't escaped, so escape or sanitize it first if it comes from a user.

**Since:** 2.4.0

```php
echo apRenderContent( 'Call {{business.phone}}' );
```

### `apDynamicContentSignature()`

Gets a signature of the dynamic content a string uses. For content stored in the database, it changes when a record is updated, so you can use it in a cache key along with the text itself.

```php
apDynamicContentSignature( string $content ): string
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$content` | `string` | Required | The text with tokens |

**Returns:** The signature, or `dc:none` when the text has no tokens.

**Since:** 2.4.0

> **Warning:** For a type registered in code, the signature never changes, even when its `records` callback returns different values. Add your own version to the cache key, or don't cache that content.

```php
$html = Cache::remember(
    'intro:' . md5( $intro ) . ':' . apDynamicContentSignature( $intro ),
    3600,
    fn (): string => apRenderContent( $intro ),
);
```

## Notifications

See [Notifications](../notifications.md) for the full guide.

### `apRegisterNotification()`

Registers a notification type.

```php
apRegisterNotification( string $key, string $title, string $content, NotificationType $type = NotificationType::Info, bool $sendEmail = false, array $metadata = [] ): void
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$key` | `string` | Required | The notification key |
| `$title` | `string` | Required | The default title |
| `$content` | `string` | Required | The default text |
| `$type` | `NotificationType` | `NotificationType::Info` | `Error`, `Warning`, `Success` or `Info` |
| `$sendEmail` | `bool` | `false` | Whether to send an email too |
| `$metadata` | `array` | `[]` | Extra data to store with it |

**Since:** 1.0.0

```php
apRegisterNotification(
    key: 'post.published',
    title: __( 'Post published' ),
    content: __( 'Your post is live.' ),
    type: NotificationType::Success,
);
```

### `apSendNotification()`

Sends a registered notification to users.

```php
apSendNotification( string $key, array $userIds, array $overrides = [] ): ?Notification
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$key` | `string` | Required | The notification key |
| `$userIds` | `array` | Required | The IDs of the users to notify |
| `$overrides` | `array` | `[]` | Values that replace the registered ones for this notification |

**Returns:** The `Notification`, or `null` if it wasn't sent.

**Since:** 1.0.0

```php
apSendNotification( 'post.published', [ $post->author_id ] );
```

### `apSendNotificationByRole()`

Sends a registered notification to everyone with a role.

```php
apSendNotificationByRole( string $key, string $role, array $overrides = [] ): ?Notification
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$key` | `string` | Required | The notification key |
| `$role` | `string` | Required | The role's name, not its slug |
| `$overrides` | `array` | `[]` | Values that replace the registered ones for this notification |

**Returns:** The `Notification`, or `null` if it wasn't sent.

**Since:** 1.0.0

```php
apSendNotificationByRole( 'post.published', 'Editor' );
```

### `apSendNotificationToCurrentUser()`

Sends a registered notification to the signed-in user.

```php
apSendNotificationToCurrentUser( string $key, array $overrides = [] ): ?Notification
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$key` | `string` | Required | The notification key |
| `$overrides` | `array` | `[]` | Values that replace the registered ones for this notification |

**Returns:** The `Notification`, or `null` if it wasn't sent or nobody is signed in.

**Since:** 1.0.0

```php
apSendNotificationToCurrentUser( 'post.published' );
```

### `apGetNotifications()`

Gets a user's notifications.

```php
apGetNotifications( int $userId, int $limit = 10, bool $unreadOnly = false ): Collection
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$userId` | `int` | Required | The user ID |
| `$limit` | `int` | `10` | The most notifications to return |
| `$unreadOnly` | `bool` | `false` | Whether to leave out read notifications |

**Returns:** A collection of `Notification` models.

**Since:** 1.0.0

```php
$notifications = apGetNotifications( auth()->id(), 5, true );
```

### `apGetUnreadNotificationCount()`

Counts a user's unread notifications.

```php
apGetUnreadNotificationCount( int $userId ): int
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$userId` | `int` | Required | The user ID |

**Returns:** The number of unread notifications.

**Since:** 1.0.0

```php
$count = apGetUnreadNotificationCount( auth()->id() );
```

### `apMarkNotificationAsRead()`

Marks a notification as read for a user.

```php
apMarkNotificationAsRead( int $notificationId, int $userId ): bool
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$notificationId` | `int` | Required | The notification ID |
| `$userId` | `int` | Required | The user ID |

**Returns:** `true` if it was marked.

**Since:** 1.0.0

```php
apMarkNotificationAsRead( $notification->id, auth()->id() );
```

### `apMarkAllNotificationsAsRead()`

Marks all of a user's notifications as read.

```php
apMarkAllNotificationsAsRead( int $userId ): int
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$userId` | `int` | Required | The user ID |

**Returns:** The number that were marked.

**Since:** 1.0.0

```php
apMarkAllNotificationsAsRead( auth()->id() );
```

### `apDismissNotification()`

Dismisses a notification for a user.

```php
apDismissNotification( int $notificationId, int $userId ): bool
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$notificationId` | `int` | Required | The notification ID |
| `$userId` | `int` | Required | The user ID |

**Returns:** `true` if it was dismissed.

**Since:** 1.0.0

```php
apDismissNotification( $notification->id, auth()->id() );
```

### `apDismissAllNotifications()`

Dismisses all of a user's notifications.

```php
apDismissAllNotifications( int $userId ): int
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `$userId` | `int` | Required | The user ID |

**Returns:** The number that were dismissed.

**Since:** 1.0.0

```php
apDismissAllNotifications( auth()->id() );
```

### `apGetRegisteredNotifications()`

Gets every registered notification type.

```php
apGetRegisteredNotifications(): array
```

**Returns:** Notification definitions keyed by notification key.

**Since:** 1.0.0

```php
$types = apGetRegisteredNotifications();
```
