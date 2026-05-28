<?php
/**
 * Client post type — non-public. Used on About → Our Valued Clients section.
 *
 * @package    Estatein
 * @subpackage PostTypes
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\PostTypes;

/**
 * Registers the `client` custom post type.
 *
 * Non-public; rendered as a logo/name grid on About. Logo image lives
 * on meta (Stage 6), keeping the featured-image slot free for any future
 * portrait/case-study artwork.
 *
 * @since 0.1.0
 */
final class Client {

    /**
     * Post type slug.
     *
     * @since 0.1.0
     * @var string
     */
    public const SLUG = 'client';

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
                    'name'          => __( 'Clients', 'estatein' ),
                    'singular_name' => __( 'Client', 'estatein' ),
                    'add_new_item'  => __( 'Add Client', 'estatein' ),
                    'edit_item'     => __( 'Edit Client', 'estatein' ),
                    'all_items'     => __( 'All Clients', 'estatein' ),
                    'menu_name'     => __( 'Clients', 'estatein' ),
                    'search_items'  => __( 'Search Clients', 'estatein' ),
                    'not_found'     => __( 'No clients found.', 'estatein' ),
                ],
                'public'              => false,
                'publicly_queryable'  => false,
                'show_ui'             => true,
                'show_in_menu'        => true,
                'show_in_rest'        => true,
                'menu_position'       => 10,
                'menu_icon'           => 'dashicons-businessperson',
                'supports'            => [ 'title' ],
                'has_archive'         => false,
                'rewrite'             => false,
                'exclude_from_search' => true,
            ]
        );
    }
}
