<?php
/**
 * Home page (template-hierarchy `front-page.php`).
 *
 * Section order mirrors Figma 46:304 (Home Page - Desktop):
 *   1. Hero (with quick-jump band as the second row inside the section).
 *   2. Featured Properties — section heading + 3-up property cards + pagination.
 *   3. Testimonials — section heading + 3-up testimonial cards + pagination.
 *   4. FAQ — section heading + 3-up FAQ cards + pagination.
 * The global CTA strip + footer columns render via footer.php.
 *
 * Each section short-circuits when its data is missing so a freshly
 * installed theme renders the chrome cleanly even before content is seeded.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

get_header();

$post_id = (int) get_the_ID();

// Hero data.
$hero_title    = (string) get_post_meta( $post_id, 'hero_title', true );
$hero_body     = (string) get_post_meta( $post_id, 'hero_body', true );
$hero_cta_lbl   = (string) get_post_meta( $post_id, 'hero_cta_label', true );
$hero_cta_url   = (string) get_post_meta( $post_id, 'hero_cta_url', true );
$hero_cta2_lbl  = (string) get_post_meta( $post_id, 'hero_cta_secondary_label', true );
$hero_cta2_url  = (string) get_post_meta( $post_id, 'hero_cta_secondary_url', true );
$hero_stats    = get_post_meta( $post_id, 'hero_stats', true );
$hero_image_id = (int) get_post_thumbnail_id( $post_id );

// Quick-jump band items.
$qjb_items = get_post_meta( $post_id, 'quick_jump_band', true );

// Section titles + bodies. Falls back to the Figma reference copy so a
// freshly seeded install matches the design without requiring editors to
// fill these fields manually.
$fp_title  = (string) get_post_meta( $post_id, 'featured_properties_title', true );
$fp_body   = (string) get_post_meta( $post_id, 'featured_properties_body', true );
$tm_title  = (string) get_post_meta( $post_id, 'testimonials_title', true );
$tm_body   = (string) get_post_meta( $post_id, 'testimonials_body', true );
$faq_title = (string) get_post_meta( $post_id, 'faq_title', true );
$faq_body  = (string) get_post_meta( $post_id, 'faq_body', true );

if ( $fp_body === '' ) {
    $fp_body = __( 'Explore our handpicked selection of featured properties. Each listing offers a glimpse into exceptional homes and investments available through Estatein. Click "View Details" for more information.', 'estatein' );
}
if ( $tm_body === '' ) {
    $tm_body = __( 'Read the success stories and heartfelt testimonials from our valued clients. Discover why they chose Estatein for their real estate needs.', 'estatein' );
}
if ( $faq_body === '' ) {
    $faq_body = __( "Find answers to common questions about Estatein's services, property listings, and the real estate process. We're here to provide clarity and assist you every step of the way.", 'estatein' );
}

// QJB items pass through unchanged — the quick-jump-band template part has
// the same positional-default slug array baked in and applies it only when
// the editor has left both `icon` and `icon_slug` empty. So the Figma icons
// still ship by default, but an editor-uploaded attachment now correctly
// overrides them (the previous version forced `icon = 0` and clobbered any
// upload, defeating the admin icon picker).

// CPT queries. All items are fetched (capped via `posts_per_page` to keep
// the DOM bounded) and the carousel JS slides 3-up windows across them.
$properties_q = new WP_Query( [
    'post_type'      => 'property',
    'posts_per_page' => 12,
    'no_found_rows'  => true,
] );
$testimonials_q = new WP_Query( [
    'post_type'      => 'testimonial',
    'posts_per_page' => 12,
    'no_found_rows'  => true,
] );
$faqs_q = new WP_Query( [
    'post_type'      => 'faq',
    'posts_per_page' => 12,
    'no_found_rows'  => true,
] );

// Counter under each strip reads the number of items the carousel actually
// holds — keeps the JS index and the visible total in sync.
$properties_total   = (int) $properties_q->post_count;
$testimonials_total = (int) $testimonials_q->post_count;
$faqs_total         = (int) $faqs_q->post_count;

/**
 * Render the "[View All …] / counter / prev / next" pagination strip
 * used under each grid.
 *
 * Mobile layout: action CTA on left, [prev] [counter] [next] grouped right.
 * Laptop+ layout: counter on left, [prev] [next] on right (CSS hides the action).
 *
 * The counter element + buttons carry `data-carousel-track-*` attributes so
 * the carousel-track JS module can step the track without depending on
 * DOM order between sections.
 *
 * @param int    $total        Total items in the carousel.
 * @param string $action_label Label for the "View All …" mobile-only CTA.
 * @param string $action_url   URL for the action CTA.
 */
