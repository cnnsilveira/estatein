<?php
/**
 * Property gallery — main image + thumb strip.
 *
 * The main image is the LCP element on Property Detail, so it ships with
 * eager loading + fetchpriority="high". Thumbs are buttons (not links)
 * because they swap the main image in-place via JS without navigation.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type int[] $attachment_ids Ordered list of attachment IDs.
 * }
 */

defined( 'ABSPATH' ) || exit;

$ids = (array) ( $args['attachment_ids'] ?? [] );
$ids = array_values( array_filter( array_map( 'absint', $ids ) ) );
if ( empty( $ids ) ) {
	return;
}

$main_id = $ids[0];
?>
<div class="gallery" data-js="gallery">
	<div class="gallery__main" data-js-main>
		<?php echo wp_get_attachment_image( $main_id, 'estatein-hero', false, [
			'alt'           => get_the_title(),
			'loading'       => 'eager',
			'fetchpriority' => 'high',
			'decoding'      => 'async',
		] ); ?>
	</div>
	<?php if ( count( $ids ) > 1 ) : ?>
		<div class="gallery__thumbs" data-js-thumbs>
			<?php foreach ( $ids as $i => $id ) :
				$full      = wp_get_attachment_image_url( $id, 'estatein-hero' );
				$thumb_url = wp_get_attachment_image_url( $id, 'estatein-gallery-thumb' );
				if ( ! $full || ! $thumb_url ) {
					continue;
				}
				?>
				<button type="button" class="gallery__thumb<?php echo $i === 0 ? ' is-active' : ''; ?>"
				        data-js-thumb data-full="<?php echo esc_url( $full ); ?>" aria-label="<?php
					/* translators: %d: image index */
					printf( esc_attr__( 'View image %d', 'estatein' ), $i + 1 );
				?>">
					<img src="<?php echo esc_url( $thumb_url ); ?>" alt="" loading="lazy" decoding="async">
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
