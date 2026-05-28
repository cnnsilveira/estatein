<?php
/**
 * FAQ Category taxonomy — non-hierarchical. Optional grouping for the FAQ
 * accordions on Home + Property Detail.
 *
 * @package    Estatein
 * @subpackage Taxonomies
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Taxonomies;

/**
 * Registers the `faq_category` taxonomy, attached to the `faq` CPT.
 *
 * Non-public; admin-only grouping. Templates may filter the FAQ accordion
 * to a specific category (e.g. property-detail FAQs vs site-wide FAQs).
 *
 * @since 0.1.0
 */
final class FaqCategory {

    /**
     * Taxonomy slug.
     *
     * @since 0.1.0
     * @var string
     */
    public const SLUG = 'faq_category';

    /**
     * Registers the taxonomy with WordPress, attached to the `faq` CPT.
     *
     * Runs from Theme::register_post_types_and_taxonomies on `init`,
     * AFTER the FAQ CPT is registered.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register(): void {
        register_taxonomy(
            self::SLUG,
            'faq',
            [
                'labels'            => [
                    'name'          => __( 'FAQ Categories', 'estatein' ),
                    'singular_name' => __( 'FAQ Category', 'estatein' ),
                    'add_new_item'  => __( 'Add FAQ Category', 'estatein' ),
                    'edit_item'     => __( 'Edit FAQ Category', 'estatein' ),
                    'all_items'     => __( 'All FAQ Categories', 'estatein' ),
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
