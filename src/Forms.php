<?php
/**
 * Custom Contact Form 7 form-tags.
 *
 * Registers theme-specific form-tags that the seed-defined CF7 forms in
 * `inc/cf7-forms.php` reference. See individual method DocBlocks for each
 * tag's syntax and rendered shape.
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme;

use WPCF7_FormTag;

/**
 * Registers + renders the theme's custom CF7 form-tags.
 *
 * All form-tags are name-attribute-bearing (`name-attr => true`) so CF7
 * treats them as data-carrying inputs. Each renderer accepts CF7's tag
 * descriptor and returns the input markup as a string.
 *
 * Wired by Theme::init on `wpcf7_init`.
 *
 * @since 0.1.0
 */
final class Forms {

    /**
     * Registers every custom form-tag at `wpcf7_init` time.
     *
     * Bails silently if CF7 is not active (e.g. plugin disabled in a smoke
     * test) so the theme degrades to a no-op rather than fatalling.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register_dynamic_tags(): void {
        if ( ! function_exists( 'wpcf7_add_form_tag' ) ) {
            return;
        }

        wpcf7_add_form_tag(
            [ 'estatein_taxonomy_select', 'estatein_taxonomy_select*' ],
            [ self::class, 'render_taxonomy_select' ],
            [ 'name-attr' => true ]
        );

        wpcf7_add_form_tag(
            [ 'estatein_number_select', 'estatein_number_select*' ],
            [ self::class, 'render_number_select' ],
            [ 'name-attr' => true ]
        );

        wpcf7_add_form_tag(
            [ 'estatein_price_bucket', 'estatein_price_bucket*' ],
            [ self::class, 'render_price_bucket' ],
            [ 'name-attr' => true ]
        );

        wpcf7_add_form_tag(
            [ 'estatein_contact_method', 'estatein_contact_method*' ],
            [ self::class, 'render_contact_method' ],
            [ 'name-attr' => true ]
        );
    }

    /**
     * Renders the `[estatein_taxonomy_select]` form-tag.
     *
     * Tag syntax (required + optional options):
     *   `[estatein_taxonomy_select <name> taxonomy:<slug> include_blank:"Label"]`
     *
     * Produces a `<select>` populated with every non-empty term of the
     * given taxonomy; option value = term slug, label = term name.
     * Returns an HTML comment when the taxonomy is missing so the form
     * still renders but the misconfiguration is visible in DevTools.
     *
     * @since 0.1.0
     *
     * @param array<string, mixed>|WPCF7_FormTag $tag Tag descriptor from CF7.
     * @return string Rendered HTML for the input.
     */
    public static function render_taxonomy_select( $tag ): string {
        $tag = new WPCF7_FormTag( $tag );
        if ( ! $tag->name ) {
            return '';
        }

        $taxonomy      = (string) ( $tag->get_option( 'taxonomy', '', true ) ?: '' );
        $include_blank = (string) ( $tag->get_option( 'include_blank', '', true ) ?: '' );

        if ( $taxonomy === '' || ! taxonomy_exists( $taxonomy ) ) {
            return sprintf( '<!-- estatein_taxonomy_select: unknown taxonomy "%s" -->', esc_html( $taxonomy ) );
        }

        $terms = get_terms( [
            'taxonomy'   => $taxonomy,
            'hide_empty' => false,
        ] );
        if ( is_wp_error( $terms ) ) {
            return '';
        }

        $atts = wpcf7_format_atts( [
            'name'          => $tag->name,
            'id'            => $tag->get_id_option(),
            'class'         => trim( 'wpcf7-form-control wpcf7-select field__input ' . $tag->get_class_option() ),
            'aria-invalid'  => 'false',
            'aria-required' => $tag->is_required() ? 'true' : 'false',
        ] );

        $html = sprintf(
            '<span class="wpcf7-form-control-wrap %s"><select %s>',
            esc_attr( $tag->name ),
            $atts
        );

        if ( $include_blank !== '' ) {
            $html .= sprintf( '<option value="">%s</option>', esc_html( $include_blank ) );
        }
        foreach ( $terms as $term ) {
            $html .= sprintf(
                '<option value="%s">%s</option>',
                esc_attr( $term->slug ),
                esc_html( $term->name )
            );
        }

        $html .= '</select></span>';

        return $html;
    }

