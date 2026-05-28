<?php
/**
 * Hero — Featured variant (Home).
 *
 * Edge-to-edge two-column layout at >= lg matching Figma 121:1772:
 *   - Left column: 162px left page gutter + copy stack (title, body, CTA pair,
 *     three stat cards).
 *   - Right column: full-bleed image area with a blueprint-line abstract
 *     overlay and purple top-right gradient. A circular badge straddles the
 *     boundary between the two columns.
 *
 * Image is requested at `estatein-hero` with eager loading + fetchpriority
 * high (LCP element).
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type string $title       Hero title (H1).
 *     @type string $body        Body paragraph.
 *     @type string $cta_label   Primary CTA button text (purple solid).
 *     @type string $cta_url     Primary CTA URL.
 *     @type string $cta_2_label Secondary CTA button text (ghost). Optional.
 *     @type string $cta_2_url   Secondary CTA URL. Optional.
 *     @type array  $stats       List of `[ 'value' => string, 'label' => string ]`.
 *     @type int    $image_id    Attachment ID for the hero image.
 * }
 */

defined( 'ABSPATH' ) || exit;

$title       = (string) ( $args['title']       ?? '' );
$body        = (string) ( $args['body']        ?? '' );
$cta_label   = (string) ( $args['cta_label']   ?? '' );
$cta_url     = (string) ( $args['cta_url']     ?? '' );
$cta_2_label = (string) ( $args['cta_2_label'] ?? '' );
$cta_2_url   = (string) ( $args['cta_2_url']   ?? '' );
$stats       = (array)  ( $args['stats']       ?? [] );
$image_id    = (int)    ( $args['image_id']    ?? 0 );

$badge_text   = __( 'Discover Your Dream Property  ✨', 'estatein' );
$abstract_src = get_stylesheet_directory_uri() . '/assets/img/hero-abstract-design.svg';
?>
<section class="hero hero--featured" aria-label="<?php esc_attr_e( 'Hero', 'estatein' ); ?>">
    <div class="hero__inner">
        <div class="hero__copy">
            <div class="hero__text">
                <?php if ( $title !== '' ) : ?>
                    <h1 class="hero__title"><?php echo esc_html( $title ); ?></h1>
                <?php endif; ?>

                <?php if ( $body !== '' ) : ?>
                    <p class="hero__body"><?php echo esc_html( $body ); ?></p>
                <?php endif; ?>

                <span class="hero__badge" aria-hidden="true">
                    <svg class="hero__badge-svg" viewBox="0 0 175 175" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">
                        <defs>
                            <?php /* Path radius 63.5 sits on the centerline between the inner disc
                                     (r=39.77) and the outer border (r=87.5). Combined with
                                     dominant-baseline="middle" the text glyphs straddle the path,
                                     leaving equal margin above and below. */ ?>
                            <path id="hero-badge-circle" d="M32.5,119.3 a63.5,63.5 0 1,1 110.1,-63.5 a63.5,63.5 0 1,1 -110.1,63.5" />
                        </defs>
                        <text class="hero__badge-text" dominant-baseline="middle">
                            <textPath href="#hero-badge-circle" xlink:href="#hero-badge-circle" startOffset="0" textLength="379" lengthAdjust="spacing">
                                <?php echo esc_html( $badge_text ); ?>
                            </textPath>
                        </text>
                    </svg>
                    <span class="hero__badge-icon">
                        <?php echo estatein_inline_svg( 'arrow-up-right' ); ?>
                    </span>
                </span>
            </div>

            <?php if ( ( $cta_label !== '' && $cta_url !== '' ) || ( $cta_2_label !== '' && $cta_2_url !== '' ) ) : ?>
                <div class="hero__ctas">
                    <?php if ( $cta_2_label !== '' && $cta_2_url !== '' ) : ?>
                        <a href="<?php echo esc_url( $cta_2_url ); ?>" class="btn btn--ghost">
                            <?php echo esc_html( $cta_2_label ); ?>
                        </a>
                    <?php endif; ?>
                    <?php if ( $cta_label !== '' && $cta_url !== '' ) : ?>
                        <a href="<?php echo esc_url( $cta_url ); ?>" class="btn btn--primary">
                            <?php echo esc_html( $cta_label ); ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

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
            <img class="hero__abstract" src="<?php echo esc_url( $abstract_src ); ?>" alt="" aria-hidden="true" loading="eager" decoding="async" />
            <?php if ( $image_id ) : ?>
                <div class="hero__image">
                    <?php
                    $hero_alt = $title !== '' ? $title : get_bloginfo( 'name' );
                    echo wp_get_attachment_image( $image_id, 'estatein-hero', false, [
                        'alt'           => $hero_alt,
                        'loading'       => 'eager',
                        'fetchpriority' => 'high',
                        'decoding'      => 'async',
                    ] );
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
