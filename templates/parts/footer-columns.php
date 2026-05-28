<?php
/**
 * Footer columns — logo + email capture + 5 menu columns + bottom strip
 * (copyright/sub-links + socials).
 *
 * Each menu column heading reads from the assigned menu's display name
 * (`wp_get_nav_menu_object( $location )->name`) so editors control it
 * from Appearance → Menus without extra Customizer fields. Columns whose
 * theme_location has no menu assigned are skipped silently — a half-set
 * footer renders cleanly, the rest fill in as menus are assigned.
 *
 * Social icons resolve via `estatein_inline_svg( 'social-<network>' )`.
 * Missing icons return '' (silently — `estatein_inline_svg` handles that),
 * so the link falls back to SR-only label text.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

$logo_id = (int) estatein_mod( 'estatein_footer_logo', 0 );
if ( ! $logo_id ) {
    // Fall back to the Site Identity > Logo so editors who configured
    // the core control still get a footer logo, rendered with the
    // theme's footer class so the existing CSS sizes it correctly.
    $logo_id = (int) get_theme_mod( 'custom_logo', 0 );
}
$tagline           = (string) estatein_mod( 'estatein_footer_tagline', '' );
$email_placeholder = (string) estatein_mod( 'estatein_footer_email_capture_label', __( 'Enter Your Email', 'estatein' ) );
$copyright         = (string) estatein_mod( 'estatein_footer_copyright', __( '@2026 Estatein. All Rights Reserved.', 'estatein' ) );
$terms_label       = (string) estatein_mod( 'estatein_footer_terms_label', __( 'Terms & Conditions', 'estatein' ) );
$terms_url         = (string) estatein_mod( 'estatein_footer_terms_url', '/terms/' );

// Placeholder '#' fallbacks for the 4 networks in the Figma footer so the
// icon row renders on a fresh install. Editors override per-network in
// the Customizer. Instagram is opt-in (no Figma slot, default empty).
$socials = [
    'facebook'  => estatein_mod( 'estatein_social_facebook', '#' ),
    'linkedin'  => estatein_mod( 'estatein_social_linkedin', '#' ),
    'twitter'   => estatein_mod( 'estatein_social_twitter', '#' ),
    'youtube'   => estatein_mod( 'estatein_social_youtube', '#' ),
    'instagram' => estatein_mod( 'estatein_social_instagram', '' ),
];

// Mirror Stage 8's literal-label map so a11y labels keep their proper
// brand capitalization (LinkedIn, YouTube — not ucfirst()'s Linkedin/Youtube).
$social_labels = [
    'facebook'  => __( 'Facebook', 'estatein' ),
    'linkedin'  => __( 'LinkedIn', 'estatein' ),
    'twitter'   => __( 'Twitter', 'estatein' ),
    'youtube'   => __( 'YouTube', 'estatein' ),
    'instagram' => __( 'Instagram', 'estatein' ),
];

$menu_locations  = [ 'footer_menu_1', 'footer_menu_2', 'footer_menu_3', 'footer_menu_4', 'footer_menu_5' ];
$location_to_menu = get_nav_menu_locations();
?>
<footer class="site-footer">

    <div class="site-footer__container">

        <div class="site-footer__brand">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-footer__logo" aria-label="<?php esc_attr_e( 'Estatein — home', 'estatein' ); ?>">
                <?php if ( $logo_id ) :
                    echo wp_get_attachment_image( $logo_id, 'full', false, [ 'alt' => get_bloginfo( 'name' ), 'class' => 'site-footer__logo-img' ] );
                else : ?>
                    <span class="site-footer__logo-text"><?php bloginfo( 'name' ); ?></span>
                <?php endif; ?>
            </a>

            <?php if ( $tagline !== '' ) : ?>
                <p class="site-footer__tagline"><?php echo esc_html( $tagline ); ?></p>
            <?php endif; ?>

            <?php
            // Suppress the entire `.site-footer__email` block when the CF7
            // form isn't seeded yet — see estatein_render_cf7_form() for
            // why a bare shortcode embed would leak an error paragraph.
            $footer_form = estatein_render_cf7_form( 'footer-email', __( 'Footer Email Capture', 'estatein' ) );
            if ( $footer_form !== '' ) :
                ?>
                <div class="site-footer__email">
                    <span class="site-footer__email-icon" aria-hidden="true">
                        <?php echo estatein_inline_svg( 'email' ); ?>
                    </span>
                    <?php echo $footer_form; // Output of CF7 do_shortcode is already filtered. ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="site-footer__columns">
            <?php foreach ( $menu_locations as $location ) :
                if ( ! has_nav_menu( $location ) ) {
                    continue;
                }
                $menu_obj = wp_get_nav_menu_object( $location_to_menu[ $location ] ?? 0 );
                $heading  = $menu_obj ? $menu_obj->name : '';
                ?>
                <div class="site-footer__column">
                    <?php if ( $heading !== '' ) : ?>
                        <h3 class="site-footer__heading"><?php echo esc_html( $heading ); ?></h3>
                    <?php endif; ?>
                    <?php wp_nav_menu( [
                        'theme_location' => $location,
                        'container'      => false,
                        'menu_class'     => 'site-footer__menu',
                        'depth'          => 1,
                    ] ); ?>
                </div>
            <?php endforeach; ?>
        </div>

    </div>

    <div class="site-footer__bottom">
        <div class="site-footer__sublinks">
            <span class="site-footer__copyright"><?php echo esc_html( $copyright ); ?></span>
            <?php if ( $terms_label !== '' ) : ?>
                <a class="site-footer__terms" href="<?php echo esc_url( $terms_url ); ?>"><?php echo esc_html( $terms_label ); ?></a>
            <?php endif; ?>
        </div>

        <ul class="site-footer__socials">
            <?php foreach ( $socials as $network => $url ) :
                if ( ! $url ) {
                    continue;
                }
                $label = $social_labels[ $network ] ?? ucfirst( $network );
                $svg   = estatein_inline_svg( 'social-' . $network );
                ?>
                <li>
                    <a class="site-footer__social" href="<?php echo esc_url( (string) $url ); ?>"
                       aria-label="<?php echo esc_attr( $label ); ?>"
                       rel="noopener noreferrer" target="_blank">
                        <?php
                        if ( $svg !== '' ) {
                            echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        } else {
                            ?><span class="screen-reader-text"><?php echo esc_html( $label ); ?></span><?php
                        }
                        ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</footer>
