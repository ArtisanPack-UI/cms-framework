---
title: Settings
menu_order: 60
---

# Settings

The Settings module provides a lightweight, application‑wide key–value store with:
- Declarative registration of settings (with defaults, types, and sanitization callbacks)
- Simple helpers to retrieve and update values
- Database persistence in a dedicated `settings` table
- A filter hook so packages and modules can register settings from anywhere

## Settings Guides

- [Getting Started](settings/getting-started.md) — Quick intro and first setting
- [Registering Settings](settings/registering-settings.md) — Define defaults, types, and sanitizers
- [Retrieving and Updating](settings/retrieving-and-updating.md) — Read and write values at runtime
- [Sanitization and Types](settings/sanitization-and-types.md) — Ensure clean, typed input
- [Hooks and Events](settings/hooks-and-events.md) — `ap.settings.registeredSettings` filter
- [Database and Migrations](settings/database-and-migrations.md) — Storage schema and considerations
- [Site Settings](settings/site-settings.md) — Built-in `site.*` settings and the WP-shape `/api/v1/settings/site` endpoint *(2.0.0)*

## Overview

Settings are discovered via a filter and stored in the database. You register settings during boot, then read and write them anywhere in your app.

### Quick Example

```php
use ArtisanPackUI\CMSFramework\Modules\Settings\Enums\SettingType;
use function apRegisterSetting;
use function apGetSetting;
use function apUpdateSetting;

// Register during boot (e.g., a service provider)
apRegisterSetting(
    key: 'site.title',
    defaultValue: 'My Site',
    callback: fn ($value) => trim((string) $value),
    type: SettingType::String
);

// Retrieve (uses stored value, registered default, or explicit fallback)
$title = apGetSetting('site.title', 'Fallback Title');

// Update (value will be sanitized using the registered callback)
apUpdateSetting('site.title', '  New Title  ');
```

See the guides above for more details and patterns.
