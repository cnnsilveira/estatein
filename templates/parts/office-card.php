<?php
/**
 * Office card.
 *
 * Renders a single office location with address, phone, email, hours,
 * and a "Get Directions" button linking to an external map URL.
 * Consumed by `page-contact.php` while iterating the `office` CPT.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     Office card content.
 *
 *     @type WP_Post $post Required. The office post to render.
 * }
 */

defined( 'ABSPATH' ) || exit;

$post = $args['post'] ?? null;
if ( ! $post instanceof WP_Post ) {
	return;
}

$address = (string) get_post_meta( $post->ID, 'address', true );
$phone   = (string) get_post_meta( $post->ID, 'phone',   true );
$email   = (string) get_post_meta( $post->ID, 'email',   true );
$hours   = (string) get_post_meta( $post->ID, 'hours',   true );
$map     = (string) get_post_meta( $post->ID, 'map_url', true );
$tel     = $phone !== '' ? (string) preg_replace( '/[^0-9+]/', '', $phone ) : '';
?>
<article class="card card--office">
    <h3 class="card--office__name"><?php echo esc_html( get_the_title( $post ) ); ?></h3>
    <?php if ( $address !== '' ) : ?>
        <p class="card--office__line"><?php echo nl2br( esc_html( $address ) ); ?></p>
    <?php endif; ?>
    <?php if ( $phone !== '' ) : ?>
        <p class="card--office__line">
            <?php if ( $tel !== '' ) : ?>
                <a href="tel:<?php echo esc_attr( $tel ); ?>"><?php echo esc_html( $phone ); ?></a>
            <?php else : ?>
                <?php echo esc_html( $phone ); ?>
            <?php endif; ?>
        </p>
    <?php endif; ?>
    <?php if ( $email !== '' ) : ?>
        <p class="card--office__line"><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></p>
    <?php endif; ?>
    <?php if ( $hours !== '' ) : ?>
        <p class="card--office__line"><?php echo esc_html( $hours ); ?></p>
    <?php endif; ?>
    <?php if ( $map !== '' ) : ?>
        <a class="btn btn--secondary" href="<?php echo esc_url( $map ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get Directions', 'estatein' ); ?></a>
    <?php endif; ?>
</article>
