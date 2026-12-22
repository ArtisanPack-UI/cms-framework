# ArtisanPack UI CMS Framework

[![Latest Version on Packagist](https://img.shields.io/packagist/v/artisanpack-ui/cms-framework.svg?style=flat-square)](https://packagist.org/packages/artisanpack-ui/cms-framework)
[![GitHub Tests Action Status](https://img.shields.io/github/workflow/status/artisanpack-ui/cms-framework/run-tests?label=tests)](https://github.com/artisanpack-ui/cms-framework/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/workflow/status/artisanpack-ui/cms-framework/Check%20&%20fix%20styling?label=code%20style)](https://github.com/artisanpack-ui/cms-framework/actions?query=workflow%3A"Check+%26+fix+styling"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/artisanpack-ui/cms-framework.svg?style=flat-square)](https://packagist.org/packages/artisanpack-ui/cms-framework)

A comprehensive Laravel package that provides back-end support for building a CMS with any front-end framework. This package offers a complete set of features for content management, user management, authentication, and more.

## Features

- **Content Management**: Content types, taxonomies, and media management
- **Admin Interface**: Admin pages, dashboard widgets, and settings management
- **User Management**: User roles, permissions, and profiles (powered by `artisanpack-ui/rbac` in 2.0.0)
- **Authentication**: Two-factor authentication with Laravel Sanctum integration
- **Notifications**: Comprehensive notification system
- **Site Editor** *(new in 2.0.0)*: WordPress-style templates, template parts, patterns, global styles, and menus
- **Visual Editor Integration** *(new in 2.0.0)*: Opt-in bridge to the optional `artisanpack-ui/visual-editor` package
- **Blog Comments** *(new in 2.1.0)*: Threaded post comments with public read / guest submit, rate-limited public submission, and auth-gated moderation
- **Themes**: Discovery, activation, ZIP upload, and lifecycle hooks
- **Plugins**: Plugin system with lifecycle management, hooks, custom field types, admin pages, and Module Federation support — see the [Plugin Author Guide](./docs/plugin-authoring.md)
- **Core Updates**: Automatic update checking and management with rollback support
- **PWA Support**: Progressive Web App features
- **Audit Logging**: Track changes and user actions

## Requirements

- PHP 8.3 or higher
- Laravel 12.0 or 13.0
- Laravel Sanctum 4.1 or higher

## Quick Installation

You can install the CMS Framework package by running the following composer command:

```bash
composer require artisanpack-ui/cms-framework
```

After installation, publish the configuration files:

```bash
php artisan vendor:publish --tag=cms-framework-config
```

This umbrella tag publishes every one of the framework's config files in one
command:

| File | Config key | Also published by |
|---|---|---|
| `config/artisanpack/cms-framework.php` | `artisanpack.cms-framework` | `artisanpack-package-config` |
| `config/cms/admin.php` | `cms.admin` | `cms-admin-config` |
| `config/cms/themes.php` | `cms.themes` | `cms-themes-config` |
| `config/cms/plugins.php` | `cms.plugins` | `cms-plugins-config` |
| `config/cms/updates.php` | `cms.updates` | `cms-updates-config` |

The four `cms-*-config` tags each publish exactly the one file beside them, so
you can take a single module's config in isolation. `artisanpack-package-config`
is shared across the whole ArtisanPack UI ecosystem — it publishes this
framework's config *and* the config of every other installed ArtisanPack UI
package, so reach for `cms-framework-config` when you want this package alone.

Run the migrations to set up the database tables:

```bash
php artisan migrate
```

## Documentation

📚 **[Complete Documentation](docs/)**

- **[Installation](docs/installation.md)** - Install and set up the framework
- **[Getting Started](docs/getting-started.md)** - Create a role, an editor and a first post
- **[Usage](docs/usage.md)** - Find the guide for what you want to do
- **[Reference](docs/reference.md)** - Configuration, hooks, functions, commands and the REST API
- **[Upgrading](docs/upgrading.md)** - Move to a newer version
- **[Troubleshooting](docs/troubleshooting.md)** - Common problems and fixes
- **[Contributing](CONTRIBUTING.md)** - Development and contribution guidelines

## Quick Start

### Content Types

Register a custom content type:

```php
use ArtisanPackUI\CMSFramework\Modules\ContentTypes\Managers\ContentTypeManager;

app( ContentTypeManager::class )->register( [
    'name'        => 'Products',
    'slug'        => 'products',
    'table_name'  => 'products',
    'model_class' => \App\Models\Product::class,
    'description' => 'Products for the store',
    'supports'    => [ 'title', 'editor', 'featured_image' ],
] );
```

### Admin Pages

Register a custom admin page:

```php
apAddAdminPage(
    title: 'Custom Settings',
    slug: 'custom-settings',
    sectionSlug: null,
    options: [
        'action'     => [ \App\Http\Controllers\Admin\CustomSettingsController::class, 'index' ],
        'capability' => 'access_admin_dashboard',
    ],
);
```

### Settings

Register and retrieve settings:

```php
use ArtisanPackUI\CMSFramework\Modules\Settings\Enums\SettingType;

// Register a setting with its default and sanitizer
apRegisterSetting( 'shop.name', 'My Awesome Shop', fn ( $value ) => trim( (string) $value ), SettingType::String );

// Get a setting
$shopName = apGetSetting( 'shop.name' );
```

### Customization with Hooks

The CMS Framework uses hooks and filters for extensive customization. See the [hooks reference](docs/reference/hooks.md) for the full list:

```php
// addFilter and addAction are global helper functions from artisanpack-ui/hooks

// Change the URL of every post
addFilter( 'ap.cmsFramework.post.permalink', function ( string $url, $post ): string {
    return url( '/news/' . $post->slug );
} );

// Run code after a post is published
addAction( 'ap.cmsFramework.post.published', function ( $post ): void {
    // Do something with the post
} );
```

#### Content-type lifecycle hooks *(new in 2.5.0)*

Every `Post` and `Page` save, publish, soft delete, and restore emits a namespaced action so host apps and plugins can react without observing Eloquent events directly.

| Hook | Fires | Payload |
|------|-------|---------|
| `ap.cmsFramework.post.saving` | Before a `Post` is written (any create or update). | `(Post $post)` |
| `ap.cmsFramework.post.saved` | After a `Post` is written. | `(Post $post)` |
| `ap.cmsFramework.post.published` | After a save that transitions `status` to `ContentStatus::Published` from a non-published value (first-save-as-published, draft→published, scheduled→published all count). Does **not** fire on subsequent saves of an already-published post. | `(Post $post)` |
| `ap.cmsFramework.post.trashed` | After a soft delete. Skipped on `forceDelete()`. | `(Post $post)` |
| `ap.cmsFramework.post.restored` | After a soft-deleted `Post` is restored. | `(Post $post)` |
| `ap.cmsFramework.page.saving` / `.saved` / `.published` / `.trashed` / `.restored` | Same fire semantics as their post-side counterparts, applied to `Page`. | `(Page $page)` |

```php
addAction('ap.cmsFramework.post.published', function ($post): void {
    // Warm caches, send a broadcast, publish to a search index, etc.
});
```

Adopting models pull the fire sites in through the `FiresLifecycleHooks` concern under `ArtisanPackUI\CMSFramework\Modules\ContentTypes\Models\Concerns\FiresLifecycleHooks`; declaring `public static function lifecycleHookPrefix(): string` on any custom content-type model wires the same five actions under whatever dotted namespace you return.

#### Dashboard, plugin, and search hooks *(new in 2.5.0)*

| Hook | Type | Fires | Payload |
|------|------|-------|---------|
| `ap.cmsFramework.admin.dashboardWidgets` | filter | `AdminWidgetManager::getAvailableWidgetsForUser()` — after capability filtering, before the widget array is returned. | `(array $widgets, ?User $user)` |
| `ap.cmsFramework.plugin.hookRegistered` | action | Immediately after a plugin's service provider registers during `PluginManager::activate()`. The `$hooks` argument is the plugin's optional `hooks` field from `plugin.json` (empty array when absent). | `(string $pluginSlug, array $hooks)` |
| `ap.cmsFramework.search.query` | filter | `HasContentFilters::applySearchFilter()` — used by `BlogManager::getArchiveQuery()` and `PageManager::getPageQuery()` after the default title/content/excerpt LIKE clauses attach. Subscribers can narrow the query, add joined-column matches, or short-circuit to an external search backend. | `(Builder $q, string $term, array $context)` where `$context = ['manager' => ..., 'model' => ..., 'filters' => ...]` |

```php
addFilter('ap.cmsFramework.admin.dashboardWidgets', function (array $widgets, ?User $user): array {
    if ($user?->hasRole('editor')) {
        $widgets['content-queue'] = ['title' => 'Content queue'];
    }
    return $widgets;
});

addFilter('ap.cmsFramework.search.query', function ($query, string $term, array $context) {
    if (Post::class === $context['model']) {
        $query->orWhereHas('tags', fn ($q) => $q->where('name', 'like', "%{$term}%"));
    }
    return $query;
});
```

## Using with the visual editor

cms-framework is fully usable standalone, but pairs with [`artisanpack-ui/visual-editor`](https://github.com/ArtisanPack-UI/visual-editor) to expose its `Post` and `Page` content to a Gutenberg-style block editor, back `core/site-*` blocks with real site settings, and seed `visual_editor.*` permissions into the RBAC tables. The full integration contract lives in visual-editor's [`docs/plans/12-cms-framework-integration.md`](https://github.com/ArtisanPack-UI/visual-editor/blob/release/1.0/docs/plans/12-cms-framework-integration.md); the reciprocal narrative is visual-editor's [Using with cms-framework](https://github.com/ArtisanPack-UI/visual-editor/blob/release/1.0/README.md#using-with-cms-framework) section.

### Install both packages

```bash
composer require artisanpack-ui/cms-framework artisanpack-ui/visual-editor
```

Both packages are loosely coupled — every cms-framework hook into the editor is guarded by `class_exists(\ArtisanPackUI\VisualEditor\VisualEditor::class)`, so cms-framework continues to work standalone if visual-editor is not installed.

### Run migrations

```bash
php artisan migrate
```

The cms-framework migration set adds a `block_content json nullable` column to the `posts` and `pages` tables (alongside the preserved legacy `content` longText column, which keeps powering search / excerpt / backwards-compatibility). Editing a legacy post in the visual editor populates `block_content` on first save; the legacy column is left untouched. See plan 12 [§4.2 Block content storage](https://github.com/ArtisanPack-UI/visual-editor/blob/release/1.0/docs/plans/12-cms-framework-integration.md#42-block-content-storage) for the dual-state guidance.

### Resource map (`ap.visual-editor.resources`)

When visual-editor is detected, cms-framework's service provider auto-registers `Post` and `Page` into the editor's `ap.visual-editor.resources` filter:

```php
// CMSFrameworkServiceProvider::boot()
if ( class_exists( \ArtisanPackUI\VisualEditor\VisualEditor::class ) ) {
    addFilter( 'ap.visual-editor.resources', function ( array $resources ): array {
        return array_merge( [
            'posts' => \ArtisanPackUI\CMSFramework\Modules\Blog\Models\Post::class,
            'pages' => \ArtisanPackUI\CMSFramework\Modules\Pages\Models\Page::class,
        ], $resources );
    } );
}
```

Host-app overrides in `config/artisanpack/visual-editor.php` always win on key collision, so swapping `posts` to a custom `App\Models\Post` is just a config edit. Full filter contract (input/output shape, collision behavior, validation guarantees, contributor timing): plan 12 [§4.1 Resource filter contract](https://github.com/ArtisanPack-UI/visual-editor/blob/release/1.0/docs/plans/12-cms-framework-integration.md#41-resource-filter-contract).

### PostResolver accessors

`Post` and `Page` expose a handful of accessors that visual-editor's `PostResolver` reads to stamp `_resolved*` attributes on `core/post-*` and `core/navigation` blocks:

| Accessor | Type | Source | Used by |
|---|---|---|---|
| `rendered_content` | `string` | `HasRenderedBlockContent` concern — renders `block_content` through the visual editor's server-side renderer, falling back to the legacy `content` column when `block_content` is null | `_resolvedContent` on `core/post-content` |
| `previous_post` | `?Post` | adjacent post ordered by `published_at` (ties broken by `id`) | `_resolvedPreviousPost` on `core/post-navigation-link` |
| `next_post` | `?Post` | adjacent post ordered by `published_at` (ties broken by `id`) | `_resolvedNextPost` on `core/post-navigation-link` |
| `comments_count` | `int` | approved comments only | `_resolvedCommentsCount` on `core/post-comments-count` |
| `comments_url` | `string` | canonical `#comments` anchor on the post URL | `_resolvedCommentsUrl` on `core/post-comments-link` |

All accessors are eager-load friendly and safe to call on detached models — the adjacency lookup short-circuits to `null` for unsaved or unpublished posts.

### Site-meta bridge

cms-framework registers the `site.*` setting family via `SettingsManager` and exposes a WordPress-shape envelope at `GET /api/v1/settings/site` that the editor's `core/site-*` blocks consume:

```php
$settings->registerSetting( 'site.title',    config( 'app.name', '' ),  'sanitizeText',  SettingType::String );
$settings->registerSetting( 'site.tagline',  '',                         'sanitizeText',  SettingType::String );
$settings->registerSetting( 'site.url',      config( 'app.url', '' ),    'sanitizeUrl',   SettingType::String );
$settings->registerSetting( 'site.logo_id',  null,                       'sanitizeInt',   SettingType::Integer );
$settings->registerSetting( 'site.icon_id',  null,                       'sanitizeInt',   SettingType::Integer );
```

```json
GET /api/v1/settings/site
{
    "title": "ArtisanPack UI Demo",
    "description": "A Laravel CMS",
    "url": "https://example.test",
    "site_logo": 42,
    "site_icon": 17
}
```

Mutating endpoints (`PUT /api/v1/settings/site`) update the matching `Setting` rows through `SettingsManager`. See plan 12 [§4.3 Site-meta REST shape](https://github.com/ArtisanPack-UI/visual-editor/blob/release/1.0/docs/plans/12-cms-framework-integration.md#43-site-meta-rest-shape).

### Permissions seed (`visual_editor.*`)

When visual-editor is detected, cms-framework seeds the editor's permission family into its RBAC tables so host apps can grant them on roles immediately:

```text
visual_editor.access
visual_editor.posts.edit
visual_editor.pages.edit
visual_editor.templates.edit
visual_editor.template-parts.edit
visual_editor.patterns.edit
visual_editor.global-styles.edit
visual_editor.navigation.edit
```

Permissions are registered but not yet enforced by visual-editor's policies — that flips in a future release behind `artisanpack.visual-editor.authorization.delegate_to_cms_framework`. See plan 12 [§4.6 Permissions seed (G5)](https://github.com/ArtisanPack-UI/visual-editor/blob/release/1.0/docs/plans/12-cms-framework-integration.md#46-permissions-seed-g5).

### Version pairing

cms-framework and visual-editor ship as a version pair — the supported combinations are tracked in visual-editor's [Version compatibility](https://github.com/ArtisanPack-UI/visual-editor/blob/release/1.0/README.md#version-compatibility) matrix. Bumping the major on either package without bumping the partner is unsupported.

## AI features

The framework ships five AI-powered content-authoring agents (added in 2.3.0). Each maps to a feature key in the `artisanpack-ui/ai` foundation and is registered automatically via the service provider's `aiFeatures()` hook — no wiring required in host apps.

| Feature key            | Agent                          | What it does                                                            |
|------------------------|--------------------------------|-------------------------------------------------------------------------|
| `cms.post_title`       | `PostTitleSuggestionAgent`     | Generate 3–5 title variants from a draft body.                          |
| `cms.excerpt`          | `ExcerptGenerationAgent`       | Generate a natural excerpt (default ≤200 chars) from full content.      |
| `cms.suggest_tags`     | `TagSuggestionAgent`           | Select tags from an existing taxonomy (optionally propose new ones).    |
| `cms.suggest_category` | `CategorySuggestionAgent`      | Pick a single category (as a slash-delimited path) from a tree.         |
| `cms.suggest_slug`     | `SlugSuggestionAgent`          | Produce an SEO-friendly slug (short, keyword-forward, no stop words).   |

Every agent honors the feature toggle configured in `artisanpack.ai.features.<key>.enabled` — when the toggle is off, the agent throws `FeatureDisabledException` and no model call is made.

### Trigger surfaces

The same five agents are exposed to every front-end framework:

- **Livewire**: dispatch `ap-cms-ai:{action}` browser events at the `ap-cms-ai-tools` component (`ArtisanPackUI\CMSFramework\Livewire\Ai\AiTools`). Results come back on `ap-cms-ai:{featureKey}:{success|invalid-input|disabled|missing-credentials|error}`.
- **React / Vue / anything else**: `POST` to the REST endpoints mounted under `/api/v1/cms/ai` (`AiController`). This keeps `@artisanpack-ui/react` and `@artisanpack-ui/vue` framework-agnostic — those packages do NOT need to know anything about CMS AI features.

Available endpoints (all `auth` middleware, JSON body):

| Method | Path                                | Body                                                   |
|--------|-------------------------------------|--------------------------------------------------------|
| GET    | `/api/v1/cms/ai/features`           | —                                                      |
| POST   | `/api/v1/cms/ai/post-title`         | `{ content, tone?, count? }`                           |
| POST   | `/api/v1/cms/ai/excerpt`            | `{ content, max_chars? }`                              |
| POST   | `/api/v1/cms/ai/suggest-tags`       | `{ content, available_tags, allow_new?, max_selected? }` |
| POST   | `/api/v1/cms/ai/suggest-category`   | `{ content, category_tree }`                           |
| POST   | `/api/v1/cms/ai/suggest-slug`       | `{ title, excerpt?, max_chars? }`                      |

Error responses use consistent status codes: `403 feature_disabled`, `422 invalid_input`, `503 missing_credentials`, `500 internal_error`.

### Requirements

The AI features require `artisanpack-ui/ai ^1.2`. It's declared as a `suggest` in `composer.json` — install it explicitly to opt in:

```bash
composer require artisanpack-ui/ai:^1.2
```

Without it, the agents, the Livewire component, and the REST endpoints stay unregistered — the framework boots normally.

## Plugin System

Plugins extend the framework with new admin pages, nav entries, hook
subscriptions, custom field types, edit-screen panels, and — in hosts that
ship a Module Federation runtime — React admin components.

- Start with the [Plugin Author Guide](./docs/plugin-authoring.md).
- Copy the [`examples/hello-world-plugin/`](./examples/hello-world-plugin/) skeleton for a working reference.

A plugin can declare a minimum version for both things it runs inside. `min_framework_version` is the minimum **cms-framework** version, and `min_app_version` is the minimum **host application** version, compared against the host's `cms.plugins.appVersion` config. `min_host_version` is a deprecated alias of `min_framework_version`: despite its name, it never checked the host application's version. See [Versioning & host compatibility](./docs/plugin-authoring.md#versioning--host-compatibility).

## Experimental Features

The following features are **experimental** and should be used with caution in
production environments:

### Theme System

The theme system allows customization of the CMS appearance.

**What Works:**
- Theme manager with theme discovery
- Theme activation mechanism
- JSON manifest validation
- Basic theme structure
- Lifecycle hooks for install/activate (see below)

**Known Limitations:**
- Asset compilation not implemented
- No child theme support
- Limited theme customization API
- No theme preview functionality

**Default Theme**

`cms.themes.default` names the theme to fall back to before any theme has been activated. It defaults to `null`, because the framework ships no themes of its own and so has no slug that would be correct for every consumer. Left unset, an install with no activated theme resolves to "no active theme": `ThemeManager::getActiveTheme()` returns `null`, no theme view path is prepended, and every discovered theme is listed as inactive.

Name one with the env var:

```dotenv
CMS_DEFAULT_THEME=my-theme
```

See [docs/themes.md](docs/themes.md#the-default-theme-cms_default_theme) for the full behavior.

**Theme Lifecycle Hooks**

The Themes module fires `doAction()` callbacks around `installFromZip()` and `activateTheme()` so host applications can subscribe listeners (seed content, register theme-supplied service providers, etc.) without forking the framework.

| Hook | Fires | Payload | Throwing semantics |
|------|-------|---------|--------------------|
| `ap.cmsFramework.theme.installing` | After the ZIP is extracted and the manifest is validated, before the install is finalized. | `string $slug, array $manifest` | Throwing aborts the install; the extracted directory is rolled back. |
| `ap.cmsFramework.theme.installed` | After the install completes and the discovery cache is cleared. | `string $slug, array $manifest` | Throwing propagates to the caller (install is already complete). |
| `ap.cmsFramework.theme.activating` | After the target theme is resolved, before `themes.activeTheme` is updated. | `string $slug, array $manifest` | Throwing aborts activation; the active theme setting is not changed. |
| `ap.cmsFramework.theme.activated` | After `themes.activeTheme` is updated and cache invalidation is attempted (including `view:clear`, which is logged-and-continued on failure). | `string $slug, array $manifest` | Throwing propagates to the caller (activation is already complete). |

```php
addAction('ap.cmsFramework.theme.activated', function (string $slug, array $manifest): void {
    // Seed pages, register navigation entries, etc.
});
```

**Recommendation:** Use for testing and development. Full theme support including asset compilation and child themes will be added in a future release.

### Reporting Issues

If you encounter issues with experimental features, please report them on our [issue tracker](https://github.com/ArtisanPack-UI/cms-framework/issues) with the `experimental` label.

## Contributing

We welcome contributions! Please see **[Contributing Guide](CONTRIBUTING.md)** for details on:

- Development setup
- Code style guidelines
- Testing requirements
- Submission process

## Security

If you discover a security vulnerability, please send an email to security@artisanpack.com. All security vulnerabilities will be promptly addressed.

## Credits

- [Jacob Martella](https://github.com/jacobmartella)
- [All Contributors](https://github.com/ArtisanPack-UI/cms-framework/graphs/contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.

## Changelog

Please see **[CHANGELOG.md](CHANGELOG.md)** for more information on what has changed recently.
