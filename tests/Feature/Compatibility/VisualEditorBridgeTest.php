<?php

declare( strict_types=1 );

use ArtisanPackUI\CMSFramework\CMSFrameworkServiceProvider;
use ArtisanPackUI\CMSFramework\Modules\Blog\Models\Post;
use ArtisanPackUI\CMSFramework\Modules\ContentTypes\Managers\ContentTypeManager;
use ArtisanPackUI\CMSFramework\Modules\ContentTypes\Models\Taxonomy;
use ArtisanPackUI\CMSFramework\Modules\Pages\Models\Page;
use ArtisanPackUI\CMSFramework\Modules\Users\Models\Permission;
use ArtisanPackUI\CMSFramework\Tests\Support\TestBlockContentTypeModel;
use ArtisanPackUI\CMSFramework\Tests\Support\TestPlainContentTypeModel;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// Standalone gate behavior — that registerVisualEditorBridge() does NOT
// add a callback when the VisualEditor class isn't loaded — is implicitly
// proven by the rest of the cms-framework test suite: visual-editor is not
// in this package's composer.json, the gate evaluates false at boot, and
// every other test passes with the bridge code in place. A dedicated
// standalone test here is redundant and depends on the stub class not
// being already loaded by a sibling test in the same process.

beforeEach( function (): void {
    // The G1c auto-registration test cases need the content_types table
    // to exist so ContentTypeManager::getRegisteredContentTypes() can read
    // it, and need a clean slate on both filters: once test #1 loads the
    // VisualEditor stub class via require_once, every subsequent
    // service-provider boot adds its own callbacks alongside the manual
    // (new SP)->registerVisualEditorBridge() call below, double-firing
    // the iteration.
    $this->artisan( 'migrate', ['--database' => 'testing'] );
    removeAllFilters( 'ap.visual-editor.resources' );
    removeAllFilters( 'ap.contentTypes.registeredContentTypes' );
} );

afterEach( function (): void {
    removeAllFilters( 'ap.visual-editor.resources' );
    removeAllFilters( 'ap.contentTypes.registeredContentTypes' );
} );

test( 'integrated install: registerVisualEditorBridge contributes posts + pages into the filter', function (): void {
    require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

    (new CMSFrameworkServiceProvider( app() ))->registerVisualEditorBridge();

    $resources = applyFilters( 'ap.visual-editor.resources', [] );

    expect( $resources )
        ->toHaveKey( 'posts', Post::class )
        ->toHaveKey( 'pages', Page::class );
} );

test( 'integrated install: existing entries win over the bridge defaults on key collision', function (): void {
    require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

    (new CMSFrameworkServiceProvider( app() ))->registerVisualEditorBridge();

    $resources = applyFilters( 'ap.visual-editor.resources', [
        'posts' => 'App\\Models\\CustomPost',
    ] );

    // The bridge merges defaults *first* so existing entries (whether from
    // host config or another filter contributor that ran earlier) survive
    // unchanged. The downstream visual-editor merge then layers static
    // config on top one more time — see plan 12 §4.1.
    expect( $resources )
        ->toHaveKey( 'posts', 'App\\Models\\CustomPost' )
        ->toHaveKey( 'pages', Page::class );
} );

test( 'auto-register: a custom content type whose model uses HasBlockContent is added to the resource map', function (): void {
    require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

    app( ContentTypeManager::class )->register( [
        'name'        => 'Widgets',
        'slug'        => 'widgets',
        'table_name'  => 'widgets',
        'model_class' => TestBlockContentTypeModel::class,
        'supports'    => ['title', 'editor'],
    ] );

    (new CMSFrameworkServiceProvider( app() ))->registerVisualEditorBridge();

    $resources = applyFilters( 'ap.visual-editor.resources', [] );

    expect( $resources )->toHaveKey( 'widgets', TestBlockContentTypeModel::class );
} );

test( 'auto-register: a content type without HasBlockContent is silently skipped', function (): void {
    require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

    Log::spy();

    app( ContentTypeManager::class )->register( [
        'name'        => 'Tags',
        'slug'        => 'tags',
        'table_name'  => 'tags',
        'model_class' => TestPlainContentTypeModel::class,
        'supports'    => ['title'], // no 'editor' — silent skip path
    ] );

    (new CMSFrameworkServiceProvider( app() ))->registerVisualEditorBridge();

    $resources = applyFilters( 'ap.visual-editor.resources', [] );

    expect( $resources )->not->toHaveKey( 'tags' );
    Log::shouldNotHaveReceived( 'warning' );
} );

