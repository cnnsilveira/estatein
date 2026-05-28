<?php
/**
 * Service post type — non-public. Used on Services page grids.
 *
 * @package    Estatein
 * @subpackage PostTypes
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\PostTypes;

/**
 * Registers the `service` custom post type.
 *
 * Non-public; grouped on the Services page via the `service_category`
 * taxonomy. Short description, icon, and CTA link live on meta (Stage 6).
 *
 * @since 0.1.0
 */
final class Service {

    /**
     * Post type slug.
     *
     * @since 0.1.0
     * @var string
     */
    public const SLUG = 'service';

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
        register_post_type(
            self::SLUG,
            [
                'labels'              => [
                    'name'          => __( 'Services', 'estatein' ),
                    'singular_name' => __( 'Service', 'estatein' ),
                    'add_new_item'  => __( 'Add Service', 'estatein' ),
                    'edit_item'     => __( 'Edit Service', 'estatein' ),
                    'all_items'     => __( 'All Services', 'estatein' ),
                    'menu_name'     => __( 'Services', 'estatein' ),
                    'search_items'  => __( 'Search Services', 'estatein' ),
                    'not_found'     => __( 'No services found.', 'estatein' ),
                ],
                'public'              => false,
                'publicly_queryable'  => false,
                'show_ui'             => true,
                'show_in_menu'        => true,
                'show_in_rest'        => true,
                'menu_position'       => 8,
                'menu_icon'           => 'dashicons-portfolio',
                'supports'            => [ 'title' ], // Short description + icon via meta.
                'has_archive'         => false,
                'rewrite'             => false,
                'exclude_from_search' => true,
            ]
        );
    }
}
