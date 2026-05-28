<?php
/**
 * Property post type — the only public CPT (has archive + single).
 *
 * @package    Estatein
 * @subpackage PostTypes
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\PostTypes;

/**
 * Registers the `property` custom post type.
 *
 * Public on the frontend: archive lives at /properties/, single posts at
 * /properties/<slug>/. Featured image is relabelled "Hero / Cover Image"
 * in the admin UI. Wired by Theme::register_post_types_and_taxonomies.
 *
 * @since 0.1.0
 */
final class Property {

    /**
     * Post type slug.
     *
     * @since 0.1.0
     * @var string
     */
    public const SLUG = 'property';

    /**
     * Registers the post type with WordPress.
     *
     * Runs from Theme::register_post_types_and_taxonomies on `init`.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register(): void {
        $labels = [
            'name'                  => __( 'Properties', 'estatein' ),
            'singular_name'         => __( 'Property', 'estatein' ),
            'add_new'               => __( 'Add Property', 'estatein' ),
            'add_new_item'          => __( 'Add New Property', 'estatein' ),
            'edit_item'             => __( 'Edit Property', 'estatein' ),
            'new_item'              => __( 'New Property', 'estatein' ),
            'view_item'             => __( 'View Property', 'estatein' ),
            'view_items'            => __( 'View Properties', 'estatein' ),
            'search_items'          => __( 'Search Properties', 'estatein' ),
            'not_found'             => __( 'No properties found.', 'estatein' ),
            'not_found_in_trash'    => __( 'No properties found in Trash.', 'estatein' ),
            'all_items'             => __( 'All Properties', 'estatein' ),
            'archives'              => __( 'Property Archives', 'estatein' ),
            'attributes'            => __( 'Property Attributes', 'estatein' ),
            'insert_into_item'      => __( 'Insert into property', 'estatein' ),
            'uploaded_to_this_item' => __( 'Uploaded to this property', 'estatein' ),
            'featured_image'        => __( 'Hero / Cover Image', 'estatein' ),
            'set_featured_image'    => __( 'Set hero image', 'estatein' ),
            'remove_featured_image' => __( 'Remove hero image', 'estatein' ),
            'use_featured_image'    => __( 'Use as hero image', 'estatein' ),
            'menu_name'             => __( 'Properties', 'estatein' ),
        ];

        register_post_type(
            self::SLUG,
            [
                'labels'             => $labels,
                'public'             => true,
                'publicly_queryable' => true,
                'show_ui'            => true,
                'show_in_menu'       => true,
                'show_in_admin_bar'  => true,
                'show_in_nav_menus'  => true,
                'show_in_rest'       => true,
                'menu_position'      => 5,
                'menu_icon'          => 'dashicons-admin-home',
                'capability_type'    => 'post',
                'hierarchical'       => false,
                'supports'           => [ 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ],
                'has_archive'        => 'properties',
                'rewrite'            => [
                    'slug'       => 'properties',
                    'with_front' => false,
                ],
                'query_var'          => true,
                'can_export'         => true,
                'delete_with_user'   => false,
            ]
        );
    }
}
