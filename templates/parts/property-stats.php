<?php
/**
 * Property stats — chip-pill row used on the property card and a
 * larger grid on the single-property page.
 *
 * Each chip renders as a bordered pill (#1A1A1A bg, #262626 border,
 * 28px radius, icon + label) per Figma 87:1238. Empty values render no
 * chip so cards with partial data don't sprout blank pills.
 *
 * @package Estatein
 * @since   0.1.0
 *
 * @var array $args {
 *     @type WP_Post $post   Property post object.
 *     @type string  $layout `card` (default) or `detail`.
 * }
 */

defined( 'ABSPATH' ) || exit;

$post   = $args['post']   ?? null;
$layout = (string) ( $args['layout'] ?? 'card' );
if ( ! $post instanceof WP_Post ) {
    return;
}

$beds  = (int) get_post_meta( $post->ID, 'bedrooms',   true );
$baths = (int) get_post_meta( $post->ID, 'bathrooms',  true );
$area  = (int) get_post_meta( $post->ID, 'area_sqft',  true );
$year  = (int) get_post_meta( $post->ID, 'build_year', true );

$type_terms = get_the_terms( $post, 'property_type' );
$type_label = ( is_array( $type_terms ) && ! empty( $type_terms ) ) ? $type_terms[0]->name : '';

/**
 * One chip — `<span>` pill with optional icon + label.
 *
 * @param string $icon  Icon basename for `estatein_inline_svg()`.
 * @param string $value Display value (already formatted).
 * @return string HTML, or empty string when value is empty.
 */
$chip = static function ( string $icon, string $value ): string {
    if ( $value === '' ) {
        return '';
    }
    $html  = '<span class="property-chip">';
    $html .= '<span class="property-chip__icon" aria-hidden="true">' . estatein_inline_svg( $icon ) . '</span>';
    $html .= '<span class="property-chip__label">' . esc_html( $value ) . '</span>';
    $html .= '</span>';
    return $html;
};
?>
<div class="property-stats property-stats--<?php echo esc_attr( $layout ); ?>">
    <?php
    /* translators: %d: number of bedrooms */
    echo $chip( 'bed',  $beds  ? sprintf( __( '%d-Bedroom', 'estatein' ),  $beds  ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    /* translators: %d: number of bathrooms */
    echo $chip( 'bath', $baths ? sprintf( __( '%d-Bathroom', 'estatein' ), $baths ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo $chip( 'villa', $type_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

    if ( $layout === 'detail' ) {
        /* translators: %s: area in square feet */
        echo $chip( 'bed',  $area ? sprintf( __( '%s sqft', 'estatein' ), number_format( $area ) ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        /* translators: %d: build year */
        echo $chip( 'bed',  $year ? sprintf( __( 'Built %d', 'estatein' ), $year ) : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
    ?>
</div>
