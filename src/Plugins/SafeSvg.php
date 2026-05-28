<?php
/**
 * Auto-activates the bundled Safe SVG plugin on theme switch and nags via an
 * admin notice if it gets deactivated. Background, design notes, and the
 * reason this integration lives in the theme instead of a companion plugin
 * live in `.docs/IMPLEMENTATION_STATUS.md` (Stage 20.5).
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Plugins;

/**
 * Auto-activates Safe SVG on theme switch + nags via an admin notice when it
 * is deactivated.
 *
 * @since 0.1.0
 */
final class SafeSvg {

    /**
     * Plugin file path relative to `wp-content/plugins/`, used by
     * `activate_plugin()` and `is_plugin_active()`.
     *
     * @since 0.1.0
     * @var string
     */
    private const PLUGIN_BASENAME = 'safe-svg/safe-svg.php';

    /**
     * Registers the activation + notice hooks. Called once from `Theme::init()`.
     *
     * The admin notice is registered only when (a) we're in an admin request
     * and (b) Safe SVG isn't loaded for this request — in the steady state
     * (plugin active), the hook is never even added, so admin pageloads pay
     * zero cost.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register(): void {
        add_action( 'after_switch_theme', [ self::class, 'maybe_activate' ] );

        if ( is_admin() && ! defined( 'SAFE_SVG_VERSION' ) ) {
            add_action( 'admin_notices', [ self::class, 'show_notice' ] );
        }
    }

    /**
     * Auto-activates Safe SVG when the theme is switched on.
     *
     * `after_switch_theme` runs on `init` priority 99 — meaning it fires on
     * the FIRST request after activation, regardless of whether that request
     * is admin or a public, logged-out front-end hit (see `check_theme_switched`
     * in `wp-includes/theme.php`). Without an absolute capability check a
     * public visitor could effectively activate the plugin as user 0, so we
     * require `activate_plugins` in every context except WP-CLI (where there
     * is no user identity to gate on).
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function maybe_activate(): void {
        $is_cli = defined( 'WP_CLI' ) && WP_CLI;
        if ( ! $is_cli && ! current_user_can( 'activate_plugins' ) ) {
            return;
        }
        if ( ! function_exists( 'is_plugin_active' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if ( is_plugin_active( self::PLUGIN_BASENAME ) ) {
            return;
        }
        // Return value (WP_Error or null) intentionally ignored — a failed
        // auto-activate surfaces to the admin via show_notice() on the next
        // admin pageload.
        activate_plugin( self::PLUGIN_BASENAME );
    }

    /**
     * Renders the deactivation warning notice. Only ever registered when the
     * plugin is not loaded for the current request (see `register()`), so we
     * don't re-check plugin state here — only the user's capability, to keep
     * editors/authors from seeing a notice they can't fix.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function show_notice(): void {
        if ( ! current_user_can( 'activate_plugins' ) ) {
            return;
        }
        printf(
            '<div class="notice notice-warning"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
            esc_html__( 'Estatein:', 'estatein' ),
            esc_html__( 'Safe SVG is deactivated, so SVG icon uploads in the Service and Page metaboxes will fail. Re-activate it to restore SVG support.', 'estatein' ),
            esc_url( self_admin_url( 'plugins.php' ) ),
            esc_html__( 'Go to Plugins', 'estatein' )
        );
    }
}
