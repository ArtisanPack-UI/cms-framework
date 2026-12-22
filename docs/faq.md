---
title: FAQ
menu_order: 95
---

# FAQ

## Does it come with an admin panel?

No. It has the parts to build one: admin routes, a menu, permissions, dashboard widgets and a plain layout. See [Admin](admin.md).

## Which front end can I use?

Any of them. The API works with React, Vue or anything else that can send requests, and Blade and Livewire apps can use the PHP classes and [functions](reference/functions.md) directly.

## Do I need the visual editor?

No. `artisanpack-ui/visual-editor` is optional. Without it, the site editor API still stores and returns templates, patterns, styles and menus.

## Can I use my own user model?

Yes. Set `user_model` in `config/artisanpack/cms-framework.php` and add the `HasRolesAndPermissions` trait. See [Installation](installation.md#set-the-user-model).

## Can I change the URLs of posts and pages?

Yes, with the `ap.cmsFramework.post.permalink` and `ap.cmsFramework.page.permalink` filters. See [Content permalinks](reference/hooks.md#content-permalinks).

## Can I change which permission an action needs?

Yes. Each policy check has a filter. See [Abilities](reference/hooks.md#abilities).

## Do the old hook names still work?

Yes. Names from before 2.5.0 still work, but they're deprecated and log a notice. See [Renamed hooks](reference/hooks.md#renamed-hooks).

## Do I have to use the self-updater?

No. You can update your app with Composer and your usual deployment. The self-updater is for apps that let an admin install updates.
