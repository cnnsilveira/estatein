<?php
/**
 * Global CTA strip — "Start Your Real Estate Journey Today" (Figma 181:2).
 *
 * Full-bleed band with top + bottom 1px borders, 162px horizontal page
 * gutter at xl+, two decorative dotted-grid backgrounds anchored to the
 * lower-left and lower-right corners. Reads its content from Customizer
 * settings registered in Stage 8.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

$eyebrow      = (string) estatein_mod( 'estatein_cta_strip_eyebrow', '' );
$title        = (string) estatein_mod( 'estatein_cta_strip_title', __( 'Start Your Real Estate Journey Today', 'estatein' ) );
$body         = (string) estatein_mod( 'estatein_cta_strip_body', __( "Your dream property is just a click away. Whether you're looking for a new home, a strategic investment, or expert real estate advice, Estatein is here to assist you every step of the way. Take the first step towards your real estate goals and explore our available properties or get in touch with our team for personalized assistance.", 'estatein' ) );
$button_label = (string) estatein_mod( 'estatein_cta_strip_button_label', __( 'Explore Properties', 'estatein' ) );
$button_url   = (string) estatein_mod( 'estatein_cta_strip_button_url', '/properties/' );

if ( $title === '' ) {
    return;
}

$bg_left  = get_stylesheet_directory_uri() . '/assets/img/cta-bg-left.svg';
$bg_right = get_stylesheet_directory_uri() . '/assets/img/cta-bg-right.svg';
?>
<section class="cta-strip" aria-label="<?php esc_attr_e( 'Call to action', 'estatein' ); ?>">
    <img class="cta-strip__bg cta-strip__bg--left" src="<?php echo esc_url( $bg_left ); ?>" alt="" aria-hidden="true" loading="lazy" decoding="async" />
    <img class="cta-strip__bg cta-strip__bg--right" src="<?php echo esc_url( $bg_right ); ?>" alt="" aria-hidden="true" loading="lazy" decoding="async" />
    <div class="cta-strip__inner">
        <div class="cta-strip__copy">
            <?php if ( $eyebrow !== '' ) : ?>
                <p class="cta-strip__eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
            <?php endif; ?>
            <h2 class="cta-strip__title"><?php echo esc_html( $title ); ?></h2>
            <?php if ( $body !== '' ) : ?>
                <p class="cta-strip__body"><?php echo esc_html( $body ); ?></p>
            <?php endif; ?>
        </div>
        <?php if ( $button_label !== '' ) : ?>
            <a href="<?php echo esc_url( $button_url ); ?>" class="btn btn--primary cta-strip__button">
                <?php echo esc_html( $button_label ); ?>
            </a>
        <?php endif; ?>
    </div>
</section>
