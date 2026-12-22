---
title: REST API
menu_order: 40
redirect_from: api, api/readme
---

# REST API

The CMS Framework has a JSON API for content, users, settings, plugins, themes and the site editor. This page covers what the endpoints have in common. For the full list, see [Routes](routes.md).

## Base URL

The API lives under `/api/v1`:

```text
https://your-app.test/api/v1
```

The theme endpoints are the exception. They live under `/v1/themes`.

> **Note:** The post and page endpoints need the `artisanpack-ui/media-library` package. See [Optional packages](../installation.md#optional-packages).

## Authentication

Every endpoint needs a signed-in user, except listing, reading and posting comments. The guard depends on the module:

| Middleware | Modules |
|---|---|
| `auth:sanctum` | Notifications, themes, site editor and AI |
| `auth` | Everything else |

`auth:sanctum` accepts a Sanctum token or, for a first-party front end, the session. `auth` uses your app's default guard, from `auth.defaults.guard` in `config/auth.php`. Laravel's default is the `web` session guard.

> **Warning:** A Sanctum token doesn't work on the `auth` endpoints unless your default guard accepts it, as the `sanctum` guard does. Changing the default guard affects every `auth` check in your app.

To create a token, add Sanctum's `HasApiTokens` trait to your user model:

```php
$token = $user->createToken( 'my-app' )->plainTextToken;
```

Send it in the `Authorization` header:

```bash
curl https://your-app.test/api/v1/notifications \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

Always send `Accept: application/json`, so that errors come back as JSON.

## Authorization

A signed-in user also needs the right permission. Most endpoints check a policy, and each check has a [filter](hooks.md#abilities) that lets you require a different capability. The plugin, theme and AI endpoints check `manage-plugins`, `manage-themes` and `cms.ai.use`, which nobody has until you grant them.

## Responses

A single record comes back under `data`:

```json
{
  "data": {
    "id": 1,
    "title": "Hello world"
  }
}
```

### Pagination

Paginated lists return 15 records at a time. Use `page` to get more:

```http
GET /api/v1/posts?page=2
```

The response adds `links` and `meta`:

```json
{
  "data": [],
  "links": {
    "first": "https://your-app.test/api/v1/posts?page=1",
    "last": "https://your-app.test/api/v1/posts?page=3",
    "prev": "https://your-app.test/api/v1/posts?page=1",
    "next": "https://your-app.test/api/v1/posts?page=3"
  },
  "meta": {
    "current_page": 2,
    "last_page": 3,
    "per_page": 15,
    "total": 40
  }
}
```

The page size is fixed, with two exceptions:

- Comments take `per_page`, from 1 to 100.
- Notifications aren't paginated. They take `limit`, from 1 to 100, with a default of 10.

### Filtering

| Endpoint | Filters |
|---|---|
| `GET /api/v1/posts` | `status`, `category`, `tag`, `author`, `year`, `month`, `search` |
| `GET /api/v1/pages` | `status`, `author`, `template`, `search` |

```http
GET /api/v1/posts?status=published&category=news
```

### Related records

Use `include` to choose which related records to load:

```http
GET /api/v1/posts?include=author,categories
```

See [Includable Relationships](includable-relationships.md).

## Creating a post

`title`, `slug`, `author_id` and `status` are required:

```http
POST /api/v1/posts
Accept: application/json
Content-Type: application/json

{
  "title": "Hello world",
  "slug": "hello-world",
  "content": "My first post.",
  "author_id": 1,
  "status": "draft"
}
```

`status` is `draft`, `published`, `scheduled` or `private`.

## Errors

| Status | Meaning |
|---|---|
| `401` | Nobody is signed in |
| `403` | The user doesn't have permission |
| `404` | The record doesn't exist |
| `422` | The request isn't valid |
| `429` | Too many requests |
| `500` | Something went wrong on the server |

Validation errors use Laravel's format:

```json
{
  "message": "The title field is required.",
  "errors": {
    "title": ["The title field is required."]
  }
}
```

The framework's own exceptions use a different format, with an `error` object. See [Error Responses](error-responses.md).

## Rate limits

The framework limits only these endpoints:

| Endpoint | Limit |
|---|---|
| `POST /api/v1/comments` | 60 a minute for signed-in users, 10 a minute for guests |
| `POST /api/v1/dynamic-content/resolve` | 60 a minute |

Two [filters](hooks.md#comments) change the comment limits. To limit the rest of the API, add a throttle to your app's `api` middleware group. The plugin, theme and site editor routes aren't in that group.

## Related

- [Routes](routes.md)
- [Bulk Actions](bulk-actions.md)
- [OpenAPI Specification](openapi.md)
- [TypeScript Types](typescript-types.md)
