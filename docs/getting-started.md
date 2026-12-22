---
title: Getting Started
menu_order: 10
redirect_from: quick-start
---

# Getting Started

This guide creates an editor role, gives it to a user and publishes a first post. You need to [install the framework](installation.md) first.

## 1. Create a role

Register a role and the permissions it needs. A seeder is a good place for this. Save it as `database/seeders/EditorRoleSeeder.php`:

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class EditorRoleSeeder extends Seeder
{
    public function run(): void
    {
        ap_register_role( 'editor', 'Editor' );

        $permissions = [
            'posts.view'    => 'View posts',
            'posts.create'  => 'Create posts',
            'posts.edit'    => 'Edit posts',
            'posts.publish' => 'Publish posts',
        ];

        foreach ( $permissions as $slug => $name ) {
            ap_register_permission( $slug, $name );
            ap_add_permission_to_role( 'editor', $slug );
        }
    }
}
```

```bash
php artisan db:seed --class=EditorRoleSeeder
```

You can run it again safely. Existing roles and permissions are kept.

## 2. Give a user the role

```php
$user = User::query()->where( 'email', 'editor@example.com' )->firstOrFail();

$user->assignRole( 'editor' );
```

Permissions work with Laravel's own authorization, so you can use `can()`, `@can` and the `can:` middleware:

```php
$user->hasRole( 'editor' );   // true
$user->can( 'posts.create' ); // true
```

## 3. Publish a post

```php
use ArtisanPackUI\CMSFramework\Modules\Blog\Models\Post;

$post = Post::create( [
    'title'        => 'Hello world',
    'slug'         => 'hello-world',
    'content'      => 'My first post.',
    'author_id'    => $user->id,
    'status'       => 'published',
    'published_at' => now(),
] );
```

## 4. Show it

The framework doesn't add public pages, so add a route for the post:

```php
Route::get( '/blog/{slug}', function ( string $slug ) {
    $post = Post::query()->published()->where( 'slug', $slug )->firstOrFail();

    return view( 'blog.show', [ 'post' => $post ] );
} );
```

Then create the view, `resources/views/blog/show.blade.php`:

```blade
<h1>{{ $post->title }}</h1>

<p>{{ $post->content }}</p>
```

`$post->permalink` returns `/blog/{slug}` by default. To use other URLs, see [Content permalinks](reference/hooks.md#content-permalinks).

## 5. Use the API

The same post is in the REST API. The post endpoints need the `artisanpack-ui/media-library` package:

```bash
composer require artisanpack-ui/media-library
php artisan migrate
```

While signed in to the app as the editor, open this address, with the post's ID (`$post->id`) in place of `{id}`:

```text
https://your-app.test/api/v1/posts/{id}
```

> **Note:** Whether a session or a token works depends on your app's setup. See [Authentication](reference/rest-api.md#authentication).

## Next steps

- [Usage](usage.md): find the guide for what you want to do.
- [Roles and Permissions](users/roles-and-permissions.md): more on roles.
- [Content Types](content-types.md): add your own kinds of content.
