<?php
/**
 * SEO meta tags + JSON-LD + sitemap filter.
 *
 * Hand-rolled SEO layer — no third-party SEO plugin. Emits the meta description
 * (from per-post override → excerpt → 28-word content slice → site tagline),
 * Open Graph + Twitter Card tags, and JSON-LD blocks (WebSite + Organization
 * sitewide; RealEstateListing + BreadcrumbList on single-property views). Also
 * filters WordPress's built-in XML sitemap to indexable content (page + post +
 * property) and the rendered `<title>` to respect the `_estatein_seo_title`
 * per-page override.
 *
 * Wired in `Theme::init` on `wp_head` priority 5, `wp_sitemaps_post_types`,
 * and `document_title_parts`.
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme;

/**
 * Renders the theme's SEO `<head>` payload and filters the core XML sitemap.
 *
 * All public emission goes through `Seo::output()`, which composes the individual
 * section helpers and skips any that return an empty string (so a stubbed
 * `open_graph()` doesn't leak a stray blank line into `<head>`).
 *
 * @since 0.1.0
 */
final class Seo {

    /**
     * Emits the full SEO payload into `<head>`.
     *
     * Composes meta description, Open Graph, Twitter card, and JSON-LD sections;
     * empty sections (e.g. the 19.2/19.3 stubs) are silently skipped so the
     * rendered `<head>` stays free of stray whitespace lines.
     *
     * Each section helper is responsible for escaping its own output, hence the
     * `phpcs:ignore` on the echo — the strings are pre-escaped HTML.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function output(): void {
        $sections = [
            self::meta_description(),
            self::open_graph(),
            self::twitter_card(),
            self::json_ld(),
        ];

        foreach ( $sections as $section ) {
            if ( $section !== '' ) {
                echo $section . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Section helpers return pre-escaped HTML.
            }
        }
    }

    /**
     * Filters WordPress's core sitemap provider list down to indexable post types.
     *
     * Wired onto `wp_sitemaps_post_types` (registration happens in stage 19.5).
     * Drops anything that isn't `page` or `property` — testimonials, team members,
     * services, offices, clients, and FAQs are presentational fragments surfaced
     * via page templates, so they have no business owning their own sitemap entries.
     *
     * @since 0.1.0
     *
     * @param array<string,\WP_Post_Type> $post_types Map of post-type slug to object.
     * @return array<string,\WP_Post_Type> Filtered map containing only allowed slugs.
     */
    public static function filter_sitemap_post_types( array $post_types ): array {
        $allow = [ 'page', 'post', 'property' ];

        foreach ( $post_types as $slug => $obj ) {
            if ( ! in_array( $slug, $allow, true ) ) {
                unset( $post_types[ $slug ] );
            }
        }

        return $post_types;
    }

    /**
     * Filters the rendered `<title>` parts when a per-page title override is set.
     *
     * Wired onto `document_title_parts` from `Theme::init` (stage 19.5). Reads the
     * `_estatein_seo_title` post meta the editor may have entered via the PageMeta
     * "SEO Overrides" panel; if present, replaces the `title` part (the post-title
     * portion) while preserving the site-name + separator suffix that WordPress
     * adds via `wp_get_document_title()`.
     *
     * Only applies on singular views — archives, search, and the front page (when
     * shown as posts) don't have a stable post ID for the title override to bind to.
     *
     * @since 0.1.0
     *
     * @param array $parts {
     *     The title parts that `wp_get_document_title` will join.
     *
     *     @type string $title   Post or archive title.
     *     @type string $page    Optional. Paged number suffix.
     *     @type string $tagline Optional. Tagline (front page only).
     *     @type string $site    Site name.
     * }
     * @return array Possibly-modified parts.
     */
    public static function filter_document_title_parts( array $parts ): array {
        if ( ! is_singular() ) {
            return $parts;
        }

        $override = (string) get_post_meta( (int) get_queried_object_id(), '_estatein_seo_title', true );
        if ( $override !== '' ) {
            $parts['title'] = $override;
        }

        return $parts;
    }

    /**
     * Builds the `<meta name="description">` tag, or an empty string if no source resolves.
     *
     * Description text comes from {@see self::resolve_description()}. Output is
     * escaped via `esc_attr()` since the content lands inside an HTML attribute.
     *
     * @since 0.1.0
     *
     * @return string The fully-formed `<meta>` tag, or '' when no description is available.
     */
    private static function meta_description(): string {
        $desc = self::resolve_description();

        if ( $desc === '' ) {
            return '';
        }

        return sprintf( '<meta name="description" content="%s">', esc_attr( $desc ) );
    }

