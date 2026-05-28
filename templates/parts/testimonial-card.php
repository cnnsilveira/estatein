<?php
/**
 * Testimonial card — rating + headline + quote + author block (Figma 75:870).
 *
 * 50px padding, 40px gap between blocks. Stars are 44×44 pill icons rendered
 * by `estatein_render_stars()`. Avatar is the 60×60 round profile thumbnail.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type WP_Post $post Testimonial post object.
 * }
 */

defined( 'ABSPATH' ) || exit;

$post = $args['post'] ?? null;
if ( ! $post instanceof WP_Post ) {
    return;
}

$headline      = (string) get_post_meta( $post->ID, 'headline', true );
$quote         = (string) get_post_meta( $post->ID, 'quote', true );
$rating        = (int)    get_post_meta( $post->ID, 'rating', true );
$author_name   = (string) get_post_meta( $post->ID, 'author_name', true );
$author_handle = (string) get_post_meta( $post->ID, 'author_handle', true );
$avatar_id     = (int)    get_post_meta( $post->ID, 'author_avatar', true );
?>
<article class="testimonial-card">
    <?php if ( $rating > 0 ) : ?>
        <?php echo estatein_render_stars( $rating ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    <?php endif; ?>

    <div class="testimonial-card__text">
        <?php if ( $headline !== '' ) : ?>
            <h3 class="testimonial-card__headline"><?php echo esc_html( $headline ); ?></h3>
        <?php endif; ?>

        <?php if ( $quote !== '' ) : ?>
            <p class="testimonial-card__quote"><?php echo esc_html( $quote ); ?></p>
        <?php endif; ?>
    </div>

    <footer class="testimonial-card__author">
        <?php if ( $avatar_id ) : ?>
            <?php echo wp_get_attachment_image( $avatar_id, 'estatein-avatar', false, [
                'alt'   => $author_name,
                'class' => 'testimonial-card__avatar',
            ] ); ?>
        <?php endif; ?>
        <div class="testimonial-card__author-meta">
            <?php if ( $author_name !== '' ) : ?>
                <p class="testimonial-card__name"><?php echo esc_html( $author_name ); ?></p>
            <?php endif; ?>
            <?php if ( $author_handle !== '' ) : ?>
                <p class="testimonial-card__handle"><?php echo esc_html( $author_handle ); ?></p>
            <?php endif; ?>
        </div>
    </footer>
</article>