test( 'permissions: registerVisualEditorBridge seeds the eight visual_editor.* permission slugs', function (): void {
    require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

    (new CMSFrameworkServiceProvider( app() ))->registerVisualEditorBridge();

    $expectedSlugs = [
        'visual_editor.access',
        'visual_editor.posts.edit',
        'visual_editor.pages.edit',
        'visual_editor.templates.edit',
        'visual_editor.template-parts.edit',
        'visual_editor.patterns.edit',
        'visual_editor.global-styles.edit',
        'visual_editor.navigation.edit',
    ];

    $registered = Permission::query()
        ->whereIn( 'slug', $expectedSlugs )
        ->pluck( 'slug' )
        ->all();

    expect( $registered )->toEqualCanonicalizing( $expectedSlugs );

    // Each row also has a human-readable name so admin UI doesn't
    // have to invent one — confirm a representative example.
    expect( Permission::where( 'slug', 'visual_editor.access' )->value( 'name' ) )
        ->toBe( 'Access Visual Editor' );
} );

test( 'permissions: rerunning the bridge does not double-insert', function (): void {
    require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

    $provider = new CMSFrameworkServiceProvider( app() );

    $provider->registerVisualEditorBridge();
    $firstCount = Permission::where( 'slug', 'like', 'visual_editor.%' )->count();

    $provider->registerVisualEditorBridge();
    $secondCount = Permission::where( 'slug', 'like', 'visual_editor.%' )->count();

    expect( $firstCount )->toBe( 8 );
    expect( $secondCount )->toBe( 8 );
} );

test( 'permissions: once seeded, later boots skip the permission queries', function (): void {
    require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

    Cache::flush();

    $provider = new CMSFrameworkServiceProvider( app() );
    $provider->registerVisualEditorBridge();

    DB::enableQueryLog();
    DB::flushQueryLog();

    $provider->registerVisualEditorBridge();

    $permissionQueries = collect( DB::getQueryLog() )
        ->filter( fn ( array $query ): bool => str_contains( $query['query'], 'permissions' ) );

    expect( $permissionQueries )->toBeEmpty();
} );

test( 'permissions: a stale flag after a migration run is cleared and the slugs re-seeded', function (): void {
    require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

    Cache::flush();

    $provider = new CMSFrameworkServiceProvider( app() );
    $provider->registerVisualEditorBridge();

    // Simulate `migrate:fresh` wiping the rows while the cache flag survives.
    Permission::where( 'slug', 'like', 'visual_editor.%' )->delete();

    $provider->registerVisualEditorBridge();
    expect( Permission::where( 'slug', 'like', 'visual_editor.%' )->count() )->toBe( 0 );

    event( new MigrationsEnded( 'up' ) );

    expect( Permission::where( 'slug', 'like', 'visual_editor.%' )->count() )->toBe( 8 );
} );

test( 'permissions: the flag is scoped to the database so a shared cache store does not skip the seed', function (): void {
    require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

    Cache::flush();

    $provider = new CMSFrameworkServiceProvider( app() );
    $provider->registerVisualEditorBridge();

    Permission::where( 'slug', 'like', 'visual_editor.%' )->delete();

    // Another site sharing this cache store, pointed at its own database.
    DB::connection()->setDatabaseName( 'other-site' );

    $provider->registerVisualEditorBridge();

    expect( Permission::where( 'slug', 'like', 'visual_editor.%' )->count() )->toBe( 8 );
} );

test( 'permissions: the seed still runs when the cache store is unavailable', function (): void {
    require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

    Cache::shouldReceive( 'has' )->andThrow( new RuntimeException( 'cache table missing' ) );
    Cache::shouldReceive( 'forever' )->andThrow( new RuntimeException( 'cache table missing' ) );

    (new CMSFrameworkServiceProvider( app() ))->registerVisualEditorBridge();

    expect( Permission::where( 'slug', 'like', 'visual_editor.%' )->count() )->toBe( 8 );
} );

