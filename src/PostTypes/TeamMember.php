<?php
/**
 * Team Member post type — non-public. Used on About page.
 *
 * @package    Estatein
 * @subpackage PostTypes
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\PostTypes;

/**
 * Registers the `team_member` custom post type.
 *
 * Non-public; rendered as cards on the About page Team grid. Photo
 * uses the featured image; role / social links live on meta (Stage 6).
 *
 * @since 0.1.0
 */
final class TeamMember {

    /**
     * Post type slug.
     *
     * @since 0.1.0
     * @var string
     */
    public const SLUG = 'team_member';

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
                    'name'          => __( 'Team', 'estatein' ),
                    'singular_name' => __( 'Team Member', 'estatein' ),
                    'add_new_item'  => __( 'Add Team Member', 'estatein' ),
                    'edit_item'     => __( 'Edit Team Member', 'estatein' ),
                    'all_items'     => __( 'All Team Members', 'estatein' ),
                    'menu_name'     => __( 'Team', 'estatein' ),
                    'search_items'  => __( 'Search Team', 'estatein' ),
                    'not_found'     => __( 'No team members found.', 'estatein' ),
                ],
                'public'              => false,
                'publicly_queryable'  => false,
                'show_ui'             => true,
                'show_in_menu'        => true,
                'show_in_rest'        => true,
                'menu_position'       => 7,
                'menu_icon'           => 'dashicons-groups',
                'supports'            => [ 'title', 'thumbnail' ], // Photo via featured image.
                'has_archive'         => false,
                'rewrite'             => false,
                'exclude_from_search' => true,
            ]
        );
    }
}
