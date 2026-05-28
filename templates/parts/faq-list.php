<?php
/**
 * FAQ list — 3-up grid of FAQ cards (Figma 78:1088).
 *
 * Each card shows the question as a title, the answer excerpt as body,
 * and a "Read More" button that deep-links to the single-faq page. The
 * accordion variant (Stage 12.5) was replaced in Stage 21.5 to match the
 * Figma reference's card-grid layout — `<details>` is no longer used here.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type WP_Post[] $posts FAQ post objects.
 *     @type int       $limit Optional cap on the number rendered.
 * }
 */

defined( 'ABSPATH' ) || exit;

$posts = (array) ( $args['posts'] ?? [] );
$limit = (int)   ( $args['limit'] ?? 0 );

if ( $limit > 0 ) {
    $posts = array_slice( $posts, 0, $limit );
}
if ( empty( $posts ) ) {
    return;
}
?>
<div class="home-grid faq-grid" data-carousel-track-list>
    <?php foreach ( $posts as $post ) :
        if ( ! $post instanceof WP_Post ) {
            continue;
        }
        $excerpt = get_the_excerpt( $post );
        $link    = get_permalink( $post );
        ?>
        <article class="faq-card">
            <h3 class="faq-card__title"><?php echo esc_html( get_the_title( $post ) ); ?></h3>
            <?php if ( $excerpt ) : ?>
                <p class="faq-card__body"><?php echo esc_html( wp_trim_words( $excerpt, 20, '…' ) ); ?></p>
            <?php endif; ?>
            <?php if ( $link ) : ?>
                <a class="faq-card__cta" href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'Read More', 'estatein' ); ?></a>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
