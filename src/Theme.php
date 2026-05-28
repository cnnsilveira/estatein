<?php
/**
 * Theme bootstrap.
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme;

use Estatein\Theme\PostTypes\Property;
use Estatein\Theme\PostTypes\Testimonial;
use Estatein\Theme\PostTypes\TeamMember;
use Estatein\Theme\PostTypes\Service;
use Estatein\Theme\PostTypes\Office;
use Estatein\Theme\PostTypes\Client;
use Estatein\Theme\PostTypes\Faq;
use Estatein\Theme\Taxonomies\PropertyLocation;
use Estatein\Theme\Taxonomies\PropertyType;
use Estatein\Theme\Taxonomies\ServiceCategory;
use Estatein\Theme\Taxonomies\FaqCategory;
use Estatein\Theme\Meta\PropertyMeta;
use Estatein\Theme\Meta\TestimonialMeta;
use Estatein\Theme\Meta\TeamMemberMeta;
use Estatein\Theme\Meta\ServiceMeta;
use Estatein\Theme\Meta\OfficeMeta;
use Estatein\Theme\Meta\ClientMeta;
use Estatein\Theme\Meta\PageMeta;
use Estatein\Theme\Customizer\Customizer;
use Estatein\Theme\Forms;
use Estatein\Theme\Plugins\SafeSvg;
use Estatein\Theme\Seo;

/**
 * Central wiring point for the theme. Called once from functions.php.
 *
 * Each ::init() method registers an action/filter; the actual work lives in
 * dedicated classes (Assets, Customizer, PostTypes\*, Meta\*, Forms, Seo).
 *
 * @since 0.1.0
 */
final class Theme {

