<?php
/**
 * Small utility functions used across the theme.
 *
 * Pairs with `inc/template-tags.php` — template-tags hold pieces of
 * rendered markup (price, stars, SVGs), helpers hold thin accessors
 * over WordPress storage (post meta, theme mods) and one shared
 * markup cell that didn't earn a template-tag name.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders a single property meta cell: icon + value + (optional) label.
 *
 * Used by `templates/parts/property-stats.php` (Stage 13.4) but defined
 * here so any future surface (single-property hero, card variants) can
 * reuse the same markup shape.
 *
 * Returns an empty string when `$value` is `''` or `'0'` so callers can
 * pass post-meta values straight through — an unset bedroom count
 * shouldn't render an empty cell.
 *
 * @since 0.1.0
 *
 * @param string $icon  Icon basename for `estatein_inline_svg()`.
 * @param string $value Display value (already a string — caller formats numerics).
 * @param string $label Optional secondary label rendered after the value.
 * @return string HTML markup, or empty string when `$value` is empty/zero.
 */
function estatein_property_stat_cell( string $icon, string $value, string $label = '' ): string {
    if ( $value === '' || $value === '0' ) {
        return '';
    }
    $html  = '<span class="property-stats__cell">';
    $html .= '<span class="property-stats__icon" aria-hidden="true">' . estatein_inline_svg( $icon ) . '</span>';
    $html .= '<span class="property-stats__value">' . esc_html( $value ) . '</span>';
    if ( $label !== '' ) {
        $html .= '<span class="property-stats__label">' . esc_html( $label ) . '</span>';
    }
    $html .= '</span>';
    return $html;
}

/**
 * Returns the current post's PageMeta value, with a typed default.
 *
 * Thin wrapper over `get_post_meta` that:
 *   - resolves `get_the_ID()` for the caller (templates rarely have the ID),
 *   - bails to `$default` when no post is in scope (e.g. archive pages
 *     mistakenly calling this helper), and
 *   - treats an empty string or `false` (no row) as "missing" and returns
 *     the default — so a blank text field acts the same as an absent one.
 *
 * @since 0.1.0
 *
 * @param string $key     Meta key (no prefix — pass `hero_eyebrow`, not `estatein_pm[hero_eyebrow]`).
 * @param mixed  $default Value to return when the meta is missing/blank.
 * @return mixed Meta value, or `$default`.
 */
function estatein_page_meta( string $key, $default = '' ) {
    $id = (int) get_the_ID();
    if ( ! $id ) {
        return $default;
    }
    $val = get_post_meta( $id, $key, true );
    return ( $val === '' || $val === false ) ? $default : $val;
}

/**
 * Returns a Customizer theme_mod with a typed default.
 *
 * Trivial pass-through over `get_theme_mod`, but having every template
 * route through `estatein_mod()` makes it easy to grep for every theme-mod
 * lookup in one query — useful when auditing what the Customizer surfaces
 * actually drive.
 *
 * @since 0.1.0
 *
 * @param string $key     Theme-mod key.
 * @param mixed  $default Default returned when the mod is unset.
 * @return mixed Theme mod value, or `$default`.
 */
function estatein_mod( string $key, $default = '' ) {
    return get_theme_mod( $key, $default );
}