    /**
     * Resolves the description text for the current request.
     *
     * On singular views, prefers an editor-supplied `_estatein_seo_description`
     * override (registered in stage 19.5), then falls back to the post excerpt,
     * then to a 28-word slice of the post content. On non-singular views,
     * returns the site tagline.
     *
     * Note the explicit `'…'` (U+2026) third argument to `wp_trim_words()`:
     * the default suffix is `' &hellip;'`, which `esc_attr()` would double-encode
     * into a literal `&amp;hellip;` in the rendered HTML.
     *
     * @since 0.1.0
     *
     * @return string Plain-text description, or '' if nothing resolves.
     */
    private static function resolve_description(): string {
        if ( is_singular() ) {
            $id = (int) get_queried_object_id();

            $override = (string) get_post_meta( $id, '_estatein_seo_description', true );
            if ( $override !== '' ) {
                return $override;
            }

            $excerpt = (string) get_the_excerpt( $id );
            if ( $excerpt !== '' ) {
                return wp_trim_words( $excerpt, 28, '…' );
            }

            return wp_trim_words(
                wp_strip_all_tags( (string) get_post_field( 'post_content', $id ) ),
                28,
                '…'
            );
        }

        return (string) get_bloginfo( 'description' );
    }

    /**
     * Builds the Open Graph meta tag block for the current request.
     *
     * Title comes from `wp_get_document_title()` — that's the fully-rendered
     * `<title>` including separator + site-name suffix, which is intentional
     * for OG because aggregators (Slack, Facebook, LinkedIn) render the title
     * standalone and benefit from the self-contained form. Do not "fix" this
     * to the bare post title without understanding that tradeoff.
     *
     * URL resolution: on singular views uses the permalink; elsewhere uses
     * `get_pagenum_link()`, the WP-canonical helper that returns a fully-
     * qualified absolute URL with pagination state baked in (works correctly
     * on archives, search, and the home/blog page; the unparametrised URL on
     * page 1). The earlier `home_url( add_query_arg( null, null ) )` idiom
     * doubles the site path on subdirectory installs because
     * `add_query_arg( null, null )` returns the raw `REQUEST_URI` (already
     * path-prefixed) and `home_url()` prepends the path again.
     *
     * Image resolution defers to {@see self::resolve_image_url()}; description
     * defers to {@see self::resolve_description()} and is only emitted when
     * non-empty.
     *
     * @since 0.1.0
     *
     * @return string Newline-terminated block of `<meta property="og:*">` tags.
     */
    private static function open_graph(): string {
        $title = wp_get_document_title();
        $desc  = self::resolve_description();
        $url   = is_singular() ? (string) get_permalink() : (string) get_pagenum_link();
        $img   = self::resolve_image_url();
        $site  = (string) get_bloginfo( 'name' );

        $out  = sprintf( '<meta property="og:type" content="%s">' . "\n", is_singular() ? 'article' : 'website' );
        $out .= sprintf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
        if ( $desc !== '' ) {
            $out .= sprintf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
        }
        $out .= sprintf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
        $out .= sprintf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( $site ) );
        if ( $img !== '' ) {
            $out .= sprintf( '<meta property="og:image" content="%s">' . "\n", esc_url( $img ) );
        }