$render_pagination = static function ( int $total, string $action_label = '', string $action_url = '' ): void {
    if ( $total < 1 ) {
        return;
    }
    ?>
    <div class="home-pagination">
        <?php if ( $action_label !== '' && $action_url !== '' ) : ?>
            <a class="home-pagination__action" href="<?php echo esc_url( $action_url ); ?>">
                <?php echo esc_html( $action_label ); ?>
            </a>
        <?php endif; ?>
        <div class="home-pagination__controls">
            <button type="button" class="home-pagination__btn" data-carousel-track-prev aria-label="<?php esc_attr_e( 'Previous', 'estatein' ); ?>"><?php echo estatein_inline_svg( 'arrow-prev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
            <p class="home-pagination__counter">
                <strong data-carousel-track-counter>01</strong>
                <?php /* translators: shown between the counter and the total. */
                esc_html_e( 'of', 'estatein' ); ?>
                <span data-carousel-track-total><?php echo esc_html( (string) $total ); ?></span>
            </p>
            <button type="button" class="home-pagination__btn home-pagination__btn--active" data-carousel-track-next aria-label="<?php esc_attr_e( 'Next', 'estatein' ); ?>"><?php echo estatein_inline_svg( 'arrow-next' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
        </div>
    </div>
    <?php
};
?>

<?php get_template_part( 'templates/parts/hero-featured', null, [
    'title'     => $hero_title !== '' ? $hero_title : get_the_title(),
    'body'      => $hero_body,
    'cta_label'    => $hero_cta_lbl,
    'cta_url'      => $hero_cta_url,
    'cta_2_label'  => $hero_cta2_lbl,
    'cta_2_url'    => $hero_cta2_url,
    'stats'     => is_array( $hero_stats ) ? $hero_stats : [],
    'image_id'  => $hero_image_id,
] ); ?>

<?php
// Quick-jump band — Figma places it directly under the 2-col hero, with a
// 10px outer ring against the page background. Renders full-bleed.
if ( is_array( $qjb_items ) && ! empty( $qjb_items ) ) {
    get_template_part( 'templates/parts/quick-jump-band', null, [ 'items' => $qjb_items ] );
}
?>

<?php if ( $properties_q->have_posts() ) : ?>
    <section class="home-featured" data-carousel-track aria-label="<?php esc_attr_e( 'Featured properties', 'estatein' ); ?>">
        <div class="l-section">
            <?php get_template_part( 'templates/parts/section-heading', null, [
                'title'        => $fp_title !== '' ? $fp_title : __( 'Featured Properties', 'estatein' ),
                'body'         => $fp_body,
                'action_label' => __( 'View All Properties', 'estatein' ),
                'action_url'   => get_post_type_archive_link( 'property' ) ?: home_url( '/properties/' ),
            ] ); ?>

            <div class="home-carousel" data-carousel-track-viewport>
                <div class="home-grid" data-carousel-track-list>
                    <?php
                    while ( $properties_q->have_posts() ) :
                        $properties_q->the_post();
                        get_template_part( 'templates/parts/property-card', null, [ 'post' => get_post() ] );
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>
            </div>

            <?php $render_pagination(
                $properties_total,
                __( 'View All Properties', 'estatein' ),
                get_post_type_archive_link( 'property' ) ?: home_url( '/properties/' )
            ); ?>
        </div>
    </section>
<?php endif; ?>

<?php if ( $testimonials_q->have_posts() ) : ?>
    <section id="testimonials" class="home-testimonials" data-carousel-track aria-label="<?php esc_attr_e( 'Testimonials', 'estatein' ); ?>">
        <div class="l-section">
            <?php get_template_part( 'templates/parts/section-heading', null, [
                'title'        => $tm_title !== '' ? $tm_title : __( 'What Our Clients Say', 'estatein' ),
                'body'         => $tm_body,
                'action_label' => __( 'View All Testimonials', 'estatein' ),
                'action_url'   => '#testimonials',
            ] ); ?>

            <div class="home-carousel" data-carousel-track-viewport>
                <div class="home-grid" data-carousel-track-list>
                    <?php
                    while ( $testimonials_q->have_posts() ) :
                        $testimonials_q->the_post();
                        get_template_part( 'templates/parts/testimonial-card', null, [ 'post' => get_post() ] );
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>
            </div>

            <?php $render_pagination(
                $testimonials_total,
                __( 'View All Testimonials', 'estatein' ),
                '#testimonials'
            ); ?>
        </div>
    </section>
<?php endif; ?>

<?php if ( $faqs_q->have_posts() ) : ?>
    <section id="faq" class="home-faq" data-carousel-track aria-label="<?php esc_attr_e( 'Frequently asked questions', 'estatein' ); ?>">
        <div class="l-section">
            <?php get_template_part( 'templates/parts/section-heading', null, [
                'title'        => $faq_title !== '' ? $faq_title : __( 'Frequently Asked Questions', 'estatein' ),
                'body'         => $faq_body,
                'action_label' => __( "View All FAQ's", 'estatein' ),
                'action_url'   => '#faq',
            ] ); ?>

            <div class="home-carousel" data-carousel-track-viewport>
                <?php
                $faqs = [];
                while ( $faqs_q->have_posts() ) :
                    $faqs_q->the_post();
                    $faqs[] = get_post();
                endwhile;
                wp_reset_postdata();
                get_template_part( 'templates/parts/faq-list', null, [ 'posts' => $faqs ] );
                ?>
            </div>

            <?php $render_pagination(
                $faqs_total,
                __( "View All FAQ's", 'estatein' ),
                '#faq'
            ); ?>
        </div>
    </section>
<?php endif; ?>

<?php get_footer();
