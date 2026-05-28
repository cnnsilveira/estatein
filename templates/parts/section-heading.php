<?php
/**
 * Section heading — title + optional body, plus optional trailing action link.
 *
 * Markup matches the BEM contract in `assets/scss/components/_section-heading.scss`.
 * When `$action_label` is set, the heading switches to two-column layout on lg+
 * via the `:has(.section-heading__action)` selector — no modifier class needed.
 *
 * The sparkle cluster (Figma "Abstract Design" anchored top-left of the title
 * container) is rendered as a decorative `<span>` so the visual element doesn't
 * read out to assistive tech.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type string $title         H2 text. Omitted if empty.
 *     @type string $body          Body paragraph. Omitted if empty.
 *     @type string $action_label  Trailing action link text. Omitted if empty.
 *     @type string $action_url    Trailing action link URL. Required when label is set.
 *     @type bool   $sparkle       Render decorative sparkle cluster. Defaults to true.
 * }
 */

defined( 'ABSPATH' ) || exit;

$title        = (string) ( $args['title']        ?? '' );
$body         = (string) ( $args['body']         ?? '' );
$action_label = (string) ( $args['action_label'] ?? '' );
$action_url   = (string) ( $args['action_url']   ?? '' );
$sparkle      = (bool)   ( $args['sparkle']      ?? true );

$has_action = ( $action_label !== '' && $action_url !== '' );

if ( $title === '' && $body === '' && ! $has_action ) {
    return;
}

// Unique mask ID per instance so multiple section headings on a single
// page don't collide on the SVG `mask` reference.
$sparkle_uid = wp_unique_id( 'sparkle-' );
?>
<header class="section-heading">
    <div class="section-heading__copy">
        <?php if ( $sparkle ) : ?>
            <span class="section-heading__sparkle" aria-hidden="true">
                <svg class="section-heading__sparkle-star section-heading__sparkle-star--lg" viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg">
                    <mask id="<?php echo esc_attr( $sparkle_uid ); ?>-lg">
                        <rect width="30" height="30" fill="white"/>
                        <circle cx="0" cy="0" r="15" fill="black"/>
                        <circle cx="30" cy="0" r="15" fill="black"/>
                        <circle cx="0" cy="30" r="15" fill="black"/>
                        <circle cx="30" cy="30" r="15" fill="black"/>
                    </mask>
                    <circle cx="15" cy="15" r="15" fill="currentColor" mask="url(#<?php echo esc_attr( $sparkle_uid ); ?>-lg)"/>
                </svg>
                <svg class="section-heading__sparkle-star section-heading__sparkle-star--md" viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg">
                    <mask id="<?php echo esc_attr( $sparkle_uid ); ?>-md">
                        <rect width="30" height="30" fill="white"/>
                        <circle cx="0" cy="0" r="15" fill="black"/>
                        <circle cx="30" cy="0" r="15" fill="black"/>
                        <circle cx="0" cy="30" r="15" fill="black"/>
                        <circle cx="30" cy="30" r="15" fill="black"/>
                    </mask>
                    <circle cx="15" cy="15" r="15" fill="currentColor" mask="url(#<?php echo esc_attr( $sparkle_uid ); ?>-md)"/>
                </svg>
                <svg class="section-heading__sparkle-star section-heading__sparkle-star--sm" viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg">
                    <mask id="<?php echo esc_attr( $sparkle_uid ); ?>-sm">
                        <rect width="30" height="30" fill="white"/>
                        <circle cx="0" cy="0" r="15" fill="black"/>
                        <circle cx="30" cy="0" r="15" fill="black"/>
                        <circle cx="0" cy="30" r="15" fill="black"/>
                        <circle cx="30" cy="30" r="15" fill="black"/>
                    </mask>
                    <circle cx="15" cy="15" r="15" fill="currentColor" mask="url(#<?php echo esc_attr( $sparkle_uid ); ?>-sm)"/>
                </svg>
            </span>
        <?php endif; ?>
        <?php if ( $title !== '' ) : ?>
            <h2 class="section-heading__title"><?php echo esc_html( $title ); ?></h2>
        <?php endif; ?>
        <?php if ( $body !== '' ) : ?>
            <p class="section-heading__body"><?php echo esc_html( $body ); ?></p>
        <?php endif; ?>
    </div>
    <?php if ( $has_action ) : ?>
        <a class="section-heading__action" href="<?php echo esc_url( $action_url ); ?>">
            <?php echo esc_html( $action_label ); ?>
        </a>
    <?php endif; ?>
</header>
