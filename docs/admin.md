---
title: Admin
menu_order: 52
---

# Admin

The Admin module provides infrastructure for building an authenticated admin area including menus, pages, widgets, and authorization.

## Admin Guides

- [Menu and Pages](admin/menu-and-pages.md) — Create sections, pages, and subpages, and understand how routes are registered
- [Widgets](admin/widgets.md) — Register and create admin dashboard widgets
- [Authorization](admin/authorization.md) — Gate capabilities and admin middleware

## Overview

The Admin module exposes simple helper functions to register menu sections and pages, while managers handle storage and routing behind the scenes:

- AdminMenuManager — Stores sections and items and builds a capability‑filtered menu structure
- AdminPageManager — Registers HTTP routes for admin pages and applies authorization middleware

See the guides above for usage and examples.
