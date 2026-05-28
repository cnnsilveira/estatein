<?php
/**
 * Hero — Simple variant (Services, Contact).
 *
 * Renders a simple hero with a title and optional body — used by the
 * Services and Contact pages. Text-only; no image, no stats, no CTA.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     Hero content.
 *
 *     @type string $title Optional. Heading text (H1).
 *     @type string $body  Optional. Lead paragraph.
 * }
 */

defined( 'ABSPATH' ) || exit;

$title = (string) ( $args['title'] ?? '' );
$body  = (string) ( $args['body']  ?? '' );
?>
<section class="hero hero--simple">
    <div class="container hero__inner">
        <div class="hero__copy">
            <?php if ( $title !== '' ) : ?><h1 class="hero__title"><?php echo esc_html( $title ); ?></h1><?php endif; ?>
            <?php if ( $body !== '' )  : ?><p class="hero__body"><?php echo esc_html( $body ); ?></p><?php endif; ?>
        </div>
    </div>
</section>