        return $out;
    }

    /**
     * Builds the Twitter card meta tag block for the current request.
     *
     * Uses the `summary_large_image` card variant unconditionally — when no
     * image resolves, Twitter falls back gracefully to a text-only render.
     *
     * Title comes from `wp_get_document_title()` (the rendered `<title>` with
     * separator + site-name suffix). Same rationale as `open_graph()`: card
     * aggregators benefit from a self-contained title, so do not "fix" this
     * to the bare post title.
     *
     * Description and image defer to {@see self::resolve_description()} and
     * {@see self::resolve_image_url()} and are only emitted when non-empty.
     *
     * @since 0.1.0
     *
     * @return string Newline-terminated block of `<meta name="twitter:*">` tags.
     */
    private static function twitter_card(): string {
        $title = wp_get_document_title();
        $desc  = self::resolve_description();
        $img   = self::resolve_image_url();

        $out  = '<meta name="twitter:card" content="summary_large_image">' . "\n";
        $out .= sprintf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
        if ( $desc !== '' ) {
            $out .= sprintf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $desc ) );
        }
        if ( $img !== '' ) {
            $out .= sprintf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $img ) );
        }

        return $out;
    }

    /**
     * Resolves the social-share image URL for the current request.
     *
     * On singular views with a featured image, returns the `estatein-hero`
     * thumbnail size URL. Falls back to the site icon at 512px (the size
     * social aggregators prefer). Returns '' when neither source resolves.
     *
     * Note: `get_site_icon_url()` returns `string|false` — the `?:` short-
     * circuit converts the `false` case to `''` cleanly because the only
     * falsy `string` it could return is `''` itself, which already short-
     * circuits to `''` correctly.
     *
     * @since 0.1.0
     *
     * @return string Image URL, or '' if no source resolves.
     */
    private static function resolve_image_url(): string {
        if ( is_singular() && has_post_thumbnail() ) {
            $url = (string) get_the_post_thumbnail_url( null, 'estatein-hero' );
            if ( $url !== '' ) {
                return $url;
            }
        }

        $icon = get_site_icon_url( 512 );
        return $icon ?: '';
    }

    /**
     * Builds the JSON-LD structured-data block for the current request.
     *
     * Always emits a sitewide `WebSite` and `Organization` graph; on singular
     * `property` views also emits a `RealEstateListing` and a `BreadcrumbList`.
     * Each graph is rendered as its own `<script type="application/ld+json">`
     * tag (separate scripts, not a single `@graph` array) so search engines
     * that parse only the first block still get the most important entity.
     *
     * The `Organization.sameAs` key is only included when at least one social
     * URL is configured — emitting a dangling `"sameAs": []` on a fresh install
     * is noise that some validators flag as a warning.
     *
     * Property meta keys (`price`, `bedrooms`, `bathrooms`, `area_sqft`) come
     * from the `property` CPT registered in stage 5. `floorSize.unitCode` uses
     * the UN/CEFACT code `FTK` for square feet.
     *
     * @since 0.1.0
     *
     * @return string Newline-terminated block of `<script type="application/ld+json">` tags.
     */
    private static function json_ld(): string {
        $blocks = [];

        // WebSite — sitewide.
        $blocks[] = [
            '@context' => 'https://schema.org',
            '@type'    => 'WebSite',
            'name'     => get_bloginfo( 'name' ),
            'url'      => home_url( '/' ),
        ];

        // Organization — sitewide.
        $same_as = array_values( array_filter( [
            (string) get_theme_mod( 'estatein_social_facebook', '' ),
            (string) get_theme_mod( 'estatein_social_twitter', '' ),
            (string) get_theme_mod( 'estatein_social_linkedin', '' ),
            (string) get_theme_mod( 'estatein_social_instagram', '' ),
            (string) get_theme_mod( 'estatein_social_youtube', '' ),
        ] ) );

        $organization = [
            '@context' => 'https://schema.org',
            '@type'    => 'Organization',
            'name'     => get_bloginfo( 'name' ),
            'url'      => home_url( '/' ),
        ];

        $logo = get_site_icon_url( 512 );
        if ( $logo ) {
            $organization['logo'] = $logo;
        }

        if ( $same_as !== [] ) {
            $organization['sameAs'] = $same_as;
        }
        $blocks[] = $organization;

        // Property → RealEstateListing + BreadcrumbList.
        if ( is_singular( 'property' ) ) {
            $queried_id = (int) get_queried_object_id();
            $price      = (int) get_post_meta( $queried_id, 'price', true );
            $beds       = (int) get_post_meta( $queried_id, 'bedrooms', true );
            $baths      = (int) get_post_meta( $queried_id, 'bathrooms', true );
            $area       = (int) get_post_meta( $queried_id, 'area_sqft', true );

            $listing = [
                '@context'    => 'https://schema.org',
                '@type'       => 'RealEstateListing',
                'name'        => get_the_title( $queried_id ),
                'url'         => (string) get_permalink( $queried_id ),
                'description' => wp_strip_all_tags( get_the_excerpt( $queried_id ) ),
            ];
            if ( $price > 0 ) {
                $listing['offers'] = [
                    '@type'         => 'Offer',
                    'price'         => $price,
                    'priceCurrency' => 'USD',
                ];
            }
            if ( $beds > 0 ) {
                $listing['numberOfBedroomsTotal'] = $beds;
            }
            if ( $baths > 0 ) {
                $listing['numberOfBathroomsTotal'] = $baths;
            }
            if ( $area > 0 ) {
                $listing['floorSize'] = [
                    '@type'    => 'QuantitativeValue',
                    'value'    => $area,
                    'unitCode' => 'FTK',
                ];
            }
            if ( has_post_thumbnail( $queried_id ) ) {
                $listing['image'] = (string) get_the_post_thumbnail_url( $queried_id, 'estatein-hero' );
            }
            $blocks[] = $listing;

            // BreadcrumbList for the property.
            $blocks[] = [
                '@context'        => 'https://schema.org',
                '@type'           => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type'    => 'ListItem',
                        'position' => 1,
                        'name'     => __( 'Home', 'estatein' ),
                        'item'     => home_url( '/' ),
                    ],
                    [
                        '@type'    => 'ListItem',
                        'position' => 2,
                        'name'     => __( 'Properties', 'estatein' ),
                        'item'     => (string) get_post_type_archive_link( 'property' ),
                    ],
                    [
                        '@type'    => 'ListItem',
                        'position' => 3,
                        'name'     => get_the_title( $queried_id ),
                        'item'     => (string) get_permalink( $queried_id ),
                    ],
                ],
            ];
        }

        $out = '';
        foreach ( $blocks as $block ) {
            $json = wp_json_encode( $block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
            if ( $json === false ) {
                continue;
            }
            $out .= sprintf( '<script type="application/ld+json">%s</script>' . "\n", $json );
        }
        return $out;
    }
}
