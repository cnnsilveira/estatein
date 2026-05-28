<?php
/**
 * Procedural template helpers called from .php templates.
 *
 * Functions are prefixed with `estatein_` to namespace them within
 * WordPress's global function scope. Loaded by `functions.php` after
 * Composer autoload, before `Theme::init()` fires.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Formats an integer price as `$1,250,000`.
 *
 * Returns an empty string for non-positive prices so templates can use
 * `if ( $formatted = estatein_format_price( $p ) )` as a render gate.
 *
 * @since 0.1.0
 *
 * @param int $price Price in whole dollars.
 * @return string Formatted price with leading `$`, or empty string.
 */
function estatein_format_price( int $price ): string {
    if ( $price <= 0 ) {
        return '';
    }
    return '$' . number_format( $price );
}

/**
 * Renders a star rating row as inline SVG.
 *
 * Wrapper carries the human-readable aria-label; individual stars are
 * `aria-hidden` so assistive tech announces the rating once, not N times.
 * Rating is clamped to `[0, $max]` so out-of-range data can't break layout.
 *
 * @since 0.1.0
 *
 * @param int $rating Number of filled stars.
 * @param int $max    Total stars to render (default 5).
 * @return string Inline SVG markup wrapped in a `<span class="stars">`.
 */
function estatein_render_stars( int $rating, int $max = 5 ): string {
    $rating = max( 0, min( $max, $rating ) );
    $label  = sprintf(
        /* translators: 1: rating, 2: max stars */
        _x( '%1$d out of %2$d stars', 'star rating', 'estatein' ),
        $rating,
        $max
    );

    $star_filled = estatein_inline_svg( 'star-filled' );

    $html = sprintf( '<span class="stars" role="img" aria-label="%s">', esc_attr( $label ) );
    for ( $i = 1; $i <= $max; $i++ ) {
        $html .= '<span class="stars__star" aria-hidden="true">' . ( $i <= $rating ? $star_filled : '' ) . '</span>';
    }
    $html .= '</span>';

    return $html;
}

/**
 * Returns the price-bucket options for the Properties archive filter
 * and the CF7 `[estatein_price_bucket]` form-tag.
 *
 * Keys are `min-max` (inclusive of min, exclusive of upper bracket — see
 * Stage 17 `pre_get_posts` consumer); values are translatable labels.
 *
 * @since 0.1.0
 *
 * @return array<string, string> map of `min-max` => label.
 */
function estatein_pricing_filter_options(): array {
    return [
        '0-500000'         => __( 'Under $500k', 'estatein' ),
        '500000-1000000'   => __( '$500k – $1M', 'estatein' ),
        '1000000-2000000'  => __( '$1M – $2M', 'estatein' ),
        '2000000-5000000'  => __( '$2M – $5M', 'estatein' ),
        '5000000-99999999' => __( '$5M+', 'estatein' ),
    ];
}

/**
 * Returns the size (square-footage) bucket options for the archive filter.
 *
 * @since 0.1.0
 *
 * @return array<string, string> map of `min-max` => label.
 */
function estatein_size_filter_options(): array {
    return [
        '0-1000'     => __( 'Under 1,000 sq ft', 'estatein' ),
        '1000-2000'  => __( '1,000 – 2,000 sq ft', 'estatein' ),
        '2000-4000'  => __( '2,000 – 4,000 sq ft', 'estatein' ),
        '4000-99999' => __( '4,000+ sq ft', 'estatein' ),
    ];
}

/**
 * Returns the build-year bucket options for the archive filter.
 *
 * @since 0.1.0
 *
 * @return array<string, string> map of `min-max` => label.
 */
function estatein_year_filter_options(): array {
    return [
        '2020-2100' => __( '2020 or newer', 'estatein' ),
        '2010-2019' => __( '2010 – 2019', 'estatein' ),
        '2000-2009' => __( '2000 – 2009', 'estatein' ),
        '0-1999'    => __( 'Before 2000', 'estatein' ),
    ];
}

