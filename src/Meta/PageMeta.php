<?php
/**
 * Per-page metabox — hero copy, section titles, and section-specific arrays
 * for the 4 locked page templates (Home / About / Services / Contact).
 *
 * The metabox is registered ONLY when the page uses a matching template
 * (or, for `front-page.php`, when the page is set as the static front page).
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Meta;

use WP_Post;

/**
 * Registers, renders, and persists per-page meta for the 4 locked templates.
 *
 * Per-template render / save methods (render_home, render_about, ...) are
 * added across Tasks 7.2 – 7.5.
 *
 * @since 0.1.0
 */
final class PageMeta {

    /**
     * Nonce action for the page metabox save handler.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_ACTION = 'estatein_page_meta';

    /**
     * Nonce field name posted with the metabox form.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_FIELD = 'estatein_page_meta_nonce';

    /**
     * Map of page-template filename → render method name.
     *
     * Used by both `register` (to decide whether to add the metabox) and
     * `render` / `save` (to dispatch to the right per-template handler).
     *
     * @since 0.1.0
     * @var array<string, string>
     */
    private const TEMPLATE_MAP = [
        'front-page.php'    => 'render_home',
        'page-about.php'    => 'render_about',
        'page-services.php' => 'render_services',
        'page-contact.php'  => 'render_contact',
    ];

    /**
     * Registers the metabox iff the page uses one of our templates.
     *
     * Hooked on `add_meta_boxes_page` from Theme::init.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The page being edited.
     * @return void
     */
    public static function register( WP_Post $post ): void {
        if ( self::detect_template( $post ) === null ) {
            return;
        }

        add_meta_box(
            'estatein_page_meta',
            __( 'Page Content', 'estatein' ),
            [ self::class, 'render' ],
            'page',
            'normal',
            'high'
        );

        // SEO Overrides lives in the sidebar — it's a settings concern (per-page
        // overrides for meta description / SEO title), separate from the main
        // content fields. The same locked-template gate above means this box
        // is registered only when the Page Content metabox is. The single nonce
        // in the main metabox covers form submission for both.
        add_meta_box(
            'estatein_page_meta_seo',
            __( 'SEO Overrides', 'estatein' ),
            [ self::class, 'render_seo_metabox' ],
            'page',
            'side',
            'default'
        );
    }

    /**
     * Disables the block editor on theme-managed editing surfaces.
     *
     * Two scopes covered:
     *  1. All 7 custom post types (property / testimonial / team_member /
     *     service / office / client / faq) — they use bespoke metaboxes as the
     *     editing UI; Gutenberg's empty block-editor area adds nothing.
     *  2. Pages using one of the 4 locked templates (front-page / about /
     *     services / contact) — PageMeta is the editing surface; scope is
     *     identical to where the metabox appears (via `detect_template()`).
     *
     * Other pages (e.g. Privacy Policy) and the default `post` type keep the
     * default block editor.
     *
     * Hooked on `use_block_editor_for_post` from Theme::init.
     *
     * **Maintenance:** if a new CPT is added to the theme, append its slug to
     * the `$theme_cpts` array below or it'll fall through to Gutenberg.
     *
     * @since 0.1.0
     *
     * @param bool    $use_block_editor Default decision from WP / earlier filters.
     * @param WP_Post $post             The post being edited.
     * @return bool
     */
    public static function maybe_disable_block_editor( bool $use_block_editor, WP_Post $post ): bool {
        $theme_cpts = [ 'property', 'testimonial', 'team_member', 'service', 'office', 'client', 'faq' ];
        if ( in_array( $post->post_type, $theme_cpts, true ) ) {
            return false;
        }

        if ( $post->post_type === 'page' && self::detect_template( $post ) !== null ) {
            return false;
        }

        return $use_block_editor;
    }

    /**
     * Render dispatcher — picks the per-template render method.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The page being edited.
     * @return void
     */
    public static function render( WP_Post $post ): void {
        wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

        $template = self::detect_template( $post );
        if ( $template === null ) {
            return;
        }

        $method = self::TEMPLATE_MAP[ $template ];
        self::{$method}( $post );
    }

    /**
     * Save dispatcher — verifies nonce + caps, then calls the per-template save.
     *
     * Hooked on `save_post_page` from Theme::init.
     *
     * @since 0.1.0
     *
     * @param int     $post_id ID of the post being saved.
     * @param WP_Post $post    The post object.
     * @return void
     */
    public static function save( int $post_id, WP_Post $post ): void {
        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
            return;
        }
        if ( ! isset( $_POST[ self::NONCE_FIELD ] )
            || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION )
        ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $template = self::detect_template( $post );
        if ( $template === null ) {
            return;
        }

        // Common hero — every template has hero_title + hero_body. Use the
        // _if_posted variants so a save path that didn't render these fields
        // (e.g. a future quick-edit / autosave handler) doesn't blank them out.
        self::save_text_if_posted( $post_id, 'hero_title' );
        self::save_textarea_if_posted( $post_id, 'hero_body' );

        // SEO overrides — leading underscore marks these as "hidden" meta keys so
        // they don't surface in the core Custom Fields metabox (their UI is the
        // separate side-context "SEO Overrides" metabox; see self::render_seo_metabox).
        // The `_if_posted` variants match the hero fields above — safer for
        // partial-form save paths that may not ship the SEO inputs.
        self::save_text_if_posted( $post_id, '_estatein_seo_title' );
        self::save_textarea_if_posted( $post_id, '_estatein_seo_description' );

