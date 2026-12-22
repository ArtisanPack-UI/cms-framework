---
title: Visual Editor Integration
menu_order: 60
---

# Visual Editor Integration

cms-framework's site-editor surface is consumed by the optional `artisanpack-ui/visual-editor` package, but is **not** dependent on it. visual-editor remains an opt-in integration rather than a hard composer requirement — apps that don't install it still get the REST endpoints and the resolvers, just without the editor UI on top.

> **Added in 2.0.0.**

## The compatibility shim

cms-framework's `Post` and `Page` models (and `BlockPattern`, `Template`, `TemplatePart`) `use ArtisanPackUI\VisualEditor\Concerns\HasBlockContent;`. When `artisanpack-ui/visual-editor` is installed, that trait is autoloaded from the visual-editor package and provides the full editor surface (search extractor, query scope, render pipeline, etc.).

When visual-editor is **not** installed, cms-framework's `src/Compatibility/visual-editor.php` stub registers a minimal version of the trait. The stub:

- Casts the `block_content` column to `array` so model round-trips work.
- Exposes `getBlockContentColumn()` for the default column name (`block_content`).

The stub is loaded via Composer's `autoload.files`. It checks `trait_exists(__NAMESPACE__.'\\HasBlockContent', true)` before declaring — when visual-editor is installed, the real trait is autoloaded via PSR-4 and the stub is skipped.

This means:

- Models that adopt `HasBlockContent` load cleanly with or without visual-editor.
- Apps that need the editor surface install `artisanpack-ui/visual-editor` and get the full trait.
- Apps that only need the REST API and resolvers don't need visual-editor at all.

## The `block_content` column

cms-framework's `2026_04_28_000001_add_block_content_to_posts_table.php` and `_to_pages_table.php` migrations add a JSON `block_content` column to `posts` and `pages`, alongside the existing `content` longText column. The two columns are independent:

- `content` carries the legacy HTML body (rendered output, sometimes hand-edited).
- `block_content` carries the parsed block tree (array of block descriptors) for visual-editor-authored content.

`block_content` is **not** in the `$fillable` array on `Post` or `Page` — block trees flow through the visual-editor pipeline, not mass assignment. Direct calls to `$post->block_content = [...]; $post->save();` still work.

## Rendered content and block bindings

`Post` and `Page` also use `HasRenderedBlockContent`, which adds a `rendered_content` accessor (and `renderContent()`) that renders the block tree through visual-editor's Blade `BlockRenderer`. visual-editor's `core/post-content` block reads it, so a template's post-content area shows the record's body.

Since 2.14.1 the render passes a visual-editor `BindingContext` for the model, so block bindings inside the body (`custom_field`, `post_core`, `relation`) resolve against the record that owns the content. Before 2.14.1 they always fell back to their static values when rendered through a template, because `rendered_content` is read before the template's own render sets a binding context. The binding sources' visibility rules still apply: `$hidden` columns, columns missing from a non-empty `$visible`, and untyped relation methods resolve to empty.

## Filter registration

When visual-editor is installed, `SiteEditorServiceProvider` registers cms-framework's resolvers against the `ap.visual-editor.*` filter family:

| Filter | What it provides |
|---|---|
| `ap.visual-editor.templates` | Map of resolved templates from `TemplateResolver` |
| `ap.visual-editor.template-parts` | Map of resolved template parts from `TemplatePartResolver` |
| `ap.visual-editor.patterns` | Map of resolved patterns (theme + user) from `PatternResolver` |
| `ap.visual-editor.global-styles` | Singleton resolved global styles from `GlobalStylesResolver` |
| `ap.visual-editor.navigation` | Map of resolved menus by location from `MenuResolver` |
| `ap.visual-editor.resources` | Auto-registers content types that adopt `HasBlockContent` |
| `ap.visualEditor.query.postTypes` | Offers those custom content types in the Query Loop's Post type picker (since 2.19.1) |
| `ap.visualEditor.taxonomies` | Adds those content types' taxonomies to the editor's taxonomy registry (since 2.19.1, visual-editor 1.22.1+) |

All registrations are gated behind `class_exists(VisualEditor::class)` so cms-framework boots cleanly when visual-editor isn't installed.

## Permissions

When visual-editor is installed, cms-framework seeds the following permission slugs via the parent `CMSFrameworkServiceProvider`:

- `visual_editor.access`
- `visual_editor.posts.edit`
- `visual_editor.pages.edit`
- `visual_editor.templates.edit`
- `visual_editor.template-parts.edit`
- `visual_editor.patterns.edit`
- `visual_editor.global-styles.edit`
- `visual_editor.navigation.edit`

Since 2.15.4 the slugs are seeded once rather than on every request. A cache flag records that the rows exist; it is keyed to the slug list and the default database, so a new slug in a later release is seeded automatically and sites sharing a cache store don't skip each other's seed. The flag is cleared and the slugs re-seeded after every migration run, so `migrate:fresh` can't leave it stale. Rows deleted by hand outside a migration come back after a cache clear or the next `migrate`. The DynamicContent module seeds its `manage_dynamic_content` capability the same way, through the shared `SeedsPermissionsOnce` trait.

cms-framework's Site Editor routes don't check these slugs. Since 2.15.0 they check the Site Editor abilities instead; see [Authorization](api-reference.md#authorization).

## Content type auto-registration

Any Eloquent model that adopts `HasBlockContent` is automatically registered into the `ap.visual-editor.resources` filter via cms-framework's bridge code. `Post` and `Page` are registered explicitly; custom content types that adopt the trait are picked up at boot.

Since 2.19.1 the same custom content types are also offered to the Query Loop and Single Content blocks:

- Each one is added to the Query Loop's **Post type** picker under its own slug, labelled with its plural name. That slug is the post type `QueryRuntime` looks up, and visual-editor 1.22.1+ uses it for the Single Content variation too.
- Each of their taxonomies (rows in `taxonomies`, plus any registered through `ap.taxonomies.registeredTaxonomies`) is added to the editor's taxonomy registry, bound to its content type through `postTypes`, so the Query Loop's Filters panel lists it for that type only. Taxonomies with `show_in_admin` off are left out, and a slug the host lists in `artisanpack.visual-editor.taxonomies` keeps the host's entry.

cms-framework stores taxonomies but not their terms, so term lists and term filtering stay with whatever owns the term tables. It answers the `ap.visualEditor.terms` filter for the term list and `ap.cmsFramework.query.taxQuery` for the filtering.

## Schema guards

All `ap.visual-editor.*` filter callbacks are schema-guarded — they skip resolution and return the existing filter value early when the underlying tables are missing. This lets the package boot cleanly in environments where the migrations haven't run yet (CI bootstraps, fresh installs).