    /**
     * Bootstraps all theme hooks. Called once from functions.php.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function init(): void {
        add_action( 'after_setup_theme',     [ self::class, 'setup' ] );
        add_action( 'init',                  [ self::class, 'register_post_types_and_taxonomies' ] );
        // Priority 20: core registers wp-block-library / global-styles on wp_enqueue_scripts at 10,
        // so the dequeues inside enqueue_frontend must run after that.
        add_action( 'wp_enqueue_scripts',    [ Assets::class, 'enqueue_frontend' ], 20 );
        add_action( 'admin_enqueue_scripts', [ Assets::class, 'enqueue_admin' ] );

        add_action( 'add_meta_boxes_property', [ PropertyMeta::class, 'register' ] );
        add_action( 'save_post_property',      [ PropertyMeta::class, 'save' ], 10, 2 );

        add_action( 'add_meta_boxes_testimonial', [ TestimonialMeta::class, 'register' ] );
        add_action( 'save_post_testimonial',      [ TestimonialMeta::class, 'save' ], 10, 2 );

        add_action( 'add_meta_boxes_team_member', [ TeamMemberMeta::class, 'register' ] );
        add_action( 'save_post_team_member',      [ TeamMemberMeta::class, 'save' ], 10, 2 );

        add_action( 'add_meta_boxes_service',     [ ServiceMeta::class, 'register' ] );
        add_action( 'save_post_service',          [ ServiceMeta::class, 'save' ], 10, 2 );

        add_action( 'add_meta_boxes_office',      [ OfficeMeta::class, 'register' ] );
        add_action( 'save_post_office',           [ OfficeMeta::class, 'save' ], 10, 2 );

        add_action( 'add_meta_boxes_client',      [ ClientMeta::class, 'register' ] );
        add_action( 'save_post_client',           [ ClientMeta::class, 'save' ], 10, 2 );

        // Page metabox is conditional — only renders when the page uses one of
        // the 4 locked templates (front-page / page-about / page-services / page-contact).
        add_action( 'add_meta_boxes_page',        [ PageMeta::class, 'register' ] );
        add_action( 'save_post_page',             [ PageMeta::class, 'save' ], 10, 2 );

        // Disable Gutenberg on theme-managed editing surfaces: all 7 CPTs +
        // the 4 locked-template pages. They use bespoke metaboxes; Gutenberg's
        // empty block-editor area above adds nothing. Scope details and the
        // CPT slug list live in PageMeta::maybe_disable_block_editor().
        add_filter( 'use_block_editor_for_post',  [ PageMeta::class, 'maybe_disable_block_editor' ], 10, 2 );

        // Customizer — single "Theme Settings" panel + inline CSS bridge for
        // settings exposed as CSS custom properties (e.g. --color-primary).
        // The customize_preview_init enqueue ships the JS bridge that makes
        // `postMessage` transport actually update the preview iframe live.
        add_action( 'customize_register',         [ Customizer::class, 'register' ] );
        add_action( 'wp_head',                    [ Customizer::class, 'output_inline_css' ], 11 );
        add_action( 'customize_preview_init',     [ Assets::class, 'enqueue_customize_preview' ] );

        // Forms — custom CF7 form-tags. Self-no-ops if CF7 isn't active.
        add_action( 'wpcf7_init',                 [ Forms::class, 'register_dynamic_tags' ] );

        // Properties archive — URL-driven filter bar maps `$_GET` params
        // onto the main query (search + 2 tax filters + 3 numeric range buckets).
        add_action( 'pre_get_posts',              [ self::class, 'maybe_apply_property_filters' ] );

        // Safe SVG — auto-activate the bundled plugin on theme switch +
        // admin notice when it's deactivated. SVG support is required by the
        // Service CPT icon picker and the PageMeta icon fields.
        SafeSvg::register();

        // SEO — meta description + OG + Twitter card + JSON-LD on wp_head,
        // sitemap filter on wp_sitemaps_post_types, and a `<title>` override
        // hook for the per-page `_estatein_seo_title` field. Priority 5 on
        // wp_head emits the SEO block BEFORE WP's own canonical/feed-links
        // output (priority 10) so the meta description sits high in `<head>`.
        add_action( 'wp_head',                    [ Seo::class, 'output' ], 5 );
        add_filter( 'wp_sitemaps_post_types',     [ Seo::class, 'filter_sitemap_post_types' ] );
        add_filter( 'document_title_parts',       [ Seo::class, 'filter_document_title_parts' ] );
    }

    /**
     * Declares theme supports, registers nav menu locations, and adds image sizes.
     *
     * Runs on `after_setup_theme`.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function setup(): void {
        // i18n.
        load_theme_textdomain( 'estatein', get_stylesheet_directory() . '/languages' );

        // Output <title> via wp_head.
        add_theme_support( 'title-tag' );

        // Featured images on all post types.
        add_theme_support( 'post-thumbnails' );

        // HTML5 markup for core elements.
        add_theme_support(
            'html5',
            [ 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ]
        );

        // Site logo (Customizer → Site Identity, also exposed via the_custom_logo()).
        add_theme_support(
            'custom-logo',
            [
                'height'      => 40,
                'width'       => 140,
                'flex-width'  => true,
                'flex-height' => true,
            ]
        );

        // Responsive embeds (oEmbeds shrink with their container).
        add_theme_support( 'responsive-embeds' );

        // Editor / front-end size parity.
        add_theme_support( 'align-wide' );

        // Nav menu locations — 1 primary + 5 footer columns.
        register_nav_menus(
            [
                'primary'       => __( 'Primary Menu', 'estatein' ),
                'footer_menu_1' => __( 'Footer Menu - 1', 'estatein' ),
                'footer_menu_2' => __( 'Footer Menu - 2', 'estatein' ),
                'footer_menu_3' => __( 'Footer Menu - 3', 'estatein' ),
                'footer_menu_4' => __( 'Footer Menu - 4', 'estatein' ),
                'footer_menu_5' => __( 'Footer Menu - 5', 'estatein' ),
            ]
        );

        // Image sizes — referenced from templates via the_post_thumbnail() / wp_get_attachment_image().
        add_image_size( 'estatein-card',          800, 600, true );  // Property + service cards.
        add_image_size( 'estatein-hero',         1920, 1080, true ); // Hero / main gallery image.
        add_image_size( 'estatein-gallery-thumb', 240, 180, true );  // Property gallery thumbs.
        add_image_size( 'estatein-avatar',        96,  96, true );   // Testimonial / team avatars.
    }

    /**
     * Registers all CPTs and taxonomies.
     *
     * Taxonomies must be registered after their associated post type
     * so the `register_taxonomy_for_object_type` link resolves correctly.
     * Runs on `init`.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register_post_types_and_taxonomies(): void {
        // CPTs.
        Property::register();
        Testimonial::register();
        TeamMember::register();
        Service::register();
        Office::register();
        Client::register();
        Faq::register();

        // Taxonomies (registered AFTER their post type).
        PropertyLocation::register();
        PropertyType::register();
        ServiceCategory::register();
        FaqCategory::register();
    }

    /**
     * Apply URL filter-bar params to the main /properties/ archive query.
     *
     * Bails early on:
     *   - admin queries
     *   - any non-main query (avoids breaking sidebar widgets, related-
     *     property loops, etc.)
     *   - taxonomy archives for property_location/property_type — WP
     *     already restricts those queries to the term natively; layering
     *     a `tax_query` from `$_GET['location']` on top would AND-narrow
     *     them in surprising ways.
     *
     * Range buckets ("min-max") and the search field are read straight
     * from `$_GET` because the filter form is `method="get"`; values are
     * sanitised inline at the read site so callers don't need to.
     *
     * @since 0.1.0
     *
     * @param \WP_Query $q The main query about to run.
     * @return void
     */
    public static function maybe_apply_property_filters( \WP_Query $q ): void {
        if ( is_admin() || ! $q->is_main_query() ) {
            return;
        }
        if ( ! $q->is_post_type_archive( 'property' ) ) {
            return;
        }
        // Skip feed requests — overriding posts_per_page on `/properties/feed/`
        // would silently shrink the RSS payload from the user's configured
        // `posts_per_rss` to 9.
        if ( $q->is_feed() ) {
            return;
        }

        // 9 per page (3×3 grid).
        $q->set( 'posts_per_page', 9 );

        // Free-text search box — feeds the main-query `s` param.
        $search = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
        if ( $search !== '' ) {
            $q->set( 's', $search );
        }

        // Taxonomy filters — slug match against property_location/property_type.
        $tax_query = [];
        $location  = isset( $_GET['location'] ) ? sanitize_title( wp_unslash( $_GET['location'] ) ) : '';
        if ( $location !== '' ) {
            $tax_query[] = [
                'taxonomy' => 'property_location',
                'field'    => 'slug',
                'terms'    => $location,
            ];
        }
        $type = isset( $_GET['type'] ) ? sanitize_title( wp_unslash( $_GET['type'] ) ) : '';
        if ( $type !== '' ) {
            $tax_query[] = [
                'taxonomy' => 'property_type',
                'field'    => 'slug',
                'terms'    => $type,
            ];
        }
        if ( ! empty( $tax_query ) ) {
            $q->set( 'tax_query', $tax_query );
        }

        // Range meta filters (price / size / year). Values arrive as
        // "min-max" buckets minted by estatein_pricing/size/year_filter_options().
        $meta_query = [];
        $bucket_map = [
            'price' => 'price',
            'size'  => 'area_sqft',
            'year'  => 'build_year',
        ];
        foreach ( $bucket_map as $param => $meta_key ) {
            $bucket = isset( $_GET[ $param ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param ] ) ) : '';
            if ( $bucket === '' || ! str_contains( $bucket, '-' ) ) {
                continue;
            }
            [ $min, $max ] = array_map( 'absint', explode( '-', $bucket, 2 ) );
            // Skip malformed buckets: "1000-" parses to [1000, 0] and would
            // otherwise generate `BETWEEN 1000 AND 0` (silently empty grid).
            // Also rejects URL-crafted nonsense like "a-b" (both 0) and
            // any case where the max is below the min.
            if ( $max < $min || ( $min === 0 && $max === 0 ) ) {
                continue;
            }
            $meta_query[] = [
                'key'     => $meta_key,
                'value'   => [ $min, $max ],
                'type'    => 'NUMERIC',
                'compare' => 'BETWEEN',
            ];
        }
        if ( ! empty( $meta_query ) ) {
            $q->set( 'meta_query', $meta_query );
        }
    }
}
