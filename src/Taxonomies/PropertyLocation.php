<?php
/**
 * Property Location taxonomy — non-hierarchical. Powers the Properties archive
 * "Location" filter dropdown.
 *
 * @package    Estatein
 * @subpackage Taxonomies
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Taxonomies;

/**
 * Registers the `property_location` taxonomy, attached to the `property` CPT.
 *
 * Non-hierarchical (terms are tag-like, not parent/child). Public so the
 * archive can be filtered via /properties/location/<term>/ permalinks.
 *
 * @since 0.1.0
 */
final class PropertyLocation {

    /**
     * Taxonomy slug.
     *
     * @since 0.1.0
     * @var string
     */
    public const SLUG = 'property_location';

    /**
     * Registers the taxonomy with WordPress, attached to the `property` CPT.
     *
     * Runs from Theme::register_post_types_and_taxonomies on `init`,
     * AFTER the Property CPT is registered.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register(): void {
        register_taxonomy(
            self::SLUG,
            'property',
            [
                'labels'            => [
                    'name'          => __( 'Locations', 'estatein' ),
                    'singular_name' => __( 'Location', 'estatein' ),
                    'add_new_item'  => __( 'Add Location', 'estatein' ),
                    'edit_item'     => __( 'Edit Location', 'estatein' ),
                    'all_items'     => __( 'All Locations', 'estatein' ),
                    'menu_name'     => __( 'Locations', 'estatein' ),
                ],
                'public'            => true,
                'show_ui'           => true,
                'show_admin_column' => true,
                'show_in_rest'      => true,
                'hierarchical'      => false,
                'rewrite'           => [
                    'slug'         => 'properties/location',
                    'with_front'   => false,
                    'hierarchical' => false,
                ],
            ]
        );
    }
}
