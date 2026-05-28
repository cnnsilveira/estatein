<?php
/**
 * Service Category taxonomy — non-hierarchical, 3 seed terms expected
 * (unlock-value, effortless-management, smart-investments). Drives the
 * three category grids on the Services page.
 *
 * @package    Estatein
 * @subpackage Taxonomies
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Taxonomies;

/**
 * Registers the `service_category` taxonomy, attached to the `service` CPT.
 *
 * Non-public (no frontend permalinks); admin-only grouping used by the
 * Services page templates to render three distinct category grids.
 *
 * @since 0.1.0
 */
final class ServiceCategory {

    /**
     * Taxonomy slug.
     *
     * @since 0.1.0
     * @var string
     */
    public const SLUG = 'service_category';

    /**
     * Registers the taxonomy with WordPress, attached to the `service` CPT.
     *
     * Runs from Theme::register_post_types_and_taxonomies on `init`,
     * AFTER the Service CPT is registered.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register(): void {
        register_taxonomy(
            self::SLUG,
            'service',
            [
                'labels'            => [
                    'name'          => __( 'Service Categories', 'estatein' ),
                    'singular_name' => __( 'Service Category', 'estatein' ),
                    'add_new_item'  => __( 'Add Service Category', 'estatein' ),
                    'edit_item'     => __( 'Edit Service Category', 'estatein' ),
                    'all_items'     => __( 'All Service Categories', 'estatein' ),
                    'menu_name'     => __( 'Categories', 'estatein' ),
                ],
                'public'            => false,
                'publicly_queryable' => false,
                'show_ui'           => true,
                'show_admin_column' => true,
                'show_in_rest'      => true,
                'hierarchical'      => false,
                'rewrite'           => false,
            ]
        );
    }
}
