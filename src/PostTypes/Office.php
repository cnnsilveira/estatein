<?php
/**
 * Office post type — non-public. Used on Contact page.
 *
 * @package    Estatein
 * @subpackage PostTypes
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\PostTypes;

/**
 * Registers the `office` custom post type.
 *
 * Non-public; rendered as office cards (address, phone, hours, map link)
 * on the Contact page. All structured fields live on meta (Stage 6).
 *
 * @since 0.1.0
 */
final class Office {

    /**
     * Post type slug.
     *
     * @since 0.1.0
     * @var string
     */
    public const SLUG = 'office';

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
                    'name'          => __( 'Offices', 'estatein' ),
                    'singular_name' => __( 'Office', 'estatein' ),
                    'add_new_item'  => __( 'Add Office', 'estatein' ),
                    'edit_item'     => __( 'Edit Office', 'estatein' ),
                    'all_items'     => __( 'All Offices', 'estatein' ),
                    'menu_name'     => __( 'Offices', 'estatein' ),
                    'search_items'  => __( 'Search Offices', 'estatein' ),
                    'not_found'     => __( 'No offices found.', 'estatein' ),
                ],
                'public'              => false,
                'publicly_queryable'  => false,
                'show_ui'             => true,
                'show_in_menu'        => true,
                'show_in_rest'        => true,
                'menu_position'       => 9,
                'menu_icon'           => 'dashicons-location-alt',
                'supports'            => [ 'title' ],
                'has_archive'         => false,
                'rewrite'             => false,
                'exclude_from_search' => true,
            ]
        );
    }
}