/**
 * Inlines an SVG icon from `assets/img/icons/<name>.svg`.
 *
 * The file contents are passed through `wp_kses` with an SVG-shaped
 * allowlist — defensive even though the file lives under our control,
 * so a future contributor who drops a third-party SVG with `<script>` or
 * `<foreignObject>` tags can't smuggle anything onto the rendered page.
 *
 * `$name` is matched against `^[a-z0-9][a-z0-9-]*$` — anything else
 * (uppercase, underscores, dots, slashes, accented chars) returns ''.
 * This is deliberately stricter than `sanitize_file_name` which silently
 * rewrites: `_under` → `under`, `café` → `cafe`, `icon.with.dots` →
 * `icon.with_.dots`. Reject-rather-than-rewrite means a typo in a
 * template surfaces as an empty render that's easy to grep for, not
 * as a successful lookup of the wrong file.
 *
 * Cached per-request in a static array keyed by `$name` so repeat lookups
 * (e.g. star + bed + bath icons on every property card) cost one
 * disk read per icon per request. Misses are cached too.
 *
 * Returns an empty string when the icon is missing/invalid so the caller
 * can echo the result directly without a `file_exists` guard.
 *
 * @since 0.1.0
 *
 * @param string $name Icon basename (lowercase ASCII, hyphens allowed), without `.svg`.
 * @return string Sanitised inline SVG markup, or empty string.
 */
function estatein_inline_svg( string $name ): string {
    static $cache = [];
    if ( isset( $cache[ $name ] ) ) {
        return $cache[ $name ];
    }

    if ( ! preg_match( '/^[a-z0-9][a-z0-9-]*$/', $name ) ) {
        $cache[ $name ] = '';
        return $cache[ $name ];
    }

    $path = get_stylesheet_directory() . '/assets/img/icons/' . $name . '.svg';
    if ( ! file_exists( $path ) ) {
        $cache[ $name ] = '';
        return $cache[ $name ];
    }

    $svg = (string) file_get_contents( $path );

    // <title>/<desc> a11y tags get stripped by wp_kses, but kses keeps the
    // inner text content — which then renders as a stray text node inside
    // the icon. Strip the whole element first so labels don't leak.
    $svg = (string) preg_replace( '#<(title|desc)\b[^>]*>.*?</\1>#is', '', $svg );

    $cache[ $name ] = wp_kses(
        $svg,
        [
            // Container.
            'svg'            => [
                'xmlns'        => true,
                'xmlns:xlink'  => true,
                'viewbox'      => true,
                'width'        => true,
                'height'       => true,
                'fill'             => true,
                'stroke'           => true,
                'stroke-width'     => true,
                'stroke-linecap'   => true,
                'stroke-linejoin'  => true,
                'aria-hidden'      => true,
                'role'             => true,
                'class'            => true,
            ],
            // Grouping + sprites.
            'g'              => [ 'fill' => true, 'stroke' => true, 'transform' => true, 'opacity' => true, 'id' => true, 'class' => true, 'clip-path' => true ],
            'defs'           => [],
            'symbol'         => [ 'id' => true, 'viewbox' => true ],
            'use'            => [ 'href' => true, 'xlink:href' => true, 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'fill' => true ],
            'clippath'       => [ 'id' => true ],
            'mask'           => [ 'id' => true ],
            'pattern'        => [ 'id' => true, 'width' => true, 'height' => true, 'patternunits' => true ],
            // Gradients.
            'lineargradient' => [ 'id' => true, 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'gradientunits' => true, 'gradienttransform' => true ],
            'radialgradient' => [ 'id' => true, 'cx' => true, 'cy' => true, 'r' => true, 'fx' => true, 'fy' => true, 'gradientunits' => true ],
            'stop'           => [ 'offset' => true, 'stop-color' => true, 'stop-opacity' => true ],
            // Shapes.
            'path'           => [
                'd'                => true,
                'fill'             => true,
                'fill-rule'        => true,
                'clip-rule'        => true,
                'stroke'           => true,
                'stroke-width'     => true,
                'stroke-linecap'   => true,
                'stroke-linejoin'  => true,
                'stroke-miterlimit' => true,
                'opacity'          => true,
            ],
            'circle'         => [ 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ],
            'ellipse'        => [ 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true ],
            'rect'           => [ 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true ],
            'line'           => [ 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'stroke' => true, 'stroke-width' => true ],
            'polyline'       => [ 'points' => true, 'stroke' => true, 'fill' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true ],
            'polygon'        => [ 'points' => true, 'stroke' => true, 'fill' => true ],
        ]
    );

    return $cache[ $name ];
}

