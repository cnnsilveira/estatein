<?php
/**
 * Hero — Journey variant (About page).
 *
 * Two-column flush layout: copy + stats on the left, image with blueprint
 * abstract overlay on the right. Mirrors the homepage hero composition but
 * without the rotating badge.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type string $title    Hero H1.
 *     @type string $body     Body paragraph.
 *     @type array  $stats    `[ [ 'value' => string, 'label' => string ], ... ]`.
 *     @type int    $image_id Attachment ID for the hero image.
 * }
 */

defined( 'ABSPATH' ) || exit;

$title    = (string) ( $args['title']    ?? '' );
$body     = (string) ( $args['body']     ?? '' );
$stats    = (array)  ( $args['stats']    ?? [] );
$image_id = (int)    ( $args['image_id'] ?? 0 );

$hero_alt    = $title !== '' ? $title : get_bloginfo( 'name' );
$sparkle_uid = wp_unique_id( 'hero-journey-sparkle-' );
?>
<section class="hero hero--journey l-section">
    <div class="hero__inner">
        <div class="hero__copy">
            <div class="hero__text">
                <span class="hero__sparkle" aria-hidden="true">
                    <?php foreach ( [ 'lg', 'md', 'sm' ] as $size ) : ?>
                        <svg class="hero__sparkle-star hero__sparkle-star--<?php echo esc_attr( $size ); ?>" viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg">
                            <mask id="<?php echo esc_attr( $sparkle_uid . '-' . $size ); ?>">
                                <rect width="30" height="30" fill="white"/>
                                <circle cx="0" cy="0" r="15" fill="black"/>
                                <circle cx="30" cy="0" r="15" fill="black"/>
                                <circle cx="0" cy="30" r="15" fill="black"/>
                                <circle cx="30" cy="30" r="15" fill="black"/>
                            </mask>
                            <circle cx="15" cy="15" r="15" fill="currentColor" mask="url(#<?php echo esc_attr( $sparkle_uid . '-' . $size ); ?>)"/>
                        </svg>
                    <?php endforeach; ?>
                </span>

                <?php if ( $title !== '' ) : ?>
                    <h1 class="hero__title"><?php echo esc_html( $title ); ?></h1>
                <?php endif; ?>

                <?php if ( $body !== '' ) : ?>
                    <p class="hero__body"><?php echo esc_html( $body ); ?></p>
                <?php endif; ?>
            </div>

            <?php if ( ! empty( $stats ) ) : ?>
                <div class="hero__stats">
                    <?php foreach ( $stats as $stat ) :
                        if ( ! is_array( $stat ) ) {
                            continue;
                        }
                        $value = (string) ( $stat['value'] ?? '' );
                        $label = (string) ( $stat['label'] ?? '' );
                        if ( $value === '' && $label === '' ) {
                            continue;
                        }
                        ?>
                        <div class="stat stat--card">
                            <span class="stat__value"><?php echo esc_html( $value ); ?></span>
                            <span class="stat__label"><?php echo esc_html( $label ); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="hero__media">
            <?php $abstract_url = get_stylesheet_directory_uri() . '/assets/img/hero-abstract-design.svg'; ?>
            <img class="hero__abstract" src="<?php echo esc_url( $abstract_url ); ?>" alt="" aria-hidden="true" loading="lazy" />
            <?php if ( $image_id ) : ?>
                <div class="hero__image">
                    <?php echo wp_get_attachment_image( $image_id, 'estatein-hero', false, [
                        'alt'           => $hero_alt,
                        'loading'       => 'eager',
                        'fetchpriority' => 'high',
                        'decoding'      => 'async',
                    ] ); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
