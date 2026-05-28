<?php
/**
 * FAQ post type — non-public. Used on Home + Property Detail FAQ accordions.
 *
 * Title = question. Editor (post_content) = answer.
 *
 * @package    Estatein
 * @subpackage PostTypes
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\PostTypes;

/**
 * Registers the `faq` custom post type.
 *
 * Non-public; powers the FAQ accordions on Home and Property Detail.
 * The post title is the question; the post content (editor) is the
 * answer. Optional grouping via the `faq_category` taxonomy.
 *
 * @since 0.1.0
 */
final class Faq {

    /**
     * Post type slug.
     *
     * @since 0.1.0
     * @var string
     */
    public const SLUG = 'faq';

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
                    'name'          => __( 'FAQs', 'estatein' ),
                    'singular_name' => __( 'FAQ', 'estatein' ),
                    'add_new_item'  => __( 'Add FAQ', 'estatein' ),
                    'edit_item'     => __( 'Edit FAQ', 'estatein' ),
                    'all_items'     => __( 'All FAQs', 'estatein' ),
                    'menu_name'     => __( 'FAQs', 'estatein' ),
                    'search_items'  => __( 'Search FAQs', 'estatein' ),
                    'not_found'     => __( 'No FAQs found.', 'estatein' ),
                ],
                'public'              => false,
                'publicly_queryable'  => false,
                'show_ui'             => true,
                'show_in_menu'        => true,
                'show_in_rest'        => true,
                'menu_position'       => 11,
                'menu_icon'           => 'dashicons-editor-help',
                'supports'            => [ 'title', 'editor' ], // Question + answer.
                'has_archive'         => false,
                'rewrite'             => false,
                'exclude_from_search' => true,
            ]
        );
    }
}
