<?php
/**
 * Property Type taxonomy — non-hierarchical. Powers the Properties archive
 * "Property Type" filter dropdown.
 *
 * @package    Estatein
 * @subpackage Taxonomies
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Taxonomies;

/**
 * Registers the `property_type` taxonomy, attached to the `property` CPT.
 *
 * Non-hierarchical, public; permalinks live at
 * /properties/type/<term>/.
 *
 * @since 0.1.0
 */
final class PropertyType {

    /**
     * Taxonomy slug.
     *
     * @since 0.1.0
     * @var string
     */
    public const SLUG = 'property_type';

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
                    'name'          => __( 'Types', 'estatein' ),
                    'singular_name' => __( 'Type', 'estatein' ),
                    'add_new_item'  => __( 'Add Type', 'estatein' ),
                    'edit_item'     => __( 'Edit Type', 'estatein' ),
                    'all_items'     => __( 'All Types', 'estatein' ),
                    'menu_name'     => __( 'Types', 'estatein' ),
                ],
                'public'            => true,
                'show_ui'           => true,
                'show_admin_column' => true,
                'show_in_rest'      => true,
                'hierarchical'      => false,
                'rewrite'           => [
                    'slug'         => 'properties/type',
                    'with_front'   => false,
                    'hierarchical' => false,
                ],
            ]
        );
    }
}