test( 'auto-register: a content type that declares editor support but lacks the trait surfaces a warning', function (): void {
    require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

    Log::spy();

    app( ContentTypeManager::class )->register( [
        'name'        => 'Broken',
        'slug'        => 'broken',
        'table_name'  => 'broken',
        'model_class' => TestPlainContentTypeModel::class,
        'supports'    => ['editor'], // declared editor but trait missing
    ] );

    (new CMSFrameworkServiceProvider( app() ))->registerVisualEditorBridge();

    $resources = applyFilters( 'ap.visual-editor.resources', [] );

    expect( $resources )->not->toHaveKey( 'broken' );

    Log::shouldHaveReceived( 'warning' )
        ->withArgs( fn ( string $message ) => str_contains( $message, '[broken]' )
            && str_contains( $message, TestPlainContentTypeModel::class )
            && str_contains( $message, 'HasBlockContent' ),
        )
        ->once();
} );

describe( 'query post types and taxonomies (#483)', function (): void {
    beforeEach( function (): void {
        removeAllFilters( 'ap.visualEditor.query.postTypes' );
        removeAllFilters( 'ap.visualEditor.taxonomies' );
        removeAllFilters( 'ap.taxonomies.registeredTaxonomies' );

        require_once __DIR__ . '/../../Support/VisualEditorClassStub.php';

        $manager = app( ContentTypeManager::class );

        $manager->register( [
            'name'        => 'Videos',
            'slug'        => 'videos',
            'table_name'  => 'videos',
            'model_class' => TestBlockContentTypeModel::class,
            'supports'    => ['title', 'editor'],
        ] );

        $manager->register( [
            'name'        => 'Plain Things',
            'slug'        => 'plain',
            'table_name'  => 'plain',
            'model_class' => TestPlainContentTypeModel::class,
            'supports'    => ['title'],
        ] );

        Taxonomy::create( [
            'name'              => 'Video Topics',
            'slug'              => 'video-topic',
            'content_type_slug' => 'videos',
        ] );

        Taxonomy::create( [
            'name'              => 'Plain Tags',
            'slug'              => 'plain-tag',
            'content_type_slug' => 'plain',
        ] );

        Taxonomy::create( [
            'name'              => 'Hidden Topics',
            'slug'              => 'hidden-topic',
            'content_type_slug' => 'videos',
            'show_in_admin'     => false,
        ] );

        (new CMSFrameworkServiceProvider( app() ))->registerVisualEditorBridge();
    } );

    afterEach( function (): void {
        removeAllFilters( 'ap.visualEditor.query.postTypes' );
        removeAllFilters( 'ap.visualEditor.taxonomies' );
        removeAllFilters( 'ap.taxonomies.registeredTaxonomies' );
    } );

    test( 'offers each editable custom content type as a Query Loop post type', function (): void {
        $options = applyFilters( 'ap.visualEditor.query.postTypes', [
            ['value' => 'post', 'label' => 'Posts'],
            ['value' => 'page', 'label' => 'Pages'],
        ] );

        expect( $options )->toBe( [
            ['value' => 'post', 'label' => 'Posts'],
            ['value' => 'page', 'label' => 'Pages'],
            ['value' => 'videos', 'label' => 'Videos'],
        ] );
    } );

    test( 'keeps an option the host already lists', function (): void {
        $options = applyFilters( 'ap.visualEditor.query.postTypes', [
            ['value' => 'videos', 'label' => 'Clips'],
        ] );

        expect( $options )->toBe( [['value' => 'videos', 'label' => 'Clips']] );
    } );

    test( 'adds an editable content type\'s taxonomies, bound to that type', function (): void {
        $taxonomies = applyFilters( 'ap.visualEditor.taxonomies', [
            'category' => 'Category',
        ] );

        expect( $taxonomies )->toBe( [
            'category'    => 'Category',
            'video-topic' => [
                'label'     => 'Video Topic',
                'plural'    => 'Video Topics',
                'postTypes' => ['videos'],
            ],
        ] );
    } );

    test( 'leaves a taxonomy the host configured alone', function (): void {
        $taxonomies = applyFilters( 'ap.visualEditor.taxonomies', [
            'video-topic' => 'Topic',
        ] );

        expect( $taxonomies )->toBe( ['video-topic' => 'Topic'] );
    } );

    test( 'passes a non-array value through untouched', function (): void {
        expect( applyFilters( 'ap.visualEditor.taxonomies', 'nope' ) )->toBe( 'nope' )
            ->and( applyFilters( 'ap.visualEditor.query.postTypes', null ) )->toBeNull();
    } );
} );
