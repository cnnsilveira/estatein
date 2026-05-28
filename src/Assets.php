<?php
/**
 * Asset enqueueing — frontend bundle, admin bundle, font preload.
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme;

/**
 * Registers and dequeues theme CSS/JS for both the frontend and wp-admin.
 *
 * - Frontend: enqueues `assets/dist/main.css` + `main.js` with `filemtime()`
 *   cache busting; dequeues emoji + core block-library CSS that we don't render.
 * - Admin: loads `assets/dist/admin.css` + `admin.js` on the edit screens
 *   of every CPT that has a custom metabox (property + the 5 added in
 *   Stage 6), and pulls in `wp_enqueue_media()` for the gallery / image
 *   pickers (consumed in Stage 5 + Stage 6).
 *
 * Wired by Theme::init on `wp_enqueue_scripts` and `admin_enqueue_scripts`.
 *
 * @since 0.1.0
 */
final class Assets {

    /**
     * Handle for the frontend CSS + JS bundle.
     *
     * @since 0.1.0
     * @var string
     */
    private const HANDLE_FRONTEND = 'estatein-main';

    /**
     * Handle for the admin CSS + JS bundle.
     *
     * @since 0.1.0
     * @var string
     */
    private const HANDLE_ADMIN = 'estatein-admin';

    /**
     * Handle reserved for the standalone admin pricing bundle.
     *
     * @since 0.1.0
     * @var string
     */
    private const HANDLE_ADMIN_PRICING = 'estatein-admin-pricing';

    /**
     * Handle for the Customizer-preview JS bridge.
     *
     * @since 0.1.0
     * @var string
     */
    private const HANDLE_CUSTOMIZE_PREVIEW = 'estatein-customize-preview';

    /**
     * Enqueues the frontend CSS + JS bundle and dequeues unused core assets.
     *
     * Runs on `wp_enqueue_scripts` (priority 20 so the dequeues land
     * after core has registered the relevant handles at priority 10).
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function enqueue_frontend(): void {
        $theme_uri  = get_stylesheet_directory_uri();
        $theme_path = get_stylesheet_directory();

        // Main CSS.
        $css_path = $theme_path . '/assets/dist/main.css';
        wp_enqueue_style(
            self::HANDLE_FRONTEND,
            $theme_uri . '/assets/dist/main.css',
            [],
            file_exists( $css_path ) ? (string) filemtime( $css_path ) : '0'
        );

        // Main JS — deferred (WP 6.3+ strategy arg).
        $js_path = $theme_path . '/assets/dist/main.js';
        wp_enqueue_script(
            self::HANDLE_FRONTEND,
            $theme_uri . '/assets/dist/main.js',
            [],
            file_exists( $js_path ) ? (string) filemtime( $js_path ) : '0',
            [
                'in_footer' => true,
                'strategy'  => 'defer',
            ]
        );

        // Localized strings for JS-created elements (e.g. carousel dot
        // aria-labels). `%d` is replaced client-side via String.replace.
        wp_localize_script(
            self::HANDLE_FRONTEND,
            'EstateinL10n',
            [
                'goToItem' => __( 'Go to item %d', 'estatein' ),
            ]
        );

        self::dequeue_unused();
    }

    /**
     * Dequeues frontend bloat we don't need (emoji + core block CSS).
     *
     * @since 0.1.0
     *
     * @return void
     */
    private static function dequeue_unused(): void {
        // Emoji script (~14kb, unused by design).
        remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
        remove_action( 'wp_print_styles', 'print_emoji_styles' );

        // Core block library CSS on frontend (we don't render blocks in our templates).
        wp_dequeue_style( 'wp-block-library' );
        wp_dequeue_style( 'wp-block-library-theme' );
        wp_dequeue_style( 'global-styles' );
        wp_dequeue_style( 'classic-theme-styles' );
    }

    /**
     * Enqueues the admin CSS + JS bundle on every CPT edit screen that has a metabox.
     *
     * Covers Property + the 5 CPTs wired in Stage 6 (testimonial,
     * team_member, service, office, client). Also pulls in the WP media
     * frame (`wp_enqueue_media`) so the gallery + image pickers can open
     * the media library. Runs on `admin_enqueue_scripts`.
     *
     * @since 0.1.0
     *
     * @param string $hook Current admin page hook suffix (`post.php` or `post-new.php` when on a CPT edit screen).
     * @return void
     */
    public static function enqueue_admin( string $hook ): void {
        // Property edit screen detection.
        if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
            return;
        }

        $screen = get_current_screen();
        $admin_post_types = [ 'property', 'testimonial', 'team_member', 'service', 'office', 'client', 'page' ];
        if ( ! $screen || ! in_array( $screen->post_type, $admin_post_types, true ) ) {
            return;
        }

        $theme_uri  = get_stylesheet_directory_uri();
        $theme_path = get_stylesheet_directory();

        $css_path = $theme_path . '/assets/dist/admin.css';
        wp_enqueue_style(
            self::HANDLE_ADMIN,
            $theme_uri . '/assets/dist/admin.css',
            [],
            file_exists( $css_path ) ? (string) filemtime( $css_path ) : '0'
        );

        $js_path = $theme_path . '/assets/dist/admin.js';
        wp_enqueue_script(
            self::HANDLE_ADMIN,
            $theme_uri . '/assets/dist/admin.js',
            [ 'wp-media-utils' ],
            file_exists( $js_path ) ? (string) filemtime( $js_path ) : '0',
            [
                'in_footer' => true,
                'strategy'  => 'defer',
            ]
        );

        wp_enqueue_media();
    }

    /**
     * Enqueues the customize-preview JS bridge inside the preview iframe.
     *
     * Required for any Customizer setting whose transport is `postMessage`
     * to actually update the preview without a full reload. Subscribes to
     * `estatein_primary_color` and mirrors it onto the `--color-primary`
     * CSS variable. Runs on `customize_preview_init`.
     *
     * Loaded as-is from `assets/js/customize-preview.js` (NOT from
     * `assets/dist/`) because the bridge is a 20-line file with no imports
     * and the bundler would only add an IIFE wrapper. Depends on the
     * `customize-preview` core handle which exposes `wp.customize` and
     * fires the per-setting `bind` events.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function enqueue_customize_preview(): void {
        $theme_uri  = get_stylesheet_directory_uri();
        $theme_path = get_stylesheet_directory();
        $js_path    = $theme_path . '/assets/js/customize-preview.js';

        wp_enqueue_script(
            self::HANDLE_CUSTOMIZE_PREVIEW,
            $theme_uri . '/assets/js/customize-preview.js',
            [ 'customize-preview' ],
            file_exists( $js_path ) ? (string) filemtime( $js_path ) : '0',
            [
                'in_footer' => true,
                'strategy'  => 'defer',
            ]
        );
    }
}
