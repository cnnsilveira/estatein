<?php
/**
 * Testimonial post type — non-public. Used on Home page.
 *
 * @package    Estatein
 * @subpackage PostTypes
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\PostTypes;

/**
 * Registers the `testimonial` custom post type.
 *
 * Non-public: hidden from frontend routing and search, but visible in
 * wp-admin and exposed via REST. Author name + quote text live on meta
 * (Stage 6); only the title (used for an internal label) is on the post.
 *
 * @since 0.1.0
 */
final class Testimonial {

    /**
     * Post type slug.
     *
     * @since 0.1.0
     * @var string
     */
    public const SLUG = 'testimonial';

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
                    'name'          => __( 'Testimonials', 'estatein' ),
                    'singular_name' => __( 'Testimonial', 'estatein' ),
                    'add_new_item'  => __( 'Add New Testimonial', 'estatein' ),
                    'edit_item'     => __( 'Edit Testimonial', 'estatein' ),
                    'all_items'     => __( 'All Testimonials', 'estatein' ),
                    'menu_name'     => __( 'Testimonials', 'estatein' ),
                    'search_items'  => __( 'Search Testimonials', 'estatein' ),
                    'not_found'     => __( 'No testimonials found.', 'estatein' ),
                ],
                'public'              => false,
                'publicly_queryable'  => false,
                'show_ui'             => true,
                'show_in_menu'        => true,
                'show_in_rest'        => true,
                'menu_position'       => 6,
                'menu_icon'           => 'dashicons-format-quote',
                'supports'            => [ 'title' ], // Author name uses meta; quote uses meta.
                'has_archive'         => false,
                'rewrite'             => false,
                'exclude_from_search' => true,
            ]
        );
    }
}