/**
 * Builds a URL that preserves the current `?` query string and
 * overrides the given params.
 *
 * Pass `null` as a value to remove a param. Used by the property archive
 * to build filter/pagination links that don't drop the other active
 * filters. Values are `rawurlencode`d so consumers can pass raw user
 * input (e.g. taxonomy term slugs with spaces).
 *
 * @since 0.1.0
 *
 * @param array<string, scalar|null> $params Key/value overrides; null removes.
 * @return string URL with the merged query string.
 */
function estatein_paged_url_with( array $params ): string {
    $current = add_query_arg( null, null );
    foreach ( $params as $key => $value ) {
        if ( $value === null ) {
            $current = remove_query_arg( $key, $current );
        } else {
            $current = add_query_arg( [ $key => rawurlencode( (string) $value ) ], $current );
        }
    }
    return $current;
}

/**
 * Returns a property's display location label.
 *
 * Resolution order:
 *   1. `location_label` post meta (free-text override from PropertyMeta).
 *   2. The first assigned `property_location` taxonomy term name.
 *   3. Empty string.
 *
 * The meta override exists so editors can write copy like
 * "Brooklyn, NY" without having to first create a matching taxonomy term.
 *
 * @since 0.1.0
 *
 * @param WP_Post $property Property post object.
 * @return string Location label, or empty string.
 */
function estatein_property_location_label( WP_Post $property ): string {
    $custom = (string) get_post_meta( $property->ID, 'location_label', true );
    if ( $custom !== '' ) {
        return $custom;
    }
    $terms = get_the_terms( $property, 'property_location' );
    // is_array() also rejects WP_Error (returned when the taxonomy is
    // unregistered) — no separate is_wp_error guard needed.
    if ( is_array( $terms ) && ! empty( $terms ) ) {
        return $terms[0]->name;
    }
    return '';
}

/**
 * Render a CF7 form by post_name (slug), no-op if the form doesn't exist.
 *
 * CF7 dropped the `slug=` shortcode attribute in recent versions —
 * `[contact-form-7 slug="..."]` now always emits a visible
 * `<p class="wpcf7-contact-form-not-found"><strong>Error:</strong>
 * Contact form not found.</p>` regardless of whether the form is seeded.
 * The supported attributes are `id` (hash or numeric post ID) and
 * `title`. This helper resolves the slug to a post ID via WP-core
 * lookup, then renders via the still-supported `id=<numeric>` path.
 *
 * Returns the rendered form HTML, or `''` when the form isn't seeded
 * yet (forms are provisioned by Stage 20's seeder, not by theme
 * activation). Callers that wrap the form in surrounding markup should
 * gate that wrapper on a non-empty return so the empty container is
 * suppressed too.
 *
 * @since 0.1.0
 *
 * @param string $slug  CF7 form post_name.
 * @param string $title Title attribute used by the shortcode for accessibility.
 * @return string The rendered form HTML, or '' if the form is missing.
 */
function estatein_render_cf7_form( string $slug, string $title = '' ): string {
    if ( $slug === '' ) {
        return '';
    }
    $form = get_page_by_path( $slug, OBJECT, 'wpcf7_contact_form' );
    if ( ! $form instanceof WP_Post ) {
        return '';
    }
    $title_attr = $title !== '' ? sprintf( ' title="%s"', esc_attr( $title ) ) : '';
    return do_shortcode( sprintf( '[contact-form-7 id="%d"%s]', (int) $form->ID, $title_attr ) );
}
