<?php
/**
 * Property archive filter bar — 5 pill-style dropdowns inside a wrapper.
 *
 * Method=GET form so the selections serialise to the URL — bookmarkable,
 * shareable, read back by `Theme::maybe_apply_property_filters()` via
 * `$_GET`. Each pill stacks a leading icon, a vertical divider, the
 * native `<select>` (transparent, overlaid by a chevron chip on the
 * right) — markup matches Figma node 97:8314.
 *
 * Param contract (kept in sync with maybe_apply_property_filters):
 *   - location → property_location taxonomy term slug
 *   - type     → property_type taxonomy term slug
 *   - price    → "min-max" bucket against `price` meta
 *   - size     → "min-max" bucket against `area_sqft` meta
 *   - year     → "min-max" bucket against `build_year` meta
 *
 * The free-text `search` field lives in `templates/parts/property-search.php`
 * (rendered above this bar in the archive template) since Figma anchors
 * the search input to the hero rather than to the filter pill row.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

$locations = get_terms( [ 'taxonomy' => 'property_location', 'hide_empty' => false ] );
$types     = get_terms( [ 'taxonomy' => 'property_type',     'hide_empty' => false ] );
$prices    = estatein_pricing_filter_options();
$sizes     = estatein_size_filter_options();
$years     = estatein_year_filter_options();

$current = [
    'location' => isset( $_GET['location'] ) ? sanitize_title( wp_unslash( $_GET['location'] ) )      : '',
    'type'     => isset( $_GET['type'] )     ? sanitize_title( wp_unslash( $_GET['type'] ) )          : '',
    'price'    => isset( $_GET['price'] )    ? sanitize_text_field( wp_unslash( $_GET['price'] ) )    : '',
    'size'     => isset( $_GET['size'] )     ? sanitize_text_field( wp_unslash( $_GET['size'] ) )     : '',
    'year'     => isset( $_GET['year'] )     ? sanitize_text_field( wp_unslash( $_GET['year'] ) )     : '',
];

// Pass-through the existing search term so a filter change preserves
// the user's free-text query.
$search_value = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';

$chevron = estatein_inline_svg( 'icon-chevron-down' );

/**
 * Render one filter pill — leading icon + divider + native select + chevron chip.
 *
 * Defined as a closure so the markup stays consistent across the 5
 * pills without inviting a dedicated template part for a layout that
 * lives on exactly one page.
 *
 * @param string                $name    Form field name.
 * @param string                $icon    Icon slug under `assets/img/icons/`.
 * @param string                $label   Visually-hidden + first-option fallback.
 * @param array<string, string> $options Map of value => option label.
 * @param string                $current Currently-selected value.
 * @param string                $chevron Pre-rendered chevron-down SVG.
 */
$render_pill = static function ( string $name, string $icon, string $label, array $options, string $current, string $chevron ) {
    $icon_svg = estatein_inline_svg( $icon );
    $is_empty = ( $current === '' );
    ?>
    <label class="archive-filter__field">
        <span class="screen-reader-text"><?php echo esc_html( $label ); ?></span>
        <span class="archive-filter__inner">
            <?php if ( $icon_svg !== '' ) : ?>
                <span class="archive-filter__icon" aria-hidden="true"><?php echo $icon_svg; // already kses-sanitized in helper. ?></span>
            <?php endif; ?>
            <span class="archive-filter__divider" aria-hidden="true"></span>
            <select name="<?php echo esc_attr( $name ); ?>" class="archive-filter__select" data-empty="<?php echo esc_attr( $is_empty ? 'true' : 'false' ); ?>" onchange="this.form.submit()">
                <option value=""><?php echo esc_html( $label ); ?></option>
                <?php foreach ( $options as $value => $option_label ) : ?>
                    <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $option_label ); ?></option>
                <?php endforeach; ?>
            </select>
        </span>
        <?php if ( $chevron !== '' ) : ?>
            <span class="archive-filter__chev" aria-hidden="true"><?php echo $chevron; ?></span>
        <?php endif; ?>
    </label>
    <?php
};

// Build option maps for the taxonomy pills — value => term name.
$location_opts = [];
if ( ! is_wp_error( $locations ) ) {
    foreach ( $locations as $term ) {
        $location_opts[ $term->slug ] = $term->name;
    }
}
$type_opts = [];
if ( ! is_wp_error( $types ) ) {
    foreach ( $types as $term ) {
        $type_opts[ $term->slug ] = $term->name;
    }
}
?>
<form class="archive-filter" method="get" action="<?php echo esc_url( get_post_type_archive_link( 'property' ) ); ?>">
    <?php if ( $search_value !== '' ) : ?>
        <input type="hidden" name="search" value="<?php echo esc_attr( $search_value ); ?>">
    <?php endif; ?>

    <?php
    $render_pill( 'location', 'filter-location',       __( 'Location',       'estatein' ), $location_opts, $current['location'], $chevron );
    $render_pill( 'type',     'filter-property-type',  __( 'Property Type',  'estatein' ), $type_opts,     $current['type'],     $chevron );
    $render_pill( 'price',    'filter-pricing',        __( 'Pricing Range',  'estatein' ), $prices,        $current['price'],    $chevron );
    $render_pill( 'size',     'filter-size',           __( 'Property Size',  'estatein' ), $sizes,         $current['size'],     $chevron );
    $render_pill( 'year',     'filter-year',           __( 'Build Year',     'estatein' ), $years,         $current['year'],     $chevron );
    ?>
</form>
