---
title: CMS Framework
menu_order: 0
---

# CMS Framework

The CMS Framework adds the back end of a content management system to a Laravel app. It covers content, users, settings, themes and plugins, with a REST API for all of it, and leaves the front end to you.

## Features

- **Content:** [posts](blog.md), pages, [custom content types](content-types.md), taxonomies, custom fields and [comments](blog/comments.md).
- **Users:** [user management](users.md) with roles and permissions.
- **Admin:** [menus, pages and dashboard widgets](admin.md) for your own admin area.
- **Site editor:** [templates, patterns, global styles and menus](site-editor.md), with optional support for `artisanpack-ui/visual-editor`.
- **Themes and plugins:** [themes](themes.md) and [plugins](plugin-authoring.md) that can be installed from a ZIP file and updated in place.
- **Settings and notifications:** typed [settings](settings.md), and [notifications](notifications.md) in the app or by email.
- **Updates:** a [self-updater](self-updater.md) with backups and rollback.
- **AI:** optional [writing suggestions](ai-features.md), with `artisanpack-ui/ai`.
- **API:** a [REST API](reference/rest-api.md) with an OpenAPI specification and TypeScript types.

## Requirements

- PHP 8.3 or higher
- Laravel 12 or 13

## Quick install

```bash
composer require artisanpack-ui/cms-framework
php artisan vendor:publish --tag=cms-framework-config
php artisan migrate
```

You also need to set up your user model. See [Installation](installation.md).

## Next steps

- [Getting Started](getting-started.md): create a role, an editor and a first post.
- [Usage](usage.md): find the guide for what you want to do.
- [Reference](reference.md): look up a hook, function, route or option.
- [Upgrading](upgrading.md): move to a newer version.
