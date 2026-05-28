<?php
/**
 * Template Name: About Us
 *
 * Pixel-perfect rebuild against the Figma About Us frame (89:5151). The
 * data-layer wiring (post-meta reads, team / client `WP_Query`s) is
 * preserved from the prior implementation — only the rendered markup
 * is reshaped. Figma-canonical fallback strings ship inline so a fresh
 * install renders correctly even before the seeder runs.
 *
 * @package Estatein
 */

get_header();
the_post();

$id = get_the_ID();
$pm = static fn( string $k, $default = '' ) => get_post_meta( $id, $k, true ) ?: $default;

$team_q = new WP_Query( [
	'post_type'      => 'team_member',
	'posts_per_page' => 4,
	'no_found_rows'  => true,
	'orderby'        => 'menu_order',
	'order'          => 'ASC',
] );
// Pull every client — the carousel-track JS pages through them
// in 2-up chunks at desktop. A 12-post cap keeps the DOM bounded.
$client_q = new WP_Query( [
	'post_type'      => 'client',
	'posts_per_page' => 12,
	'no_found_rows'  => true,
	'orderby'        => 'menu_order date',
	'order'          => 'ASC',
] );

// Figma-canonical copy fallbacks — used when the post-meta is empty so a
// fresh install renders the design out of the box. Editors who set
// post-meta keys via the admin override these naturally.
$values_body_default       = __( 'Our story is one of continuous growth and evolution. We started as a small team with big dreams, determined to create a real estate platform that transcended the ordinary.', 'estatein' );
$achievements_body_default = $values_body_default;
$process_body_default      = __( 'At Estatein, we\'ve designed a straightforward process to help you find and purchase your dream property with ease. Here\'s a step-by-step guide to how it all works.', 'estatein' );
$team_body_default         = __( 'At Estatein, our success is driven by the dedication and expertise of our team. Get to know the people behind our mission to make your real estate dreams a reality.', 'estatein' );
$clients_body_default      = __( 'At Estatein, we have had the privilege of working with a diverse range of clients across various industries. Here are some of the clients we\'ve had the pleasure of serving.', 'estatein' );

// Canonical Figma slugs for the 4 value icons. When the editor hasn't
// chosen an icon attachment, render the matching SVG.
$value_icon_slugs = [
	'value-trust',
	'value-excellence',
	'value-client-centric',
	'value-trust', // "Our Commitment" reuses the star icon in Figma.
];

get_template_part( 'templates/parts/hero-journey', null, [
	'title'    => $pm( 'hero_title', __( 'Our Journey', 'estatein' ) ),
	'body'     => $pm( 'hero_body', __( 'Our story is one of continuous growth and evolution. We started as a small team with big dreams, determined to create a real estate platform that transcended the ordinary. Over the years, we\'ve expanded our reach, forged valuable partnerships, and gained the trust of countless clients.', 'estatein' ) ),
	'stats'    => is_array( $pm( 'journey_stats' ) ) ? $pm( 'journey_stats' ) : [],
	'image_id' => get_post_thumbnail_id( $id ),
] );
?>

<?php
$values = $pm( 'values' );
$values = is_array( $values ) ? array_slice( array_values( $values ), 0, 4 ) : [];
if ( ! empty( $values ) ) : ?>
	<section class="about-values l-section">
		<div class="about-values__row">
			<?php get_template_part( 'templates/parts/section-heading', null, [
				'title' => $pm( 'values_title', __( 'Our Values', 'estatein' ) ),
				'body'  => $pm( 'values_body', $values_body_default ),
			] ); ?>
			<div class="about-values__panel">
				<?php
				$pairs = array_chunk( $values, 2 );
				foreach ( $pairs as $pair_index => $pair ) :
					if ( $pair_index > 0 ) : ?>
						<span class="about-values__hr" aria-hidden="true"></span>
					<?php endif; ?>
					<div class="about-values__pair">
						<?php foreach ( $pair as $col_index => $value ) :
							$icon_slug_default = $value_icon_slugs[ ( $pair_index * 2 ) + $col_index ] ?? '';
							if ( $col_index > 0 ) : ?>
								<span class="about-values__sep" aria-hidden="true"></span>
							<?php endif; ?>
							<?php get_template_part( 'templates/parts/value-card', null, array_merge(
								(array) $value,
								[ 'icon_slug' => $value['icon_slug'] ?? ( ! empty( $value['icon'] ) ? '' : $icon_slug_default ) ]
							) ); ?>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
