---
title: Users
menu_order: 48
---

# Users

Welcome to the user documentation section. This section contains comprehensive guides and references for users of the CMS Framework.

## User Guides

- [User Management](users/user-management.md) - Complete guide to managing users in the system
- [User API Reference](users/user-api-reference.md) - Technical reference for user-related API endpoints
- [Roles and Permissions](users/roles-and-permissions.md) - Understanding the role-based access control system

## RBAC migration *(2.0.0)*

In 2.0.0, the Users module's bundled `Role`, `Permission`, `HasRolesAndPermissions` trait, and the three RBAC migrations have been removed in favor of the shared `artisanpack-ui/rbac` package. The class and trait names are preserved at the same paths — cms-framework's versions now subclass the rbac base — so existing imports keep working.

See [Upgrading](upgrading.md#from-1x-to-20) for the steps.

## Getting Started

If you're new to the system, we recommend starting with the [User Management](users/user-management.md) guide to understand the basics of user administration and then exploring the roles and permissions system.

For developers integrating with the user system, the [User API Reference](users/user-api-reference.md) provides detailed information about available endpoints and their usage.
