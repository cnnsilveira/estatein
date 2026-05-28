<?php
/**
 * Achievement card — About page "Our Achievements" grid item.
 *
 * Figma: bordered card with title + body, 8px outer ring, 50px padding.
 * The original spec had a stat `value` (e.g. "3+") that's now baked into
 * the title text ("3+ Years of Excellence"), so when both `value` and
 * `title` are provided and the value isn't already in the title, the
 * title is prefixed with the value at render time — keeping seed
 * compatibility without forcing a re-seed.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args { value, title, body }
 */

defined( 'ABSPATH' ) || exit;

$value = (string) ( $args['value'] ?? '' );
$title = (string) ( $args['title'] ?? '' );
$body  = (string) ( $args['body']  ?? '' );

if ( $value !== '' && $title !== '' && stripos( $title, $value ) === false ) {
    $title = trim( $value . ' ' . $title );
}
?>
<article class="achievement-card">
    <?php if ( $title !== '' ) : ?>
        <h3 class="achievement-card__title"><?php echo esc_html( $title ); ?></h3>
    <?php endif; ?>
    <?php if ( $body !== '' ) : ?>
        <p class="achievement-card__body"><?php echo esc_html( $body ); ?></p>
    <?php endif; ?>
</article>
