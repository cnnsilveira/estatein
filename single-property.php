<?php
/**
 * Property Detail page — Figma node 102:8754.
 *
 * Layout mirrors the Property Details Page - Desktop reference:
 *   1. Head row — title + location chip + price
 *   2. Gallery — thumbnail strip + 2-up big images + prev/next controls
 *   3. Description card + Key Features and Amenities card (2-col)
 *   4. Inquire About <property> form section (CF7 inquiry-short)
 *   5. Comprehensive Pricing Details — left rail (Listing Price) + stacked
 *      bordered category cards (Additional Fees, Monthly Costs, Total Initial
 *      Costs, Monthly Expenses)
 *   6. Frequently Asked Questions — 3-up FAQ card carousel
 *
 * The data wiring (gallery, features, pricing_breakdown, FAQ WP_Query, CF7
 * inquiry-short) is preserved from the prior implementation — only the
 * markup around it was rewritten for the Figma pass.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$post_id  = (int) get_the_ID();
$price    = (int) get_post_meta( $post_id, 'price', true );
$gallery  = get_post_meta( $post_id, 'gallery', true );
$features = get_post_meta( $post_id, 'features', true );
$pricing  = get_post_meta( $post_id, 'pricing_breakdown', true );
$beds     = (int) get_post_meta( $post_id, 'bedrooms', true );
$baths    = (int) get_post_meta( $post_id, 'bathrooms', true );
$area_raw = get_post_meta( $post_id, 'area_sqft', true );
$area     = $area_raw !== '' ? (int) $area_raw : 0;
$location = estatein_property_location_label( get_post() );

$gallery_ids = is_array( $gallery ) ? array_values( array_filter( array_map( 'absint', $gallery ) ) ) : [];
if ( empty( $gallery_ids ) && get_post_thumbnail_id() ) {
    $gallery_ids = [ get_post_thumbnail_id() ];
}

$faqs_q = new WP_Query( [
    'post_type'      => 'faq',
    'posts_per_page' => 12,
    'no_found_rows'  => true,
] );

/**
 * Render the "01 of N + prev/next" pagination strip used under the FAQ grid.
 * Mirrors the closure in front-page.php — page-specific so kept inline.
 */
