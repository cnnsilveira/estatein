<?php
/**
 * Header — promo banner + navigation bar (logo, primary menu, Contact CTA, mobile toggle).
 *
 * Values are read from the Customizer mods registered in Stage 8
 * (`estatein_header_logo`, `estatein_header_cta_label`, `_url`). Defaults
 * fall back to sensible literals so a fresh install renders before any
 * Customizer customisation.
 *
 * The mobile toggle button + nav panel share the `aria-controls` / `id`
 * contract that `assets/js/modules/nav.js` (Task 11.7) targets.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

$logo_id = (int) estatein_mod( 'estatein_header_logo', 0 );
if ( ! $logo_id ) {
    // Fall back to the Site Identity > Logo so editors who configured
    // the core control still get a logo, rendered through the same
    // wrapper + class as the primary path (no nested <a>, CSS applies).
    $logo_id = (int) get_theme_mod( 'custom_logo', 0 );
}
$cta_label = (string) estatein_mod( 'estatein_header_cta_label', __( 'Contact Us', 'estatein' ) );
$cta_url   = (string) estatein_mod( 'estatein_header_cta_url', '/contact/' );

// Banner copy is Figma-canonical; expose via mods so it can be dismissed
// or edited without a code change later. Falls back to literal copy.
$banner_text  = (string) estatein_mod( 'estatein_header_banner_text', __( 'Discover Your Dream Property with Estatein', 'estatein' ) );
$banner_link  = (string) estatein_mod( 'estatein_header_banner_link_label', __( 'Learn More', 'estatein' ) );
$banner_url   = (string) estatein_mod( 'estatein_header_banner_link_url', '/properties/' );
$banner_bg    = get_stylesheet_directory_uri() . '/assets/img/header-banner-bg.svg';
?>
<header class="site-header" data-js-header>

    <?php if ( $banner_text !== '' ) : ?>
    <div class="site-header__banner" role="region" aria-label="<?php esc_attr_e( 'Promotional banner', 'estatein' ); ?>">
        <img class="site-header__banner-bg" src="<?php echo esc_url( $banner_bg ); ?>" alt="" aria-hidden="true">
        <p class="site-header__banner-text">
            <span class="site-header__banner-sparkle" aria-hidden="true">&#x2728;</span><?php echo esc_html( $banner_text ); ?>
        </p>
        <?php if ( $banner_link !== '' ) : ?>
            <a class="site-header__banner-link" href="<?php echo esc_url( $banner_url ); ?>">
                <?php echo esc_html( $banner_link ); ?>
            </a>
        <?php endif; ?>
        <button type="button" class="site-header__banner-close"
                aria-label="<?php esc_attr_e( 'Dismiss banner', 'estatein' ); ?>"
                data-js="banner-dismiss">
            <?php echo estatein_inline_svg( 'banner-close' ); ?>
        </button>
    </div>
    <?php endif; ?>

    <div class="site-header__bar">
        <div class="site-header__inner">

            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-header__logo" aria-label="<?php esc_attr_e( 'Estatein — home', 'estatein' ); ?>">
                <?php if ( $logo_id ) :
                    echo wp_get_attachment_image( $logo_id, 'full', false, [ 'alt' => get_bloginfo( 'name' ), 'class' => 'site-header__logo-img' ] );
                else : ?>
                    <span class="site-header__logo-text"><?php bloginfo( 'name' ); ?></span>
                <?php endif; ?>
            </a>

            <button type="button" class="site-header__mobile-toggle" data-js="nav-toggle"
                    aria-expanded="false" aria-controls="primary-menu"
                    aria-label="<?php esc_attr_e( 'Toggle menu', 'estatein' ); ?>">
                <?php echo estatein_inline_svg( 'hamburger-menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </button>

            <nav class="site-header__nav" id="primary-menu"
                 aria-label="<?php esc_attr_e( 'Primary', 'estatein' ); ?>" data-js="nav-panel">
                <?php
                if ( has_nav_menu( 'primary' ) ) {
                    $menu_args = [
                        'theme_location' => 'primary',
                        'container'      => false,
                        'menu_class'     => 'primary-menu',
                        'depth'          => 1,
                    ];
                    if ( class_exists( '\\Estatein\\Theme\\Nav\\WalkerPrimary' ) ) {
                        $menu_args['walker'] = new \Estatein\Theme\Nav\WalkerPrimary();
                    }
                    wp_nav_menu( $menu_args );
                } else {
                    ?>
                    <p class="primary-menu__placeholder">
                        <?php esc_html_e( 'Assign a menu to the "Primary Menu" location in Appearance → Menus.', 'estatein' ); ?>
                    </p>
                    <?php
                }
                ?>
            </nav>

            <?php if ( $cta_label !== '' ) : ?>
                <a href="<?php echo esc_url( $cta_url ); ?>" class="site-header__cta">
                    <?php echo esc_html( $cta_label ); ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