$achievements = $pm( 'achievements' );
if ( is_array( $achievements ) && ! empty( $achievements ) ) : ?>
	<section class="about-achievements l-section">
		<?php get_template_part( 'templates/parts/section-heading', null, [
			'title' => $pm( 'achievements_title', __( 'Our Achievements', 'estatein' ) ),
			'body'  => $pm( 'achievements_body', $achievements_body_default ),
		] ); ?>
		<div class="about-achievements__grid">
			<?php foreach ( $achievements as $achievement ) :
				get_template_part( 'templates/parts/achievement-card', null, $achievement );
			endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php
$steps = $pm( 'process_steps' );
if ( is_array( $steps ) && ! empty( $steps ) ) : ?>
	<section class="about-process l-section">
		<?php get_template_part( 'templates/parts/section-heading', null, [
			'title' => $pm( 'process_title', __( 'Navigating the Estatein Experience', 'estatein' ) ),
			'body'  => $pm( 'process_body', $process_body_default ),
		] ); ?>
		<div class="about-process__grid">
			<?php foreach ( $steps as $step ) : ?>
				<?php
				$step_label = (string) ( $step['step_label'] ?? '' );
				$step_title = (string) ( $step['title']      ?? '' );
				$step_body  = (string) ( $step['body']       ?? '' );
				?>
				<article class="process-card">
					<?php if ( $step_label !== '' ) : ?>
						<div class="process-card__label">
							<span><?php echo esc_html( $step_label ); ?></span>
						</div>
					<?php endif; ?>
					<div class="process-card__body">
						<?php if ( $step_title !== '' ) : ?>
							<h3 class="process-card__title"><?php echo esc_html( $step_title ); ?></h3>
						<?php endif; ?>
						<?php if ( $step_body !== '' ) : ?>
							<p class="process-card__text"><?php echo esc_html( $step_body ); ?></p>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $team_q->have_posts() ) : ?>
	<section class="about-team l-section">
		<?php get_template_part( 'templates/parts/section-heading', null, [
			'title' => $pm( 'team_title', __( 'Meet the Estatein Team', 'estatein' ) ),
			'body'  => $pm( 'team_body', $team_body_default ),
		] ); ?>
		<div class="about-team__grid">
			<?php while ( $team_q->have_posts() ) : $team_q->the_post();
				get_template_part( 'templates/parts/team-card', null, [ 'post' => get_post() ] );
			endwhile; wp_reset_postdata(); ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $client_q->have_posts() ) :
	$client_total = (int) $client_q->post_count;
	?>
	<section class="about-clients l-section" data-carousel-track aria-label="<?php esc_attr_e( 'Valued clients', 'estatein' ); ?>">
		<?php get_template_part( 'templates/parts/section-heading', null, [
			'title' => $pm( 'clients_title', __( 'Our Valued Clients', 'estatein' ) ),
			'body'  => $pm( 'clients_body', $clients_body_default ),
		] ); ?>
		<div class="about-clients__viewport" data-carousel-track-viewport>
			<div class="about-clients__track" data-carousel-track-list>
				<?php while ( $client_q->have_posts() ) : $client_q->the_post();
					get_template_part( 'templates/parts/client-card', null, [ 'post' => get_post() ] );
				endwhile; wp_reset_postdata(); ?>
			</div>
		</div>
		<nav class="about-clients__pagination" aria-label="<?php esc_attr_e( 'Clients pagination', 'estatein' ); ?>">
			<p class="about-clients__counter">
				<strong class="about-clients__counter-current" data-carousel-track-counter>01</strong>
				<?php /* translators: shown between the counter and the total. */
				esc_html_e( 'of', 'estatein' ); ?>
				<span data-carousel-track-total><?php echo esc_html( (string) $client_total ); ?></span>
			</p>
			<div class="about-clients__nav">
				<button class="about-clients__btn" type="button" data-carousel-track-prev aria-label="<?php esc_attr_e( 'Previous clients', 'estatein' ); ?>" disabled>
					<?php echo estatein_inline_svg( 'arrow-prev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
				<button class="about-clients__btn about-clients__btn--active" type="button" data-carousel-track-next aria-label="<?php esc_attr_e( 'Next clients', 'estatein' ); ?>">
					<?php echo estatein_inline_svg( 'arrow-next' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
			</div>
		</nav>
	</section>
<?php endif; ?>

<?php get_footer();