    /**
     * Renders the `[estatein_number_select]` form-tag.
     *
     * Tag syntax:
     *   `[estatein_number_select <name> min:<n> max:<n> include_blank:"Label"]`
     *
     * Produces a `<select>` of integers (`min`..`max` inclusive, defaults
     * 1..6) — used for bedroom / bathroom counts on the long inquiry form.
     *
     * @since 0.1.0
     *
     * @param array<string, mixed>|WPCF7_FormTag $tag Tag descriptor from CF7.
     * @return string Rendered HTML for the input.
     */
    public static function render_number_select( $tag ): string {
        $tag = new WPCF7_FormTag( $tag );
        if ( ! $tag->name ) {
            return '';
        }

        $min           = (int) ( $tag->get_option( 'min', 'int', true ) ?: 1 );
        $max           = (int) ( $tag->get_option( 'max', 'int', true ) ?: 6 );
        $include_blank = (string) ( $tag->get_option( 'include_blank', '', true ) ?: '' );

        $atts = wpcf7_format_atts( [
            'name'          => $tag->name,
            'id'            => $tag->get_id_option(),
            'class'         => trim( 'wpcf7-form-control wpcf7-select field__input ' . $tag->get_class_option() ),
            'aria-invalid'  => 'false',
            'aria-required' => $tag->is_required() ? 'true' : 'false',
        ] );

        $html = sprintf(
            '<span class="wpcf7-form-control-wrap %s"><select %s>',
            esc_attr( $tag->name ),
            $atts
        );

        if ( $include_blank !== '' ) {
            $html .= sprintf( '<option value="">%s</option>', esc_html( $include_blank ) );
        }
        for ( $n = $min; $n <= $max; $n++ ) {
            $html .= sprintf( '<option value="%1$d">%1$d</option>', $n );
        }

        $html .= '</select></span>';

        return $html;
    }

    /**
     * Renders the `[estatein_price_bucket]` form-tag.
     *
     * Tag syntax:
     *   `[estatein_price_bucket <name> include_blank:"Label"]`
     *
     * Produces a `<select>` of price ranges sourced from
     * `estatein_pricing_filter_options()` (defined in Stage 10). Until that
     * helper lands the select renders empty — CF7 forms aren't embedded on
     * any rendered template until Stage 13+, so the gap is invisible.
     *
     * @since 0.1.0
     *
     * @param array<string, mixed>|WPCF7_FormTag $tag Tag descriptor from CF7.
     * @return string Rendered HTML for the input.
     */
    public static function render_price_bucket( $tag ): string {
        $tag = new WPCF7_FormTag( $tag );
        if ( ! $tag->name ) {
            return '';
        }

        $include_blank = (string) ( $tag->get_option( 'include_blank', '', true ) ?: '' );
        $buckets       = function_exists( 'estatein_pricing_filter_options' )
            ? estatein_pricing_filter_options()
            : [];

        $atts = wpcf7_format_atts( [
            'name'          => $tag->name,
            'id'            => $tag->get_id_option(),
            'class'         => trim( 'wpcf7-form-control wpcf7-select field__input ' . $tag->get_class_option() ),
            'aria-invalid'  => 'false',
            'aria-required' => $tag->is_required() ? 'true' : 'false',
        ] );

        $html = sprintf(
            '<span class="wpcf7-form-control-wrap %s"><select %s>',
            esc_attr( $tag->name ),
            $atts
        );

        if ( $include_blank !== '' ) {
            $html .= sprintf( '<option value="">%s</option>', esc_html( $include_blank ) );
        }
        foreach ( $buckets as $value => $label ) {
            $html .= sprintf(
                '<option value="%s">%s</option>',
                esc_attr( (string) $value ),
                esc_html( (string) $label )
            );
        }

        $html .= '</select></span>';

        return $html;
    }

