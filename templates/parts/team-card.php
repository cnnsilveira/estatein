<?php
/**
 * Team card — About page "Meet the Estatein Team" grid item.
 *
 * Figma: bordered card (30px padding, 50px internal gap) with a square
 * photo, an overlapping circular Twitter button straddling the photo's
 * bottom edge, a centred name + role, and a "Say Hello 👋" pill CTA with
 * a paper-plane send button on the right.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type WP_Post $post Team member post object.
 * }
 */

defined( 'ABSPATH' ) || exit;

$post = $args['post'] ?? null;
if ( ! $post instanceof WP_Post ) {
    return;
}

$role          = (string) get_post_meta( $post->ID, 'role', true );
$twitter_url   = (string) get_post_meta( $post->ID, 'social_twitter', true );
$contact_email = (string) get_post_meta( $post->ID, 'contact_email', true );

// "Say Hello" routes to a mailto: when an email is set, otherwise to the
// site's Contact page so the CTA always lands somewhere sensible.
$hello_url = $contact_email !== ''
    ? 'mailto:' . antispambot( $contact_email )
    : ( get_permalink( get_page_by_path( 'contact' ) ) ?: home_url( '/contact/' ) );

$twitter_svg = estatein_inline_svg( 'social-twitter' );
$send_svg    = estatein_inline_svg( 'team-send' );

$photo_alt = get_the_title( $post );
?>
<article class="team-card">
    <div class="team-card__photo-wrap">
        <?php if ( has_post_thumbnail( $post ) ) : ?>
            <div class="team-card__photo">
                <?php echo get_the_post_thumbnail( $post, 'estatein-card', [ 'alt' => $photo_alt, 'loading' => 'lazy' ] ); ?>
            </div>
        <?php else : ?>
            <div class="team-card__photo team-card__photo--placeholder" aria-hidden="true"></div>
        <?php endif; ?>

        <?php if ( $twitter_url !== '' && $twitter_svg !== '' ) : ?>
            <a class="team-card__twitter"
               href="<?php echo esc_url( $twitter_url ); ?>"
               aria-label="<?php echo esc_attr( sprintf( __( '%s on Twitter', 'estatein' ), $photo_alt ) ); ?>"
               target="_blank" rel="noopener noreferrer">
                <?php echo $twitter_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="team-card__body">
        <div class="team-card__text">
            <h3 class="team-card__name"><?php echo esc_html( $photo_alt ); ?></h3>
            <?php if ( $role !== '' ) : ?>
                <p class="team-card__role"><?php echo esc_html( $role ); ?></p>
            <?php endif; ?>
        </div>
        <a class="team-card__hello" href="<?php echo esc_url( $hello_url ); ?>">
            <span class="team-card__hello-label">
                <?php echo esc_html__( 'Say Hello', 'estatein' ); ?> <span aria-hidden="true">👋</span>
            </span>
            <span class="team-card__hello-icon" aria-hidden="true">
                <?php echo $send_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </span>
        </a>
    </div>
</article>
