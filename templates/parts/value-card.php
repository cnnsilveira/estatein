<?php
/**
 * Value card — About page "Our Values" grid item.
 *
 * Figma: purple-bordered circular icon container (34px icon inside) +
 * heading + body. Resolves the icon in three steps: canonical SVG slug
 * (preferred) → editor-uploaded attachment → no icon.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type string $icon_slug Canonical icon basename (assets/img/icons/value-*.svg).
 *     @type int    $icon      Attachment ID (fallback when slug not provided).
 *     @type string $title     Card title.
 *     @type string $body      Card body copy.
 * }
 */

defined( 'ABSPATH' ) || exit;

$icon_slug = (string) ( $args['icon_slug'] ?? '' );
$icon      = (int)    ( $args['icon']      ?? 0 );
$title     = (string) ( $args['title']     ?? '' );
$body      = (string) ( $args['body']      ?? '' );

$svg = $icon_slug !== '' ? estatein_inline_svg( $icon_slug ) : '';
?>
<article class="value-card">
    <div class="value-card__head">
        <?php if ( $svg !== '' ) : ?>
            <span class="value-card__icon" aria-hidden="true">
                <?php echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </span>
        <?php elseif ( $icon ) : ?>
            <span class="value-card__icon" aria-hidden="true">
                <?php echo wp_get_attachment_image( $icon, 'thumbnail', false, [ 'alt' => '' ] ); ?>
            </span>
        <?php endif; ?>
        <?php if ( $title !== '' ) : ?>
            <h3 class="value-card__title"><?php echo esc_html( $title ); ?></h3>
        <?php endif; ?>
    </div>
    <?php if ( $body !== '' ) : ?>
        <p class="value-card__body"><?php echo esc_html( $body ); ?></p>
    <?php endif; ?>
</article>