$render_pagination = static function ( int $total ): void {
    if ( $total < 1 ) {
        return;
    }
    ?>
    <div class="home-pagination">
        <p class="home-pagination__counter">
            <strong data-carousel-track-counter>01</strong>
            <?php /* translators: shown between the counter and the total. */
            esc_html_e( 'of', 'estatein' ); ?>
            <span data-carousel-track-total><?php echo esc_html( (string) $total ); ?></span>
        </p>
        <div class="home-pagination__controls">
            <button type="button" class="home-pagination__btn" data-carousel-track-prev aria-label="<?php esc_attr_e( 'Previous', 'estatein' ); ?>"><?php echo estatein_inline_svg( 'arrow-prev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
            <button type="button" class="home-pagination__btn home-pagination__btn--active" data-carousel-track-next aria-label="<?php esc_attr_e( 'Next', 'estatein' ); ?>"><?php echo estatein_inline_svg( 'arrow-next' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
        </div>
    </div>
    <?php
};
?>

<article class="property-detail" data-property-id="<?php echo esc_attr( (string) $post_id ); ?>">

    <section class="property-detail__head-section l-section" aria-label="<?php echo esc_attr( get_the_title() ); ?>">
        <header class="property-head">
            <div class="property-head__title-row">
                <h1 class="property-head__title"><?php the_title(); ?></h1>
                <?php if ( $location !== '' ) : ?>
                    <span class="property-head__chip">
                        <span class="property-head__chip-icon" aria-hidden="true"><?php echo estatein_inline_svg( 'filter-location' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <span class="property-head__chip-label"><?php echo esc_html( $location ); ?></span>
                    </span>
                <?php endif; ?>
            </div>
            <?php if ( $price > 0 ) : ?>
                <div class="property-head__price">
                    <p class="property-head__price-label"><?php esc_html_e( 'Price', 'estatein' ); ?></p>
                    <p class="property-head__price-value"><?php echo esc_html( estatein_format_price( $price ) ); ?></p>
                </div>
            <?php endif; ?>
        </header>

        <?php if ( ! empty( $gallery_ids ) ) :
            $gallery_count = count( $gallery_ids );
            // Carousel displays 2 images at a time; pagination steps = N-1
            // when N>=2 (each step shifts by 1 image).
            $dot_count = max( 0, $gallery_count - 1 );
            ?>
            <div class="property-gallery"
                 data-js="property-gallery"
                 data-count="<?php echo esc_attr( (string) $gallery_count ); ?>">

                <?php if ( $gallery_count > 1 ) : ?>
                    <div class="property-gallery__thumbs" data-js-thumbs>
                        <?php foreach ( $gallery_ids as $i => $id ) :
                            $thumb_url = wp_get_attachment_image_url( $id, 'estatein-gallery-thumb' );
                            if ( ! $thumb_url ) {
                                continue;
                            }
                            // First two thumbnails start active (mirrors the
                            // visible main pair on initial render).
                            $thumb_active = ( $i === 0 || $i === 1 );
                            ?>
                            <button type="button"
                                    class="property-gallery__thumb<?php echo $thumb_active ? ' is-active' : ''; ?>"
                                    data-js-thumb
                                    data-index="<?php echo esc_attr( (string) $i ); ?>"
                                    aria-label="<?php /* translators: %d: image index */
                                    printf( esc_attr__( 'View image %d', 'estatein' ), $i + 1 ); ?>">
                                <img src="<?php echo esc_url( $thumb_url ); ?>" alt="" loading="lazy" decoding="async">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="property-gallery__viewport" data-js-viewport>
                    <div class="property-gallery__track" data-js-track>
                        <?php foreach ( $gallery_ids as $i => $id ) :
                            $img = wp_get_attachment_image( $id, 'estatein-hero', false, [
                                'alt'           => get_the_title(),
                                'loading'       => $i < 2 ? 'eager' : 'lazy',
                                'fetchpriority' => $i === 0 ? 'high' : 'auto',
                                'decoding'      => 'async',
                            ] );
                            ?>
                            <div class="property-gallery__slot" data-js-slot data-index="<?php echo esc_attr( (string) $i ); ?>">
                                <?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ( $dot_count > 0 ) : ?>
                    <div class="property-gallery__controls">
                        <button type="button" class="property-gallery__nav" data-js-prev aria-label="<?php esc_attr_e( 'Previous image', 'estatein' ); ?>"><?php echo estatein_inline_svg( 'arrow-prev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
                        <div class="property-gallery__dots" data-js-dots>
                            <?php for ( $i = 0; $i < $dot_count; $i++ ) : ?>
                                <span class="property-gallery__dot<?php echo $i === 0 ? ' is-active' : ''; ?>" data-js-dot data-index="<?php echo esc_attr( (string) $i ); ?>"></span>
                            <?php endfor; ?>
                        </div>
                        <button type="button" class="property-gallery__nav property-gallery__nav--filled" data-js-next aria-label="<?php esc_attr_e( 'Next image', 'estatein' ); ?>"><?php echo estatein_inline_svg( 'arrow-next' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="property-detail__about l-section">
        <div class="property-about">
            <div class="property-about__card">
                <div class="property-about__text">
                    <h2 class="property-about__heading"><?php esc_html_e( 'Description', 'estatein' ); ?></h2>
                    <div class="property-about__body"><?php the_content(); ?></div>
                </div>

                <?php if ( $beds > 0 || $baths > 0 || $area > 0 ) : ?>
                    <ul class="property-about__stats" role="list">
                        <?php if ( $beds > 0 ) : ?>
                            <li class="property-about__stat">
                                <span class="property-about__stat-head">
                                    <span class="property-about__stat-icon" aria-hidden="true"><?php echo estatein_inline_svg( 'bed' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                    <span class="property-about__stat-label"><?php esc_html_e( 'Bedrooms', 'estatein' ); ?></span>
                                </span>
                                <span class="property-about__stat-value"><?php echo esc_html( sprintf( '%02d', $beds ) ); ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if ( $baths > 0 ) : ?>
                            <li class="property-about__stat">
                                <span class="property-about__stat-head">
                                    <span class="property-about__stat-icon" aria-hidden="true"><?php echo estatein_inline_svg( 'bath' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                    <span class="property-about__stat-label"><?php esc_html_e( 'Bathrooms', 'estatein' ); ?></span>
                                </span>
                                <span class="property-about__stat-value"><?php echo esc_html( sprintf( '%02d', $baths ) ); ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if ( $area > 0 ) : ?>
                            <li class="property-about__stat">
                                <span class="property-about__stat-head">
                                    <span class="property-about__stat-icon" aria-hidden="true"><?php echo estatein_inline_svg( 'villa' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                    <span class="property-about__stat-label"><?php esc_html_e( 'Area', 'estatein' ); ?></span>
                                </span>
                                <span class="property-about__stat-value"><?php
                                /* translators: %s: square-feet value */
                                printf( esc_html__( '%s Square Feet', 'estatein' ), esc_html( number_format_i18n( $area ) ) );
                                ?></span>
                            </li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <?php if ( is_array( $features ) && ! empty( $features ) ) : ?>
                <div class="property-about__card property-about__card--features">
                    <h2 class="property-about__heading"><?php esc_html_e( 'Key Features and Amenities', 'estatein' ); ?></h2>
                    <ul class="property-features" role="list">
                        <?php foreach ( $features as $feature ) :
                            $label = (string) $feature;
                            if ( $label === '' ) {
                                continue;
                            }
                            ?>
                            <li class="property-features__item">
                                <span class="property-features__icon" aria-hidden="true"><?php echo estatein_inline_svg( 'client-category' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                                <span class="property-features__label"><?php echo esc_html( $label ); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php
    // Inquire section — suppressed entirely when the CF7 form isn't seeded
    // (see estatein_render_cf7_form() for why a bare shortcode embed would
    // leak a visible error paragraph).
    $inquiry_form = estatein_render_cf7_form( 'inquiry-short', __( 'Short Inquiry', 'estatein' ) );

    if ( $inquiry_form !== '' ) :
        // Inject the "Selected Property" display block at the slot marker
        // baked into the CF7 form body (see inc/cf7-forms.php). The hidden
        // property-id / property-title inputs already carry the data;
        // this row is purely visual.
        ob_start();
        ?>
        <div class="field field--selected-property">
            <span class="field__label"><?php esc_html_e( 'Selected Property', 'estatein' ); ?></span>
            <div class="field__display">
                <span class="field__display-text"><?php
                    $display = get_the_title();
                    if ( $location !== '' ) {
                        $display .= ', ' . $location;
                    }
                    echo esc_html( $display );
                ?></span>
                <span class="field__display-icon" aria-hidden="true"><?php echo estatein_inline_svg( 'filter-location' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
            </div>
        </div>
        <?php
        $selected_property_block = (string) ob_get_clean();
        $inquiry_form = str_replace( '<!-- selected-property-slot -->', $selected_property_block, $inquiry_form );
        ?>
        <section class="property-detail__inquire l-section" aria-label="<?php /* translators: %s: property title */
        printf( esc_attr__( 'Inquire about %s', 'estatein' ), esc_attr( get_the_title() ) ); ?>"
                 data-property-id="<?php echo esc_attr( (string) $post_id ); ?>"
                 data-property-title="<?php echo esc_attr( get_the_title() ); ?>">
            <div class="property-inquire">
                <div class="property-inquire__copy">
                    <span class="section-heading__sparkle" aria-hidden="true">
                        <?php
                        $sparkle_uid = wp_unique_id( 'sparkle-inquire-' );
                        $sparkle_sizes = [ 'lg', 'md', 'sm' ];
                        foreach ( $sparkle_sizes as $size ) :
                            $mid = $sparkle_uid . '-' . $size;
                            ?>
                            <svg class="section-heading__sparkle-star section-heading__sparkle-star--<?php echo esc_attr( $size ); ?>" viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg">
                                <mask id="<?php echo esc_attr( $mid ); ?>">
                                    <rect width="30" height="30" fill="white"/>
                                    <circle cx="0" cy="0" r="15" fill="black"/>
                                    <circle cx="30" cy="0" r="15" fill="black"/>
                                    <circle cx="0" cy="30" r="15" fill="black"/>
                                    <circle cx="30" cy="30" r="15" fill="black"/>
                                </mask>
                                <circle cx="15" cy="15" r="15" fill="currentColor" mask="url(#<?php echo esc_attr( $mid ); ?>)"/>
                            </svg>
                        <?php endforeach; ?>
                    </span>
                    <h2 class="property-inquire__title"><?php
                    /* translators: %s: property title */
                    printf( esc_html__( 'Inquire About %s', 'estatein' ), esc_html( get_the_title() ) );
                    ?></h2>
                    <p class="property-inquire__body"><?php esc_html_e( 'Interested in this property? Fill out the form below, and our real estate experts will get back to you with more details, including scheduling a viewing and answering any questions you may have.', 'estatein' ); ?></p>
                </div>
                <div class="property-inquire__form">
                    <?php echo $inquiry_form; // Output of CF7 do_shortcode + str_replace is already kses-filtered. ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( is_array( $pricing ) && ! empty( $pricing ) ) : ?>
        <section class="property-detail__pricing l-section">
            <?php get_template_part( 'templates/parts/section-heading', null, [
                'title' => __( 'Comprehensive Pricing Details', 'estatein' ),
                'body'  => __( 'At Estatein, transparency is key. We want you to have a clear understanding of all costs associated with your property investment. Below, we break down the pricing for this property to help you make an informed decision.', 'estatein' ),
            ] ); ?>

            <div class="property-pricing">
                <div class="property-pricing__note">
                    <p class="property-pricing__note-label"><?php esc_html_e( 'Note', 'estatein' ); ?></p>
                    <span class="property-pricing__note-rule" aria-hidden="true"></span>
                    <p class="property-pricing__note-body"><?php esc_html_e( 'The figures provided above are estimates and may vary depending on the property, location, and individual circumstances.', 'estatein' ); ?></p>
                </div>

                <div class="property-pricing__layout">
                    <div class="property-pricing__rail">
                        <p class="property-pricing__rail-label"><?php esc_html_e( 'Listing Price', 'estatein' ); ?></p>
                        <p class="property-pricing__rail-value"><?php echo esc_html( estatein_format_price( $price ) ); ?></p>
                    </div>

                    <div class="property-pricing__cards">
                        <?php
                        $category_labels = [
                            'additional_fees'  => __( 'Additional Fees', 'estatein' ),
                            'monthly_costs'    => __( 'Monthly Costs', 'estatein' ),
                            'total_loan'       => __( 'Total Initial Costs', 'estatein' ),
                            'monthly_expenses' => __( 'Monthly Expenses', 'estatein' ),
                        ];

                        foreach ( $category_labels as $key => $label ) :
                            $rows = $pricing[ $key ] ?? [];
                            if ( empty( $rows ) || ! is_array( $rows ) ) {
                                continue;
                            }
                            ?>
                            <article class="pricing-card">
                                <header class="pricing-card__head">
                                    <h3 class="pricing-card__title"><?php echo esc_html( $label ); ?></h3>
                                    <a class="pricing-card__more" href="#"><?php esc_html_e( 'Learn More', 'estatein' ); ?></a>
                                </header>
                                <?php
                                // Pair items 2-up where possible — odd-trailing items render full-width.
                                $rows = array_values( array_filter( $rows, 'is_array' ) );
                                $count = count( $rows );
                                for ( $i = 0; $i < $count; $i += 2 ) :
                                    $left  = $rows[ $i ];
                                    $right = $rows[ $i + 1 ] ?? null;
                                    ?>
                                    <div class="pricing-card__rule" aria-hidden="true"></div>
                                    <div class="pricing-card__row<?php echo $right === null ? ' pricing-card__row--solo' : ''; ?>">
                                        <?php
                                        $cells = $right === null ? [ $left ] : [ $left, $right ];
                                        foreach ( $cells as $cell_index => $cell ) :
                                            $cell_label = (string) ( $cell['label']       ?? '' );
                                            $amount     = isset( $cell['amount'] ) ? (int) $cell['amount'] : 0;
                                            $amount_raw = (string) ( $cell['amount_text']  ?? '' );
                                            $desc       = (string) ( $cell['description'] ?? '' );
                                            if ( $cell_label === '' ) {
                                                continue;
                                            }
                                            $value = $amount > 0
                                                ? estatein_format_price( $amount )
                                                : ( $amount_raw !== '' ? $amount_raw : __( 'Varies', 'estatein' ) );
                                            ?>
                                            <div class="pricing-card__cell">
                                                <p class="pricing-card__label"><?php echo esc_html( $cell_label ); ?></p>
                                                <div class="pricing-card__value-row">
                                                    <p class="pricing-card__amount"><?php echo esc_html( $value ); ?></p>
                                                    <?php if ( $desc !== '' ) : ?>
                                                        <span class="pricing-card__chip"><?php echo esc_html( $desc ); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <?php if ( $cell_index === 0 && $right !== null ) : ?>
                                                <span class="pricing-card__divider" aria-hidden="true"></span>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endfor; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( $faqs_q->have_posts() ) :
        $faqs = [];
        while ( $faqs_q->have_posts() ) : $faqs_q->the_post(); $faqs[] = get_post(); endwhile;
        wp_reset_postdata();
        $faqs_total = count( $faqs );
        ?>
        <section id="faq" class="property-detail__faq l-section" data-carousel-track aria-label="<?php esc_attr_e( 'Frequently asked questions', 'estatein' ); ?>">
            <?php get_template_part( 'templates/parts/section-heading', null, [
                'title'        => __( 'Frequently Asked Questions', 'estatein' ),
                'body'         => __( "Find answers to common questions about Estatein's services, property listings, and the real estate process. We're here to provide clarity and assist you every step of the way.", 'estatein' ),
                'action_label' => __( "View All FAQ's", 'estatein' ),
                'action_url'   => '#faq',
            ] ); ?>

            <div class="home-carousel" data-carousel-track-viewport>
                <?php get_template_part( 'templates/parts/faq-list', null, [ 'posts' => $faqs ] ); ?>
            </div>

            <?php $render_pagination( $faqs_total ); ?>
        </section>
    <?php endif; ?>

</article>

<?php get_footer();