        // Template-specific saves (save_home / save_about / save_services / save_contact).
        $save_method = 'save_' . str_replace( 'render_', '', self::TEMPLATE_MAP[ $template ] );
        if ( method_exists( self::class, $save_method ) ) {
            self::{$save_method}( $post_id );
        }
    }

    // ──────────────────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Resolves the matching template filename for `$post`, or null if none.
     *
     * A page becomes "Home" either by explicitly selecting `front-page.php`
     * via Page Attributes OR by being assigned as the static front page in
     * Reading Settings — the latter sets no `_wp_page_template` meta, so we
     * detect it via `page_on_front`.
     *
     * Precedence: the `page_on_front` check runs FIRST and wins over any
     * explicit `_wp_page_template` selection. This mirrors the WP template
     * hierarchy itself (`front-page.php` always supersedes the chosen page
     * template at render time), so an editor who assigns "About" to the
     * static front page sees Home fields here — matching what the frontend
     * will actually render.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The page being edited.
     * @return string|null Template filename, or null if not one of ours.
     */
    private static function detect_template( WP_Post $post ): ?string {
        $front_page_id = (int) get_option( 'page_on_front' );
        if ( $front_page_id === $post->ID ) {
            return 'front-page.php';
        }

        $template = (string) get_post_meta( $post->ID, '_wp_page_template', true );
        return isset( self::TEMPLATE_MAP[ $template ] ) ? $template : null;
    }

    /**
     * Renders a single-line text input bound to `estatein_pm[$key]`.
     *
     * @since 0.1.0
     *
     * @param int    $post_id     The page ID (for current value lookup).
     * @param string $key         Meta key.
     * @param string $label       Visible label.
     * @param string $placeholder Optional. Input placeholder. Default ''.
     * @return void
     */
    private static function text_input( int $post_id, string $key, string $label, string $placeholder = '' ): void {
        $value = (string) get_post_meta( $post_id, $key, true );
        printf(
            '<p><label><strong>%s</strong></label><br><input type="text" name="estatein_pm[%s]" value="%s" class="large-text" placeholder="%s"></p>',
            esc_html( $label ),
            esc_attr( $key ),
            esc_attr( $value ),
            esc_attr( $placeholder )
        );
    }

    /**
     * Renders a textarea bound to `estatein_pm[$key]`.
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @param string $label   Visible label.
     * @param int    $rows    Optional. Row count. Default 3.
     * @return void
     */
    private static function textarea_input( int $post_id, string $key, string $label, int $rows = 3 ): void {
        $value = (string) get_post_meta( $post_id, $key, true );
        printf(
            '<p><label><strong>%s</strong></label><br><textarea name="estatein_pm[%s]" rows="%d" class="large-text">%s</textarea></p>',
            esc_html( $label ),
            esc_attr( $key ),
            (int) $rows,
            esc_textarea( $value )
        );
    }

    /**
     * Renders a URL input bound to `estatein_pm[$key]`.
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @param string $label   Visible label.
     * @return void
     */
    private static function url_input( int $post_id, string $key, string $label ): void {
        $value = (string) get_post_meta( $post_id, $key, true );
        printf(
            '<p><label><strong>%s</strong></label><br><input type="url" name="estatein_pm[%s]" value="%s" class="large-text"></p>',
            esc_html( $label ),
            esc_attr( $key ),
            esc_attr( $value )
        );
    }

    /**
     * Renders a compact WP-media image picker for repeater icon fields.
     *
     * Stores the attachment ID in a hidden input. The visible UI is a
     * single clickable preview area (rendered as a real `<button>` for a11y)
     * that doubles as the open trigger — "Choose" in the empty state,
     * thumbnail when an attachment is selected. The clear `×` sits in the
     * top-right corner of the picker and is hidden via CSS `:has()` when
     * the preview is empty (no image to clear).
     *
     * Wired in admin-pricing.js via document-level click delegation, so
     * dynamically-added repeater rows work without any per-row re-init.
     *
     * @since 0.1.0
     *
     * @param string $name    Full form field name (e.g. `estatein_pm[values][0][icon]` or with `__INDEX__`).
     * @param int    $icon_id Currently-selected attachment ID, or 0 for empty.
     * @return void
     */
    private static function render_icon_picker( string $name, int $icon_id ): void {
        $thumb = $icon_id ? wp_get_attachment_image_url( $icon_id, 'thumbnail' ) : '';
        ?>
        <div class="estatein-image-picker estatein-image-picker--compact" data-js="image-picker">
            <input type="hidden" name="<?php echo esc_attr( $name ); ?>" data-js-value value="<?php echo esc_attr( (string) $icon_id ); ?>">
            <button type="button" class="estatein-image-picker__preview" data-js-preview data-js-open aria-label="<?php esc_attr_e( 'Choose icon', 'estatein' ); ?>">
                <?php if ( $thumb ) : ?><img src="<?php echo esc_url( $thumb ); ?>" alt=""><?php endif; ?>
            </button>
            <button type="button" class="button-link" data-js-clear aria-label="<?php esc_attr_e( 'Clear icon', 'estatein' ); ?>">×</button>
        </div>
        <?php
    }

    /**
     * Sanitises and saves a single-line text meta from `estatein_pm[$key]`.
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @return void
     */
    private static function save_text( int $post_id, string $key ): void {
        $value = isset( $_POST['estatein_pm'][ $key ] )
            ? sanitize_text_field( wp_unslash( $_POST['estatein_pm'][ $key ] ) )
            : '';
        update_post_meta( $post_id, $key, $value );
    }

    /**
     * Sanitises and saves a textarea meta from `estatein_pm[$key]`.
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @return void
     */
    private static function save_textarea( int $post_id, string $key ): void {
        $value = isset( $_POST['estatein_pm'][ $key ] )
            ? sanitize_textarea_field( wp_unslash( $_POST['estatein_pm'][ $key ] ) )
            : '';
        update_post_meta( $post_id, $key, $value );
    }

    /**
     * Sanitises and saves a URL meta from `estatein_pm[$key]`.
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @return void
     */
    private static function save_url( int $post_id, string $key ): void {
        $value = isset( $_POST['estatein_pm'][ $key ] )
            ? esc_url_raw( wp_unslash( $_POST['estatein_pm'][ $key ] ) )
            : '';
        update_post_meta( $post_id, $key, $value );
    }

    /**
     * Saves an array of `{ value, label }` stat rows.
     *
     * Empty rows (both fields blank) are dropped before persistence.
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @return void
     */
    private static function save_stats( int $post_id, string $key ): void {
        $raw = isset( $_POST['estatein_pm'][ $key ] ) && is_array( $_POST['estatein_pm'][ $key ] )
            ? wp_unslash( $_POST['estatein_pm'][ $key ] )
            : [];

        $clean = [];
        foreach ( $raw as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $label = isset( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : '';
            $value = isset( $row['value'] ) ? sanitize_text_field( (string) $row['value'] ) : '';
            if ( $label === '' && $value === '' ) {
                continue;
            }
            $clean[] = [ 'label' => $label, 'value' => $value ];
        }

        update_post_meta( $post_id, $key, $clean );
    }

    /**
     * Saves an array of structured rows whose sub-fields are typed.
     *
     * Each sub-field kind drives the sanitiser:
     * - `'text'`      → sanitize_text_field
     * - `'textarea'`  → sanitize_textarea_field
     * - `'url'`       → esc_url_raw
     * - `'int'`       → absint
     *
     * Rows where every sub-field is blank/zero are dropped.
     *
     * @since 0.1.0
     *
     * @param int                  $post_id    The page ID.
     * @param string               $key        Meta key.
     * @param array<string,string> $sub_fields Map of sub-field name → kind.
     * @return void
     */
    private static function save_items( int $post_id, string $key, array $sub_fields ): void {
        $raw = isset( $_POST['estatein_pm'][ $key ] ) && is_array( $_POST['estatein_pm'][ $key ] )
            ? wp_unslash( $_POST['estatein_pm'][ $key ] )
            : [];

        $clean = [];
        foreach ( $raw as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $clean_row = [];
            $is_blank  = true;
            foreach ( $sub_fields as $sf => $sf_kind ) {
                $val = isset( $row[ $sf ] ) ? (string) $row[ $sf ] : '';
                if ( $sf_kind === 'textarea' ) {
                    $val = sanitize_textarea_field( $val );
                } elseif ( $sf_kind === 'url' ) {
                    $val = esc_url_raw( $val );
                } elseif ( $sf_kind === 'int' ) {
                    $val = absint( $val );
                } else {
                    $val = sanitize_text_field( $val );
                }
                if ( ( is_string( $val ) && $val !== '' ) || ( is_int( $val ) && $val !== 0 ) ) {
                    $is_blank = false;
                }
                $clean_row[ $sf ] = $val;
            }
            if ( $is_blank ) {
                continue;
            }
            $clean[] = $clean_row;
        }

        update_post_meta( $post_id, $key, $clean );
    }

    /**
     * Saves a single-line text meta only when the key is actually posted.
     *
     * Mirrors `save_text` but skips the write entirely when the form did
     * not submit `estatein_pm[$key]`, so partial-form save paths can't
     * silently blank existing values.
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @return void
     */
    private static function save_text_if_posted( int $post_id, string $key ): void {
        if ( ! isset( $_POST['estatein_pm'][ $key ] ) ) {
            return;
        }
        update_post_meta(
            $post_id,
            $key,
            sanitize_text_field( wp_unslash( $_POST['estatein_pm'][ $key ] ) )
        );
    }

    /**
     * Saves a textarea meta only when the key is actually posted.
     *
     * Mirrors `save_textarea` but skips the write entirely when the form
     * did not submit `estatein_pm[$key]`.
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @return void
     */
    private static function save_textarea_if_posted( int $post_id, string $key ): void {
        if ( ! isset( $_POST['estatein_pm'][ $key ] ) ) {
            return;
        }
        update_post_meta(
            $post_id,
            $key,
            sanitize_textarea_field( wp_unslash( $_POST['estatein_pm'][ $key ] ) )
        );
    }

    /**
     * Renders the "SEO Overrides (optional)" sub-panel of the metabox.
     *
     * Two fields land here:
     *   - `_estatein_seo_title`       — consumed by Seo::filter_document_title_parts.
     *   - `_estatein_seo_description` — consumed by Seo::resolve_description.
     *
     * Both are optional; empty values fall back to the auto-resolved defaults
     * (page title / excerpt / first 28 words of content). Explicit `for=` / `id=`
     * pairs on the inputs give screen readers proper label association — the
     * plan-verbatim omitted them.
     *
     * Called at the end of each of `render_home`, `render_about`,
     * `render_services`, `render_contact` so every template editor sees the
     * panel in the same place.
     *
     * @since 0.1.0
     *
     * @param int $post_id The page being edited.
     * @return void
     */
    public static function render_seo_metabox( WP_Post $post ): void {
        $title = (string) get_post_meta( $post->ID, '_estatein_seo_title', true );
        $desc  = (string) get_post_meta( $post->ID, '_estatein_seo_description', true );
        ?>
        <p>
            <label for="estatein-seo-title"><strong><?php esc_html_e( 'SEO Title', 'estatein' ); ?></strong></label><br>
            <input type="text" id="estatein-seo-title" name="estatein_pm[_estatein_seo_title]" value="<?php echo esc_attr( $title ); ?>" class="widefat">
        </p>
        <p>
            <label for="estatein-seo-description"><strong><?php esc_html_e( 'Meta Description', 'estatein' ); ?></strong></label><br>
            <textarea id="estatein-seo-description" name="estatein_pm[_estatein_seo_description]" rows="3" class="widefat"><?php echo esc_textarea( $desc ); ?></textarea>
        </p>
        <?php
    }

    // ──────────────────────────────────────────────────────────────────────
    // Home (front-page.php)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Renders the Home (front-page.php) field group.
     *
     * Sections: Hero (title/body/CTA + stats), Quick-Jump Band,
     * Featured Properties intro, Testimonials intro, FAQ intro.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The page being edited.
     * @return void
     */
    private static function render_home( WP_Post $post ): void {
        $id = $post->ID;
        ?>
        <h3><?php esc_html_e( 'Hero', 'estatein' ); ?></h3>
        <?php
        self::text_input( $id, 'hero_title', __( 'Hero Title (H1)', 'estatein' ), 'Discover Your Dream Property with Estatein' );
        self::textarea_input( $id, 'hero_body', __( 'Hero Body', 'estatein' ), 3 );

        echo '<h4 class="estatein-pm-subhead">' . esc_html__( 'Primary CTA', 'estatein' ) . '</h4>';
        echo '<div class="estatein-cta-pair">';
        self::text_input( $id, 'hero_cta_label', __( 'Label', 'estatein' ), 'Browse Properties' );
        self::url_input( $id, 'hero_cta_url', __( 'URL', 'estatein' ) );
        echo '</div>';

        echo '<h4 class="estatein-pm-subhead">' . esc_html__( 'Secondary CTA (optional)', 'estatein' ) . '</h4>';
        echo '<div class="estatein-cta-pair">';
        self::text_input( $id, 'hero_cta_secondary_label', __( 'Label', 'estatein' ), 'Learn More' );
        self::url_input( $id, 'hero_cta_secondary_url', __( 'URL', 'estatein' ) );
        echo '</div>';

        echo '<h3>' . esc_html__( 'Hero Stats (up to 3)', 'estatein' ) . '</h3>';
        self::render_stats_repeater( $id, 'hero_stats', 3 );

        echo '<h3>' . esc_html__( 'Quick-Jump Band (optional, up to 4)', 'estatein' ) . '</h3>';
        self::render_quick_jump_repeater( $id, 'quick_jump_band', 4 );

        echo '<h3>' . esc_html__( 'Featured Properties Section', 'estatein' ) . '</h3>';
        self::text_input( $id, 'featured_properties_title', __( 'Section Title', 'estatein' ) );
        self::textarea_input( $id, 'featured_properties_body', __( 'Section Body', 'estatein' ), 2 );

        echo '<h3>' . esc_html__( 'Testimonials Section', 'estatein' ) . '</h3>';
        self::text_input( $id, 'testimonials_title', __( 'Section Title', 'estatein' ) );
        self::textarea_input( $id, 'testimonials_body', __( 'Section Body', 'estatein' ), 2 );

        echo '<h3>' . esc_html__( 'FAQ Section', 'estatein' ) . '</h3>';
        self::text_input( $id, 'faq_title', __( 'Section Title', 'estatein' ) );
        self::textarea_input( $id, 'faq_body', __( 'Section Body', 'estatein' ), 2 );

    }

    /**
     * Persists the Home template's meta. Called from the save dispatcher.
     *
     * @since 0.1.0
     *
     * @param int $post_id The page ID.
     * @return void
     */
    private static function save_home( int $post_id ): void {
        foreach (
            [ 'hero_cta_label', 'hero_cta_secondary_label', 'featured_properties_title', 'testimonials_title', 'faq_title' ]
            as $k
        ) {
            self::save_text( $post_id, $k );
        }

        foreach (
            [ 'featured_properties_body', 'testimonials_body', 'faq_body' ]
            as $k
        ) {
            self::save_textarea( $post_id, $k );
        }

        self::save_url( $post_id, 'hero_cta_url' );
        self::save_url( $post_id, 'hero_cta_secondary_url' );
        self::save_stats( $post_id, 'hero_stats' );
        self::save_items( $post_id, 'quick_jump_band', [
            'icon'     => 'int',
            'title'    => 'text',
            'subtitle' => 'text',
            'link_url' => 'url',
        ] );
    }

    /**
     * Renders the stats repeater UI (shared by Home + About).
     *
     * Stores via `save_stats` as `[ { value, label } ]`.
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @return void
     */
    private static function render_stats_repeater( int $post_id, string $key, int $max = 0 ): void {
        $stats = get_post_meta( $post_id, $key, true );
        $stats = is_array( $stats ) ? $stats : [];
        if ( empty( $stats ) ) {
            $stats = [ [ 'value' => '', 'label' => '' ] ];
        }
        ?>
        <div class="estatein-stats-repeater" data-js="repeater"<?php if ( $max > 0 ) echo ' data-js-max="' . (int) $max . '"'; ?>>
            <div data-js-rows>
                <?php foreach ( $stats as $i => $stat ) : ?>
                    <div data-js-row class="estatein-repeater__row">
                        <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][value]"
                               value="<?php echo esc_attr( (string) ( $stat['value'] ?? '' ) ); ?>"
                               placeholder="<?php esc_attr_e( 'Value (e.g. 200+)', 'estatein' ); ?>">
                        <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][label]"
                               value="<?php echo esc_attr( (string) ( $stat['label'] ?? '' ) ); ?>"
                               placeholder="<?php esc_attr_e( 'Label', 'estatein' ); ?>">
                        <button type="button" class="button-link" data-js-remove>✕</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <template data-js-template>
                <div data-js-row class="estatein-repeater__row">
                    <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][value]"
                           placeholder="<?php esc_attr_e( 'Value (e.g. 200+)', 'estatein' ); ?>">
                    <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][label]"
                           placeholder="<?php esc_attr_e( 'Label', 'estatein' ); ?>">
                    <button type="button" class="button-link" data-js-remove>✕</button>
                </div>
            </template>
            <p><button type="button" class="button button-secondary" data-js-add>+ <?php esc_html_e( 'Add Stat', 'estatein' ); ?></button></p>
        </div>
        <?php
    }

    /**
     * Renders the quick-jump-band repeater (shared by Home + Services + Contact).
     *
     * Stores via `save_items` as `[ { icon, title, subtitle, link_url } ]`.
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @return void
     */
    private static function render_quick_jump_repeater( int $post_id, string $key, int $max = 0 ): void {
        $items = get_post_meta( $post_id, $key, true );
        $items = is_array( $items ) ? $items : [];
        if ( empty( $items ) ) {
            $items = [ [ 'icon' => 0, 'title' => '', 'subtitle' => '', 'link_url' => '' ] ];
        }
        ?>
        <div class="estatein-qjb-repeater" data-js="repeater"<?php if ( $max > 0 ) echo ' data-js-max="' . (int) $max . '"'; ?>>
            <div data-js-rows>
                <?php foreach ( $items as $i => $item ) : ?>
                    <div data-js-row class="estatein-pm-row">
                        <?php self::render_icon_picker( "estatein_pm[{$key}][{$i}][icon]", (int) ( $item['icon'] ?? 0 ) ); ?>
                        <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][title]"
                               value="<?php echo esc_attr( (string) ( $item['title'] ?? '' ) ); ?>"
                               placeholder="<?php esc_attr_e( 'Title', 'estatein' ); ?>">
                        <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][subtitle]"
                               value="<?php echo esc_attr( (string) ( $item['subtitle'] ?? '' ) ); ?>"
                               placeholder="<?php esc_attr_e( 'Subtitle / value', 'estatein' ); ?>">
                        <input type="url" name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][link_url]"
                               value="<?php echo esc_attr( (string) ( $item['link_url'] ?? '' ) ); ?>"
                               placeholder="<?php esc_attr_e( 'Link URL (optional)', 'estatein' ); ?>">
                        <button type="button" class="button-link" data-js-remove>✕</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <template data-js-template>
                <div data-js-row class="estatein-pm-row">
                    <?php self::render_icon_picker( "estatein_pm[{$key}][__INDEX__][icon]", 0 ); ?>
                    <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][title]"
                           placeholder="<?php esc_attr_e( 'Title', 'estatein' ); ?>">
                    <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][subtitle]"
                           placeholder="<?php esc_attr_e( 'Subtitle / value', 'estatein' ); ?>">
                    <input type="url" name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][link_url]"
                           placeholder="<?php esc_attr_e( 'Link URL (optional)', 'estatein' ); ?>">
                    <button type="button" class="button-link" data-js-remove>✕</button>
                </div>
            </template>
            <p><button type="button" class="button button-secondary" data-js-add>+ <?php esc_html_e( 'Add Item', 'estatein' ); ?></button></p>
        </div>
        <?php
    }

    // ──────────────────────────────────────────────────────────────────────
    // About (page-about.php)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Renders the About (page-about.php) field group.
     *
     * Sections: Hero/Journey, Journey Stats, Values, Achievements,
     * Process steps, Team intro, Clients intro.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The page being edited.
     * @return void
     */
    private static function render_about( WP_Post $post ): void {
        $id = $post->ID;
        ?>
        <h3><?php esc_html_e( 'Hero / Journey', 'estatein' ); ?></h3>
        <?php
        self::text_input( $id, 'hero_title', __( 'Hero Title (H1)', 'estatein' ), 'Our Journey' );
        self::textarea_input( $id, 'hero_body', __( 'Hero Body', 'estatein' ), 4 );

        echo '<h3>' . esc_html__( 'Journey Stats (up to 3)', 'estatein' ) . '</h3>';
        self::render_stats_repeater( $id, 'journey_stats', 3 );

        echo '<h3>' . esc_html__( 'Values Section', 'estatein' ) . '</h3>';
        self::text_input( $id, 'values_title', __( 'Section Title', 'estatein' ) );
        self::textarea_input( $id, 'values_body', __( 'Section Body', 'estatein' ), 2 );
        self::render_value_repeater( $id, 'values' );

        echo '<h3>' . esc_html__( 'Achievements Section', 'estatein' ) . '</h3>';
        self::text_input( $id, 'achievements_title', __( 'Section Title', 'estatein' ) );
        self::render_achievement_repeater( $id, 'achievements' );

        echo '<h3>' . esc_html__( 'Process Section', 'estatein' ) . '</h3>';
        self::text_input( $id, 'process_title', __( 'Section Title', 'estatein' ) );
        self::textarea_input( $id, 'process_body', __( 'Section Body', 'estatein' ), 2 );
        self::render_step_repeater( $id, 'process_steps' );

        echo '<h3>' . esc_html__( 'Team Section', 'estatein' ) . '</h3>';
        self::text_input( $id, 'team_title', __( 'Section Title', 'estatein' ) );
        self::textarea_input( $id, 'team_body', __( 'Section Body', 'estatein' ), 2 );

        echo '<h3>' . esc_html__( 'Clients Section', 'estatein' ) . '</h3>';
        self::text_input( $id, 'clients_title', __( 'Section Title', 'estatein' ) );
        self::textarea_input( $id, 'clients_body', __( 'Section Body', 'estatein' ), 2 );

    }

    /**
     * Persists the About template's meta.
     *
     * @since 0.1.0
     *
     * @param int $post_id The page ID.
     * @return void
     */
    private static function save_about( int $post_id ): void {
        foreach (
            [ 'values_title', 'achievements_title', 'process_title', 'team_title', 'clients_title' ]
            as $k
        ) {
            self::save_text( $post_id, $k );
        }

        foreach (
            [ 'values_body', 'process_body', 'team_body', 'clients_body' ]
            as $k
        ) {
            self::save_textarea( $post_id, $k );
        }

        self::save_stats( $post_id, 'journey_stats' );
        self::save_items( $post_id, 'values',        [ 'icon' => 'int', 'title' => 'text', 'body' => 'textarea' ] );
        self::save_items( $post_id, 'achievements',  [ 'value' => 'text', 'title' => 'text', 'body' => 'textarea' ] );
        self::save_items( $post_id, 'process_steps', [ 'step_label' => 'text', 'title' => 'text', 'body' => 'textarea' ] );
    }

    /**
     * Renders the "Values" repeater (About).
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @return void
     */
    private static function render_value_repeater( int $post_id, string $key ): void {
        $items = get_post_meta( $post_id, $key, true );
        $items = is_array( $items ) ? $items : [];
        if ( empty( $items ) ) {
            $items = [ [ 'icon' => 0, 'title' => '', 'body' => '' ] ];
        }
        ?>
        <div data-js="repeater">
            <div data-js-rows>
                <?php foreach ( $items as $i => $it ) : ?>
                    <div data-js-row class="estatein-pm-row">
                        <?php self::render_icon_picker( "estatein_pm[{$key}][{$i}][icon]", (int) ( $it['icon'] ?? 0 ) ); ?>
                        <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][title]" value="<?php echo esc_attr( (string) ( $it['title'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Title', 'estatein' ); ?>">
                        <textarea name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][body]" rows="2" placeholder="<?php esc_attr_e( 'Body', 'estatein' ); ?>"><?php echo esc_textarea( (string) ( $it['body'] ?? '' ) ); ?></textarea>
                        <button type="button" class="button-link" data-js-remove>✕</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <template data-js-template>
                <div data-js-row class="estatein-pm-row">
                    <?php self::render_icon_picker( "estatein_pm[{$key}][__INDEX__][icon]", 0 ); ?>
                    <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][title]" placeholder="<?php esc_attr_e( 'Title', 'estatein' ); ?>">
                    <textarea name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][body]" rows="2" placeholder="<?php esc_attr_e( 'Body', 'estatein' ); ?>"></textarea>
                    <button type="button" class="button-link" data-js-remove>✕</button>
                </div>
            </template>
            <p><button type="button" class="button button-secondary" data-js-add>+ <?php esc_html_e( 'Add Value', 'estatein' ); ?></button></p>
        </div>
        <?php
    }

    /**
     * Renders the "Achievements" repeater (About).
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @return void
     */
    private static function render_achievement_repeater( int $post_id, string $key ): void {
        $items = get_post_meta( $post_id, $key, true );
        $items = is_array( $items ) ? $items : [];
        if ( empty( $items ) ) {
            $items = [ [ 'value' => '', 'title' => '', 'body' => '' ] ];
        }
        ?>
        <div data-js="repeater">
            <div data-js-rows>
                <?php foreach ( $items as $i => $it ) : ?>
                    <div data-js-row class="estatein-pm-row">
                        <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][value]" value="<?php echo esc_attr( (string) ( $it['value'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Big number (e.g. 3+)', 'estatein' ); ?>">
                        <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][title]" value="<?php echo esc_attr( (string) ( $it['title'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Title', 'estatein' ); ?>">
                        <textarea name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][body]" rows="2" placeholder="<?php esc_attr_e( 'Body', 'estatein' ); ?>"><?php echo esc_textarea( (string) ( $it['body'] ?? '' ) ); ?></textarea>
                        <button type="button" class="button-link" data-js-remove>✕</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <template data-js-template>
                <div data-js-row class="estatein-pm-row">
                    <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][value]" placeholder="<?php esc_attr_e( 'Big number (e.g. 3+)', 'estatein' ); ?>">
                    <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][title]" placeholder="<?php esc_attr_e( 'Title', 'estatein' ); ?>">
                    <textarea name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][body]" rows="2" placeholder="<?php esc_attr_e( 'Body', 'estatein' ); ?>"></textarea>
                    <button type="button" class="button-link" data-js-remove>✕</button>
                </div>
            </template>
            <p><button type="button" class="button button-secondary" data-js-add>+ <?php esc_html_e( 'Add Achievement', 'estatein' ); ?></button></p>
        </div>
        <?php
    }

    /**
     * Renders the "Process steps" repeater (About).
     *
     * @since 0.1.0
     *
     * @param int    $post_id The page ID.
     * @param string $key     Meta key.
     * @return void
     */
    private static function render_step_repeater( int $post_id, string $key ): void {
        $items = get_post_meta( $post_id, $key, true );
        $items = is_array( $items ) ? $items : [];
        if ( empty( $items ) ) {
            $items = [ [ 'step_label' => '', 'title' => '', 'body' => '' ] ];
        }
        ?>
        <div data-js="repeater">
            <div data-js-rows>
                <?php foreach ( $items as $i => $it ) : ?>
                    <div data-js-row class="estatein-pm-row">
                        <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][step_label]" value="<?php echo esc_attr( (string) ( $it['step_label'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Step 01', 'estatein' ); ?>">
                        <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][title]" value="<?php echo esc_attr( (string) ( $it['title'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Title', 'estatein' ); ?>">
                        <textarea name="estatein_pm[<?php echo esc_attr( $key ); ?>][<?php echo (int) $i; ?>][body]" rows="2" placeholder="<?php esc_attr_e( 'Body', 'estatein' ); ?>"><?php echo esc_textarea( (string) ( $it['body'] ?? '' ) ); ?></textarea>
                        <button type="button" class="button-link" data-js-remove>✕</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <template data-js-template>
                <div data-js-row class="estatein-pm-row">
                    <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][step_label]" placeholder="<?php esc_attr_e( 'Step 01', 'estatein' ); ?>">
                    <input type="text" name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][title]" placeholder="<?php esc_attr_e( 'Title', 'estatein' ); ?>">
                    <textarea name="estatein_pm[<?php echo esc_attr( $key ); ?>][__INDEX__][body]" rows="2" placeholder="<?php esc_attr_e( 'Body', 'estatein' ); ?>"></textarea>
                    <button type="button" class="button-link" data-js-remove>✕</button>
                </div>
            </template>
            <p><button type="button" class="button button-secondary" data-js-add>+ <?php esc_html_e( 'Add Step', 'estatein' ); ?></button></p>
        </div>
        <?php
    }

    // ──────────────────────────────────────────────────────────────────────
    // Services (page-services.php)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Renders the Services (page-services.php) field group.
     *
     * Sections: Hero, Quick-Jump Band, and title/body intros for the 3
     * service-category grids (Unlock Value / Effortless Management /
     * Smart Investments) — services themselves live in the `service` CPT
     * and are categorised via the `service_category` taxonomy.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The page being edited.
     * @return void
     */
    private static function render_services( WP_Post $post ): void {
        $id = $post->ID;
        ?>
        <h3><?php esc_html_e( 'Hero', 'estatein' ); ?></h3>
        <?php
        self::text_input( $id, 'hero_title', __( 'Hero Title (H1)', 'estatein' ), 'Elevate Your Real Estate Experience' );
        self::textarea_input( $id, 'hero_body', __( 'Hero Body', 'estatein' ), 3 );

        echo '<h3>' . esc_html__( 'Quick-Jump Band (optional, up to 4)', 'estatein' ) . '</h3>';
        self::render_quick_jump_repeater( $id, 'quick_jump_band', 4 );

        echo '<h3>' . esc_html__( 'Category Sections', 'estatein' ) . '</h3>';
        echo '<p class="description">' . esc_html__( 'Titles + bodies that introduce each of the 3 service-category grids.', 'estatein' ) . '</p>';

        // unlock-value.
        self::text_input( $id, 'cat_unlock_value_title', __( 'Unlock Value — Title', 'estatein' ) );
        self::textarea_input( $id, 'cat_unlock_value_body', __( 'Unlock Value — Body', 'estatein' ), 2 );

        // effortless-management.
        self::text_input( $id, 'cat_effortless_management_title', __( 'Effortless Management — Title', 'estatein' ) );
        self::textarea_input( $id, 'cat_effortless_management_body', __( 'Effortless Management — Body', 'estatein' ), 2 );

        // smart-investments.
        self::text_input( $id, 'cat_smart_investments_title', __( 'Smart Investments — Title', 'estatein' ) );
        self::textarea_input( $id, 'cat_smart_investments_body', __( 'Smart Investments — Body', 'estatein' ), 2 );

    }

    /**
     * Persists the Services template's meta.
     *
     * @since 0.1.0
     *
     * @param int $post_id The page ID.
     * @return void
     */
    private static function save_services( int $post_id ): void {
        foreach (
            [ 'cat_unlock_value_title', 'cat_effortless_management_title', 'cat_smart_investments_title' ]
            as $k
        ) {
            self::save_text( $post_id, $k );
        }

        foreach (
            [ 'cat_unlock_value_body', 'cat_effortless_management_body', 'cat_smart_investments_body' ]
            as $k
        ) {
            self::save_textarea( $post_id, $k );
        }

        self::save_items( $post_id, 'quick_jump_band', [
            'icon'     => 'int',
            'title'    => 'text',
            'subtitle' => 'text',
            'link_url' => 'url',
        ] );
    }

    // ──────────────────────────────────────────────────────────────────────
    // Contact (page-contact.php)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Renders the Contact (page-contact.php) field group.
     *
     * Sections: Hero, Quick-Jump Band (contact methods), Offices intro,
     * "Explore Estatein World" gallery (multi-image picker).
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The page being edited.
     * @return void
     */
    private static function render_contact( WP_Post $post ): void {
        $id = $post->ID;
        ?>
        <h3><?php esc_html_e( 'Hero', 'estatein' ); ?></h3>
        <?php
        self::text_input( $id, 'hero_title', __( 'Hero Title (H1)', 'estatein' ), 'Get In Touch with Estatein' );
        self::textarea_input( $id, 'hero_body', __( 'Hero Body', 'estatein' ), 3 );

        echo '<h3>' . esc_html__( 'Quick-Jump Band — Contact Methods (up to 4)', 'estatein' ) . '</h3>';
        echo '<p class="description">' . esc_html__( 'Use this for the 4-icon contact methods strip (email, phone, chat, whatsapp).', 'estatein' ) . '</p>';
        self::render_quick_jump_repeater( $id, 'quick_jump_band', 4 );

        echo '<h3>' . esc_html__( 'Offices Section', 'estatein' ) . '</h3>';
        self::text_input( $id, 'offices_title', __( 'Section Title', 'estatein' ) );
        self::textarea_input( $id, 'offices_body', __( 'Section Body', 'estatein' ), 2 );

        echo '<h3>' . esc_html__( '"Explore Estatein World" Gallery', 'estatein' ) . '</h3>';
        self::text_input( $id, 'gallery_title', __( 'Section Title', 'estatein' ) );
        self::textarea_input( $id, 'gallery_body', __( 'Section Body', 'estatein' ), 2 );

        // Multi-image picker stores as a comma-separated ID list — same pattern as PropertyMeta gallery.
        $gallery_ids = get_post_meta( $id, 'gallery_images', true );
        $gallery_ids = is_array( $gallery_ids ) ? array_map( 'absint', $gallery_ids ) : [];
        ?>
        <div class="estatein-gallery-picker" data-js="gallery-picker">
            <input type="hidden" name="estatein_pm[gallery_images]" data-js-value value="<?php echo esc_attr( implode( ',', $gallery_ids ) ); ?>">
            <div class="estatein-gallery-picker__thumbs" data-js-thumbs>
                <?php foreach ( $gallery_ids as $aid ) :
                    $thumb = wp_get_attachment_image_url( $aid, 'thumbnail' );
                    if ( ! $thumb ) {
                        continue;
                    }
                ?>
                    <div class="estatein-gallery-picker__thumb" data-id="<?php echo esc_attr( (string) $aid ); ?>">
                        <img src="<?php echo esc_url( $thumb ); ?>" alt="">
                    </div>
                <?php endforeach; ?>
            </div>
            <p>
                <button type="button" class="button button-secondary" data-js-open><?php esc_html_e( 'Select Images', 'estatein' ); ?></button>
                <button type="button" class="button-link" data-js-clear><?php esc_html_e( 'Clear', 'estatein' ); ?></button>
            </p>
        </div>
        <?php

    }

    /**
     * Persists the Contact template's meta.
     *
     * `gallery_images` arrives as a comma-separated string inside
     * `estatein_pm[gallery_images]`; it's normalised to an int list here
     * rather than via `save_id_list` (which reads a top-level key).
     *
     * @since 0.1.0
     *
     * @param int $post_id The page ID.
     * @return void
     */
    private static function save_contact( int $post_id ): void {
        self::save_text( $post_id, 'offices_title' );
        self::save_text( $post_id, 'gallery_title' );
        self::save_textarea( $post_id, 'offices_body' );
        self::save_textarea( $post_id, 'gallery_body' );
        self::save_items( $post_id, 'quick_jump_band', [
            'icon'     => 'int',
            'title'    => 'text',
            'subtitle' => 'text',
            'link_url' => 'url',
        ] );

        $raw = isset( $_POST['estatein_pm']['gallery_images'] )
            ? sanitize_text_field( wp_unslash( $_POST['estatein_pm']['gallery_images'] ) )
            : '';
        $ids = $raw === ''
            ? []
            : array_values( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) );
        update_post_meta( $post_id, 'gallery_images', $ids );
    }
}
