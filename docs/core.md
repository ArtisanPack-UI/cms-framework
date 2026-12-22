---
title: Core
menu_order: 56
---

# Core

The Core module provides cross‑cutting services used throughout the CMS Framework. Currently, it includes a lightweight Asset Manager and helper functions for registering assets in different application contexts.

## Core Guides

- [Assets](core/assets.md) — Registering and retrieving admin, public, and authenticated assets

## Shared Traits (v1.1.0)

The Core module provides shared traits used across multiple modules:

- **[HasManifestParsing](reference/traits.md#hasmanifestparsing)** — Secure JSON manifest parsing, slug validation, and path traversal prevention. Used by PluginManager and ThemeManager.

## Enums (v1.1.0)

- **[UpdateType](reference/enums.md#updatetype)** — Categorizes update checks as `application`, `plugin`, or `theme`.

See the [Traits](reference/traits.md) and [Enums](reference/enums.md) pages for complete documentation.
