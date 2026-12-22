---
title: Commands
menu_order: 110
---

# Commands

The Artisan commands that the CMS Framework adds.

## Application updates

See [Self-Updater](../self-updater.md) for the full guide.

### `update:check`

Checks for a new version of the application.

| Option | Description |
|---|---|
| `--clear-cache` | Clears the cached result before checking |

### `update:check-scheduled`

Checks for a new version. Made for the scheduler.

```php
Schedule::command( 'update:check-scheduled' )->daily();
```

### `update:perform`

Updates the application.

| Option | Description |
|---|---|
| `--target-version=` | The version to install. The default is the latest |
| `--allow-downgrade` | Allows a version that isn't newer than the installed one |
| `--queue` | Runs the update on a queue worker |
| `--force` | Skips the confirmation prompt |

```bash
php artisan update:perform --target-version=1.4.0
```

### `update:rollback`

Restores the application from a backup.

| Argument or option | Description |
|---|---|
| `backup` | The path to a backup file. Optional |
| `--force` | Skips the confirmation prompt |
| `--allow-external` | Allows a backup outside the configured backup directory |

### `update:status`

Shows the state of the latest update.

| Option | Description |
|---|---|
| `--json` | Prints the saved state as JSON |
| `--clear` | Clears the saved state after showing it |

## Plugins and themes

### `cms:plugins:sync`

Adds plugins found on disk to the database so they can be activated. Plugins that are already registered stay active or inactive.

### `cms:plugins:check-updates`

Checks every plugin for an update and caches the results. You can schedule it.

### `cms:themes:check-updates`

Checks every theme for an update and caches the results. You can schedule it.

```php
Schedule::command( 'cms:plugins:check-updates' )->twiceDaily();
Schedule::command( 'cms:themes:check-updates' )->twiceDaily();
```

## API

### `cms:openapi:export`

Exports the [OpenAPI specification](openapi.md) to a JSON file.

| Argument or option | Description |
|---|---|
| `path` | The file to write. The default is `cms-openapi.json` in the project root |
| `--pretty` | Formats the JSON to be readable |

```bash
php artisan cms:openapi:export public/openapi.json --pretty
```
