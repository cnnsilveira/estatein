<?php
/**
 * Service card — used on the Services grid.
 *
 * Icon is decorative (the title carries the meaning), so the wrapper is
 * `aria-hidden` and the image alt is intentionally empty.
 *
 * The `service` CPT is registered with `public => false` /
 * `publicly_queryable => false` (see `src/PostTypes/Service.php`), so
 * there's no detail page for the CTA to link to. The CTA is therefore
 * rendered as a non-interactive `<span class="btn btn--ghost">` AND
 * marked `aria-hidden="true"` — preserving the Figma visual treatment
 * for sighted users while keeping screen-reader output focused on the
 * card's actual content (title + description). Visual treatment is
 * identical because `.btn` selectors don't require an `<a>` element.
 * If/when the CPT is flipped public, swap to `<a href="..." aria-hidden="false">`.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type WP_Post $post Service post object.
 * }
 */

defined( 'ABSPATH' ) || exit;

$post = $args['post'] ?? null;
if ( ! $post instanceof WP_Post ) {
	return;
}

$title = get_the_title( $post );
$desc  = (string) get_post_meta( $post->ID, 'short_description', true );
$icon  = (int) get_post_meta( $post->ID, 'icon', true );
?>
<article class="card card--service">
	<?php if ( $icon ) : ?>
		<span class="icon-cell__icon" aria-hidden="true">
			<?php echo wp_get_attachment_image( $icon, 'thumbnail', false, [ 'alt' => '' ] ); ?>
		</span>
	<?php endif; ?>
	<h3 class="card--service__title"><?php echo esc_html( $title ); ?></h3>
	<?php if ( $desc ) : ?><p class="card--service__body"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
	<span class="btn btn--ghost card--service__cta" aria-hidden="true"><?php esc_html_e( 'Learn More', 'estatein' ); ?> <span>→</span></span>
</article>
