<?php
/**
 * Properties archive — Figma reference: file UIwuMysrVwbhO6Qz2XKbLT,
 * desktop frame 97:7288.
 *
 * Page composition (top → bottom):
 *  1. Full-bleed hero with title + body + overlapping search bar + 5-pill
 *     filter row. Search uses `?search=` (free text); filters use
 *     `?location=&type=&price=&size=&year=` and round-trip through
 *     `Theme::maybe_apply_property_filters()` via `pre_get_posts`.
 *  2. "Discover a World of Possibilities" — section heading + 3-up
 *     property card grid (archive variant) + pagination strip.
 *  3. "Let's Make It Happen" — section heading + CF7 long-inquiry form
 *     wrapped in the Figma's bordered box. Section is suppressed entirely
 *     when the form is absent (Stage 14 pattern).
 *
 * All editor-facing copy is Customizer-overridable; defaults match Figma.
 *
 * @package Estatein
 */

get_header();

$hero_title     = (string) estatein_mod( 'estatein_archive_hero_title', __( 'Find Your Dream Property', 'estatein' ) );
$hero_body      = (string) estatein_mod(
    'estatein_archive_hero_body',
    __( 'Welcome to Estatein, where your dream property awaits in every corner of our beautiful world. Explore our curated selection of properties, each offering a unique story and a chance to redefine your life. With categories to suit every dreamer, your journey', 'estatein' )
);
$discover_title = (string) estatein_mod( 'estatein_archive_discover_title', __( 'Discover a World of Possibilities', 'estatein' ) );
$discover_body  = (string) estatein_mod(
    'estatein_archive_discover_body',
    __( 'Our portfolio of properties is as diverse as your dreams. Explore the following categories to find the perfect property that resonates with your vision of home', 'estatein' )
);
$form_title     = (string) estatein_mod( 'estatein_archive_form_title', __( "Let's Make it Happen", 'estatein' ) );
$form_body      = (string) estatein_mod(
    'estatein_archive_form_body',
    __( "Ready to take the first step toward your dream property? Fill out the form below, and our real estate wizards will work their magic to find your perfect match. Don't wait; let's embark on this exciting journey together.", 'estatein' )
);

$search_value = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
?>

<section class="archive-hero" aria-label="<?php esc_attr_e( 'Property search', 'estatein' ); ?>">
    <div class="archive-hero__copy">
        <h1 class="archive-hero__title"><?php echo esc_html( $hero_title ); ?></h1>
        <?php if ( $hero_body !== '' ) : ?>
            <p class="archive-hero__body"><?php echo esc_html( $hero_body ); ?></p>
        <?php endif; ?>
    </div>

    <div class="archive-hero__controls">
        <form class="archive-search" method="get" action="<?php echo esc_url( get_post_type_archive_link( 'property' ) ); ?>">
            <div class="archive-search__form">
                <input
                    type="search"
                    name="search"
                    class="archive-search__input"
                    value="<?php echo esc_attr( $search_value ); ?>"
                    placeholder="<?php esc_attr_e( 'Search For A Property', 'estatein' ); ?>"
                    aria-label="<?php esc_attr_e( 'Search for a Property', 'estatein' ); ?>"
                >
                <button type="submit" class="archive-search__submit">
                    <span class="archive-search__submit-icon" aria-hidden="true"><?php echo estatein_inline_svg( 'icon-search' ); ?></span>
                    <span><?php esc_html_e( 'Find Property', 'estatein' ); ?></span>
                </button>
            </div>
        </form>

        <?php get_template_part( 'templates/parts/property-filter-bar' ); ?>
    </div>
</section>

<section class="archive-discover l-section">
    <?php
    get_template_part( 'templates/parts/section-heading', null, [
        'title' => $discover_title,
        'body'  => $discover_body,
    ] );
    ?>

    <?php if ( have_posts() ) : ?>
        <div class="archive-grid">
            <?php while ( have_posts() ) : the_post();
                get_template_part( 'templates/parts/property-card', null, [
                    'post'    => get_post(),
                    'variant' => 'archive',
                ] );
            endwhile; ?>
        </div>

        <?php
        global $wp_query;
        $total = (int) $wp_query->found_posts;
        $per   = (int) $wp_query->get( 'posts_per_page' );
        $page  = max( 1, (int) get_query_var( 'paged' ) );
        $shown = $per > 0 ? min( $page * $per, $total ) : $total;
        ?>
        <nav class="archive-pagination" aria-label="<?php esc_attr_e( 'Pagination', 'estatein' ); ?>">
            <span class="archive-pagination__count">
                <strong><?php echo esc_html( sprintf( '%02d', $shown ) ); ?></strong>
                <?php
                /* translators: %d: total matching properties */
                printf( ' ' . esc_html__( 'of %02d', 'estatein' ), $total );
                ?>
            </span>
            <div class="archive-pagination__nav">
                <?php
                // paginate_links() output is core-generated with no user-
                // supplied data; running it through wp_kses_post strips the
                // `aria-current="page"` marker on the active item (a11y
                // regression). Direct echo is the right call.
                $links = paginate_links( [
                    'prev_text' => esc_html__( 'Previous', 'estatein' ),
                    'next_text' => esc_html__( 'Next', 'estatein' ),
                    'type'      => 'list',
                ] );
                if ( $links ) {
                    echo $links;
                }
                ?>
            </div>
        </nav>
    <?php else : ?>
        <p class="archive-empty"><?php esc_html_e( 'No properties match your filters. Try widening the search.', 'estatein' ); ?></p>
    <?php endif; ?>
</section>

<?php
// Same CF7 missing-form pattern as Stage 14 — suppress the section
// entirely when the long-inquiry form isn't seeded.
$inquiry_form = estatein_render_cf7_form( 'inquiry-long', __( 'Long Inquiry', 'estatein' ) );
if ( $inquiry_form !== '' ) :
    ?>
    <section class="archive-form-section l-section">
        <?php
        get_template_part( 'templates/parts/section-heading', null, [
            'title' => $form_title,
            'body'  => $form_body,
        ] );
        ?>
        <div class="archive-form">
            <?php echo $inquiry_form; // CF7 do_shortcode output is already filtered. ?>
        </div>
    </section>
<?php endif; ?>

<?php get_footer();
