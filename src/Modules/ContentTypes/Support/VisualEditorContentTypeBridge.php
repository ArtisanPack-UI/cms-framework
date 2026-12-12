<?php

declare( strict_types=1 );

/**
 * Visual-editor content-type bridge.
 *
 * Hands the visual editor the parts of cms-framework's content model its
 * blocks need beyond the resource map: each custom content type as a
 * Query Loop post type, and each content type's taxonomies for the
 * editor's taxonomy registry (#483). Without them a Query Loop couldn't
 * pick a custom content type, and its Filters panel listed no
 * taxonomies for one.
 *
 * Only content types the bridge also registers as visual-editor
 * resources — those whose model uses `HasBlockContent` — are offered,
 * so the editor never lists a type it can't query or edit.
 *
 * Term lists and term filtering stay with the host: cms-framework stores
 * taxonomies but not their terms, so the `ap.visualEditor.terms` and
 * `ap.cmsFramework.query.taxQuery` listeners belong to whatever owns the
 * term tables.
 *
 * @package    ArtisanPack_UI
 * @subpackage CMSFramework
 *
 * @since      2.19.1
 */

namespace ArtisanPackUI\CMSFramework\Modules\ContentTypes\Support;

use ArtisanPackUI\CMSFramework\Modules\ContentTypes\Managers\ContentTypeManager;
use ArtisanPackUI\CMSFramework\Modules\ContentTypes\Managers\TaxonomyManager;
use ArtisanPackUI\VisualEditor\Concerns\HasBlockContent;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Builds the visual-editor query post-type and taxonomy contributions.
 *
 * @since 2.19.1
 */
class VisualEditorContentTypeBridge
{
    /**
     * Slug character set the editor accepts for a post type or taxonomy.
     */
    protected const SAFE_SLUG_PATTERN = '/^[a-z0-9_-]{1,64}$/';

    /**
     * Built-in types the visual editor already lists.
     */
    protected const BUILT_IN_TYPES = ['post', 'posts', 'page', 'pages'];

    public function __construct(
        protected ContentTypeManager $contentTypes,
        protected TaxonomyManager $taxonomies,
    ) {
    }

    /**
     * Appends each editable custom content type to the Query Loop's
     * post-type options (`ap.visualEditor.query.postTypes`).
     *
     * The option value is the content type's own slug, the post type
     * cms-framework's query runtime looks up. Options already in the list
     * keep their place and label.
     *
     * @since 2.19.1
     *
     * @param  mixed  $options  `[ { value, label } ]` options so far.
     *
     * @return mixed The options with the content types appended.
     */
    public function queryPostTypes( mixed $options ): mixed
    {
        if ( ! is_array( $options ) ) {
            return $options;
        }

        $listed = [];

        foreach ( $options as $option ) {
            if ( is_array( $option ) && is_string( $option['value'] ?? null ) ) {
                $listed[ $option['value'] ] = true;
            }
        }

        foreach ( $this->editableContentTypes() as $slug => $type ) {
            if ( isset( $listed[ $slug ] ) ) {
                continue;
            }

            $options[] = [
                'value' => $slug,
                'label' => $this->contentTypeLabel( $slug, $type ),
            ];
        }

        return $options;
    }

    /**
     * Adds each editable content type's taxonomies to the visual editor's
     * taxonomy registry (`ap.visualEditor.taxonomies`).
     *
     * Each taxonomy is bound to its content type through `postTypes`, so
     * the Query Loop offers it for that type only. Entries already in the
     * map — the host's config — are left alone.
     *
     * @since 2.19.1
     *
     * @param  mixed  $taxonomies  `slug => definition` map so far.
     *
     * @return mixed The map with the content-type taxonomies added.
     */
    public function taxonomies( mixed $taxonomies ): mixed
    {
        if ( ! is_array( $taxonomies ) || ! Schema::hasTable( 'taxonomies' ) ) {
            return $taxonomies;
        }

        $contentTypes = $this->editableContentTypes();

        if ( [] === $contentTypes ) {
            return $taxonomies;
        }

        foreach ( $this->taxonomies->getRegisteredTaxonomies() as $key => $taxonomy ) {
            if ( ! is_array( $taxonomy ) ) {
                continue;
            }

            $slug        = $taxonomy['slug'] ?? $key;
            $contentType = $taxonomy['content_type_slug'] ?? null;

            if ( ! is_string( $slug ) || ! is_string( $contentType ) || ! isset( $contentTypes[ $contentType ] ) ) {
                continue;
            }

            if ( 1 !== preg_match( self::SAFE_SLUG_PATTERN, $slug ) || array_key_exists( $slug, $taxonomies ) ) {
                continue;
            }

            if ( false === ( $taxonomy['show_in_admin'] ?? true ) ) {
                continue;
            }

            $name = is_string( $taxonomy['name'] ?? null ) && '' !== trim( $taxonomy['name'] )
                ? trim( $taxonomy['name'] )
                : ucwords( str_replace( ['-', '_'], ' ', $slug ) );

            $taxonomies[ $slug ] = [
                'label'     => Str::singular( $name ),
                'plural'    => $name,
                'postTypes' => [$contentType],
            ];
        }

        return $taxonomies;
    }

    /**
     * The custom content types the visual editor can edit and query,
     * keyed by slug: those whose model uses `HasBlockContent`, the same
     * opt-in the resource-map bridge applies.
     *
     * @since 2.19.1
     *
     * @return array<string, array<string, mixed>>
     */
    protected function editableContentTypes(): array
    {
        if ( ! Schema::hasTable( 'content_types' ) ) {
            return [];
        }

        $types = [];

        foreach ( $this->contentTypes->getRegisteredContentTypes() as $key => $type ) {
            if ( ! is_array( $type ) ) {
                continue;
            }

            $slug       = $type['slug'] ?? $key;
            $modelClass = $type['model_class'] ?? null;

            if ( ! is_string( $slug ) || ! is_string( $modelClass ) || in_array( $slug, self::BUILT_IN_TYPES, true ) ) {
                continue;
            }

            if ( 1 !== preg_match( self::SAFE_SLUG_PATTERN, $slug ) ) {
                continue;
            }

            if ( ! class_exists( $modelClass ) || ! in_array( HasBlockContent::class, class_uses_recursive( $modelClass ), true ) ) {
                continue;
            }

            $types[ $slug ] = $type;
        }

        return $types;
    }

    /**
     * The picker label for a content type: its plural name, else its
     * name, else a title-cased slug.
     *
     * @since 2.19.1
     *
     * @param  array<string, mixed>  $type
     */
    protected function contentTypeLabel( string $slug, array $type ): string
    {
        foreach ( ['plural_name', 'name'] as $field ) {
            if ( is_string( $type[ $field ] ?? null ) && '' !== trim( $type[ $field ] ) ) {
                return trim( $type[ $field ] );
            }
        }

        return ucwords( str_replace( ['-', '_'], ' ', $slug ) );
    }
}
