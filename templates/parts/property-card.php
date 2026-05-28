<?php
/**
 * Property card — homepage featured row, archive grid, search results.
 *
 * Two visual variants:
 *  - 'default' (homepage featured row): image + title + excerpt + bed/bath/
 *    villa stat chips + price/CTA footer.
 *  - 'archive' (Properties archive): image + category chip (location post
 *    meta) + title + excerpt-with-inline-Read-More + price/CTA footer.
 *    Skips the bed/bath/villa stat row; the chip carries the category
 *    tagline per Figma node 97:8536.
 *
 * Both variants share the 12px outer radius, 40px padding, 30px internal
 * stack gap, 10px image radius, and the 50px Price/CTA gap from Figma.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type WP_Post $post    Property post object.
 *     @type string $variant  Optional. 'default' (homepage) or 'archive'.
 *                            Defaults to 'default'.
 * }
 */

defined( 'ABSPATH' ) || exit;

$post = $args['post'] ?? null;
if ( ! $post instanceof WP_Post ) {
    return;
}

$variant   = (string) ( $args['variant'] ?? 'default' );
$is_archive = ( $variant === 'archive' );

$price     = (int) get_post_meta( $post->ID, 'price', true );
$thumb_id  = get_post_thumbnail_id( $post->ID );
$permalink = get_permalink( $post );
$title     = get_the_title( $post );
$excerpt   = get_the_excerpt( $post );

// Archive variant chip text — from the seeded `location` post-meta (a
// formatted tagline like "Coastal Escapes • Where Waves Beckon"). Falls
// back to the first property_location term name when meta is absent.
$chip_text = '';
if ( $is_archive ) {
    $chip_text = (string) get_post_meta( $post->ID, 'location', true );
    if ( $chip_text === '' ) {
        $loc_terms = get_the_terms( $post->ID, 'property_location' );
        if ( ! is_wp_error( $loc_terms ) && is_array( $loc_terms ) && ! empty( $loc_terms ) ) {
            $chip_text = $loc_terms[0]->name;
        }
    }
}

$card_classes = 'property-card' . ( $is_archive ? ' property-card--archive' : '' );
?>
<article class="<?php echo esc_attr( $card_classes ); ?>">
    <?php if ( $thumb_id ) : ?>
        <a href="<?php echo esc_url( $permalink ); ?>" class="property-card__image" aria-label="<?php echo esc_attr( $title ); ?>">
            <?php echo wp_get_attachment_image( $thumb_id, 'estatein-card', false, [
                'alt'      => $title,
                'loading'  => 'lazy',
                'decoding' => 'async',
            ] ); ?>
        </a>
    <?php endif; ?>

    <div class="property-card__body">
        <?php if ( $is_archive ) : ?>
            <div class="property-card__head">
                <?php if ( $chip_text !== '' ) : ?>
                    <span class="property-card__chip"><?php echo esc_html( $chip_text ); ?></span>
                <?php endif; ?>
                <div class="property-card__text">
                    <h3 class="property-card__title">
                        <a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
                    </h3>
                    <?php if ( $excerpt ) : ?>
                        <p class="property-card__excerpt">
                            <?php echo esc_html( wp_trim_words( $excerpt, 14, '…' ) ); ?>
                            <a class="property-card__read-more" href="<?php echo esc_url( $permalink ); ?>"><?php esc_html_e( 'Read More', 'estatein' ); ?></a>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else : ?>
            <div class="property-card__text">
                <h3 class="property-card__title">
                    <a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
                </h3>
                <?php if ( $excerpt ) : ?>
                    <p class="property-card__excerpt">
                        <?php echo esc_html( wp_trim_words( $excerpt, 14, '…' ) ); ?>
                        <a class="property-card__read-more" href="<?php echo esc_url( $permalink ); ?>"><?php esc_html_e( 'Read More', 'estatein' ); ?></a>
                    </p>
                <?php endif; ?>
            </div>

            <?php get_template_part( 'templates/parts/property-stats', null, [ 'post' => $post, 'layout' => 'card' ] ); ?>
        <?php endif; ?>

        <footer class="property-card__footer">
            <div class="property-card__price-block">
                <span class="property-card__price-label"><?php esc_html_e( 'Price', 'estatein' ); ?></span>
                <span class="property-card__price"><?php echo esc_html( estatein_format_price( $price ) ); ?></span>
            </div>
            <a href="<?php echo esc_url( $permalink ); ?>" class="btn btn--primary property-card__cta">
                <?php esc_html_e( 'View Property Details', 'estatein' ); ?>
            </a>
        </footer>
    </div>
</article>