    /**
     * Renders the `[estatein_contact_method]` form-tag.
     *
     * Tag syntax:
     *   `[estatein_contact_method <name>]`
     *
     * Produces a two-button pill toggle (Phone / Email) matching the
     * Figma. Implemented as two `<label>`-wrapped `<input type="radio">`
     * with `screen-reader-text` inputs so the actual selection mechanism
     * is accessible; the visual pill state is layered on by SCSS + the
     * `data-js="contact-method"` enhancer (added in a later JS stage).
     *
     * The "Phone" option is `checked` by default to give the long form a
     * sane default — the user has to explicitly opt into email.
     *
     * Uses `ob_start()` + PHP-mode HTML (rather than the file's usual
     * `sprintf`-concatenation pattern) because the markup is nested
     * deeply enough that the interpolation style stays more legible.
     *
     * @since 0.1.0
     *
     * @param array<string, mixed>|WPCF7_FormTag $tag Tag descriptor from CF7.
     * @return string Rendered HTML for the input.
     */
    public static function render_contact_method( $tag ): string {
        $tag = new WPCF7_FormTag( $tag );
        if ( ! $tag->name ) {
            return '';
        }

        $field_name = $tag->name;
        $id_option  = (string) $tag->get_id_option();
        // wp_unique_prefixed_id keeps a per-prefix counter so multiple
        // instances of this form-tag on one page can't collide on their
        // generated radio IDs. Available since WP 6.4; theme requires 6.5+.
        $id_base    = $id_option !== '' ? $id_option : wp_unique_prefixed_id( 'estatein-contact-method-' );

        // Inline SVGs for the leading icons. Pre-rendered so the template
        // below stays a flat heredoc-ish blob; both helpers go through the
        // theme's kses allowlist already.
        $icon_phone = function_exists( 'estatein_inline_svg' ) ? estatein_inline_svg( 'icon-phone' ) : '';
        $icon_email = function_exists( 'estatein_inline_svg' ) ? estatein_inline_svg( 'email' )      : '';

        ob_start();
        ?>
        <span class="wpcf7-form-control-wrap <?php echo esc_attr( $field_name ); ?>">
          <span class="estatein-contact-method"
                role="radiogroup"
                aria-label="<?php esc_attr_e( 'Preferred contact method', 'estatein' ); ?>"
                data-js="contact-method">
            <label class="estatein-contact-method__option is-active">
              <input type="radio"
                     name="<?php echo esc_attr( $field_name ); ?>"
                     value="phone"
                     checked
                     class="screen-reader-text"
                     id="<?php echo esc_attr( $id_base . '-phone' ); ?>">
              <?php if ( $icon_phone !== '' ) : ?>
                <span class="estatein-contact-method__icon" aria-hidden="true"><?php echo $icon_phone; // pre-sanitized. ?></span>
              <?php endif; ?>
              <span class="estatein-contact-method__label"><?php esc_html_e( 'Call me', 'estatein' ); ?></span>
              <span class="estatein-contact-method__dot" aria-hidden="true"></span>
            </label>
            <label class="estatein-contact-method__option">
              <input type="radio"
                     name="<?php echo esc_attr( $field_name ); ?>"
                     value="email"
                     class="screen-reader-text"
                     id="<?php echo esc_attr( $id_base . '-email' ); ?>">
              <?php if ( $icon_email !== '' ) : ?>
                <span class="estatein-contact-method__icon" aria-hidden="true"><?php echo $icon_email; // pre-sanitized. ?></span>
              <?php endif; ?>
              <span class="estatein-contact-method__label"><?php esc_html_e( 'Mail me', 'estatein' ); ?></span>
              <span class="estatein-contact-method__dot" aria-hidden="true"></span>
            </label>
          </span>
        </span>
        <?php
        return (string) ob_get_clean();
    }
}
