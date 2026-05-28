<?php
/**
 * Property metaboxes — basic facts, features, gallery, pricing breakdown.
 *
 * Each metabox renders + saves via its own pair of methods. The whole
 * file grows across tasks 5.1 → 5.6.
 *
 * @package    Estatein
 * @subpackage Meta
 * @since      0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Meta;

use WP_Post;

/**
 * Registers and persists all metaboxes on the Property edit screen.
 *
 * Renders the metabox set for the Property CPT and dispatches a single
 * nonce-protected save handler from `save_post_property` to per-section
 * savers. Wired by Theme::init.
 *
 * @since 0.1.0
 */
final class PropertyMeta {

    /**
     * Nonce action used by every PropertyMeta metabox.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_ACTION = 'estatein_property_meta';

    /**
     * Nonce field name posted by every PropertyMeta metabox.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_FIELD = 'estatein_property_meta_nonce';

    /**
     * Pricing breakdown category keys.
     *
     * Each key is a sub-array of the `pricing_breakdown` meta value and
     * renders as its own tab on the Property Detail page. The order here
     * is the order tabs render in. Human-readable labels live in
     * render_pricing() so they can pass through __() with literal strings.
     *
     * @since 0.1.0
     * @var array<int,string>
     */
    private const PRICING_CATEGORIES = [
        'additional_fees',
        'monthly_costs',
        'total_loan',
        'monthly_expenses',
    ];

    /**
     * Registers all metaboxes on the Property edit screen.
     *
     * Runs on `add_meta_boxes_property`.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register(): void {
        add_meta_box(
            'estatein_property_basic',
            __( 'Property Details', 'estatein' ),
            [ self::class, 'render_basic' ],
            'property',
            'normal',
            'high'
        );

        add_meta_box(
            'estatein_property_features',
            __( 'Key Features', 'estatein' ),
            [ self::class, 'render_features' ],
            'property',
            'normal',
            'default'
        );

        add_meta_box(
            'estatein_property_gallery',
            __( 'Property Gallery', 'estatein' ),
            [ self::class, 'render_gallery' ],
            'property',
            'side',
            'default'
        );

        add_meta_box(
            'estatein_property_pricing',
            __( 'Pricing Breakdown', 'estatein' ),
            [ self::class, 'render_pricing' ],
            'property',
            'normal',
            'low'
        );
    }

    /**
     * Master save dispatcher — called once per save_post for the property CPT.
     *
     * Verifies nonce + capabilities, then delegates to per-section savers.
     * Runs on `save_post_property`.
     *
     * @since 0.1.0
     *
     * @param int     $post_id Post ID being saved.
     * @param WP_Post $post    Post object being saved.
     * @return void
     */
    public static function save( int $post_id, WP_Post $post ): void {
        // Skip autosaves / revisions.
        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
            return;
        }
        // Verify nonce.
        if ( ! isset( $_POST[ self::NONCE_FIELD ] )
            || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION )
        ) {
            return;
        }
        // Capability check.
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        self::save_basic( $post_id );
        self::save_features( $post_id );
        self::save_gallery( $post_id );
        self::save_pricing( $post_id );
    }

    // ──────────────────────────────────────────────────────────────────────
    // Basic metabox (price, beds, baths, area, year, location_label)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Renders the "Property Details" metabox.
     *
     * Outputs price, location label, bedrooms, bathrooms, area, and build
     * year inputs, plus the shared nonce field consumed by self::save().
     *
     * @since 0.1.0
     *
     * @param WP_Post $post Current property post.
     * @return void
     */
    public static function render_basic( WP_Post $post ): void {
        wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

        $price          = (string) get_post_meta( $post->ID, 'price', true );
        $location_label = (string) get_post_meta( $post->ID, 'location_label', true );
        $bedrooms       = (string) get_post_meta( $post->ID, 'bedrooms', true );
        $bathrooms      = (string) get_post_meta( $post->ID, 'bathrooms', true );
        $area_sqft      = (string) get_post_meta( $post->ID, 'area_sqft', true );
        $build_year     = (string) get_post_meta( $post->ID, 'build_year', true );
        ?>
        <div class="estatein-meta">
            <p>
                <label for="estatein-price"><strong><?php esc_html_e( 'Price (USD)', 'estatein' ); ?></strong></label><br>
                <input type="number" id="estatein-price" name="estatein_price"
                       value="<?php echo esc_attr( $price ); ?>" min="0" step="1000" class="regular-text">
                <span class="description"><?php esc_html_e( 'Whole dollars, no symbols.', 'estatein' ); ?></span>
            </p>
            <p>
                <label for="estatein-location-label"><strong><?php esc_html_e( 'Location Label', 'estatein' ); ?></strong></label><br>
                <input type="text" id="estatein-location-label" name="estatein_location_label"
                       value="<?php echo esc_attr( $location_label ); ?>" class="large-text"
                       placeholder="<?php esc_attr_e( 'Coastal Escapes • Where Waves Beckon', 'estatein' ); ?>">
                <span class="description"><?php esc_html_e( 'Short tagline shown above the property title.', 'estatein' ); ?></span>
            </p>
            <div class="estatein-meta__row">
                <p>
                    <label for="estatein-bedrooms"><strong><?php esc_html_e( 'Bedrooms', 'estatein' ); ?></strong></label><br>
                    <input type="number" id="estatein-bedrooms" name="estatein_bedrooms"
                           value="<?php echo esc_attr( $bedrooms ); ?>" min="0" max="20">
                </p>
                <p>
                    <label for="estatein-bathrooms"><strong><?php esc_html_e( 'Bathrooms', 'estatein' ); ?></strong></label><br>
                    <input type="number" id="estatein-bathrooms" name="estatein_bathrooms"
                           value="<?php echo esc_attr( $bathrooms ); ?>" min="0" max="20">
                </p>
                <p>
                    <label for="estatein-area"><strong><?php esc_html_e( 'Area (sq ft)', 'estatein' ); ?></strong></label><br>
                    <input type="number" id="estatein-area" name="estatein_area_sqft"
                           value="<?php echo esc_attr( $area_sqft ); ?>" min="0" step="50">
                </p>
                <p>
                    <label for="estatein-year"><strong><?php esc_html_e( 'Build Year', 'estatein' ); ?></strong></label><br>
                    <input type="number" id="estatein-year" name="estatein_build_year"
                           value="<?php echo esc_attr( $build_year ); ?>" min="1800" max="2100">
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Persists the "Property Details" metabox fields.
     *
     * @since 0.1.0
     *
     * @param int $post_id Post ID being saved.
     * @return void
     */
    private static function save_basic( int $post_id ): void {
        $price          = isset( $_POST['estatein_price'] )          ? absint( wp_unslash( $_POST['estatein_price'] ) )                       : 0;
        $location_label = isset( $_POST['estatein_location_label'] ) ? sanitize_text_field( wp_unslash( $_POST['estatein_location_label'] ) ) : '';
        $bedrooms       = isset( $_POST['estatein_bedrooms'] )       ? absint( wp_unslash( $_POST['estatein_bedrooms'] ) )                    : 0;
        $bathrooms      = isset( $_POST['estatein_bathrooms'] )      ? absint( wp_unslash( $_POST['estatein_bathrooms'] ) )                   : 0;
        $area_sqft      = isset( $_POST['estatein_area_sqft'] )      ? absint( wp_unslash( $_POST['estatein_area_sqft'] ) )                   : 0;
        $build_year     = isset( $_POST['estatein_build_year'] )     ? absint( wp_unslash( $_POST['estatein_build_year'] ) )                  : 0;

        update_post_meta( $post_id, 'price',          $price );
        update_post_meta( $post_id, 'location_label', $location_label );
        update_post_meta( $post_id, 'bedrooms',       $bedrooms );
        update_post_meta( $post_id, 'bathrooms',      $bathrooms );
        update_post_meta( $post_id, 'area_sqft',      $area_sqft );
        update_post_meta( $post_id, 'build_year',     $build_year );
    }

    // ──────────────────────────────────────────────────────────────────────
    // Features list (repeating text)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Renders the "Key Features" metabox — a flat text repeater.
     *
     * Outputs one input per existing feature plus an "Add Feature" button.
     * Always renders at least one (blank) row so the UI is usable on new
     * properties. Add/remove behaviour is wired in admin-pricing.js.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post Current property post.
     * @return void
     */
    public static function render_features( WP_Post $post ): void {
        $features = get_post_meta( $post->ID, 'features', true );
        $features = is_array( $features ) ? array_values( array_filter( $features ) ) : [];
        if ( empty( $features ) ) {
            $features = [ '' ]; // Always one blank row.
        }
        ?>
        <div class="estatein-repeater" data-js="repeater">
            <div class="estatein-repeater__rows" data-js-rows>
                <?php foreach ( $features as $i => $feature ) : ?>
                    <div class="estatein-repeater__row" data-js-row>
                        <input type="text" name="estatein_features[]" value="<?php echo esc_attr( $feature ); ?>"
                               class="large-text" placeholder="<?php esc_attr_e( 'e.g. Expansive oceanfront views', 'estatein' ); ?>">
                        <button type="button" class="button-link estatein-repeater__remove" data-js-remove aria-label="<?php esc_attr_e( 'Remove feature', 'estatein' ); ?>">✕</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <p>
                <button type="button" class="button button-secondary" data-js-add>
                    + <?php esc_html_e( 'Add Feature', 'estatein' ); ?>
                </button>
            </p>
        </div>
        <?php
    }

    /**
     * Persists the "Key Features" repeater.
     *
     * Sanitises each submitted feature with sanitize_text_field() and
     * drops empty rows before saving.
     *
     * @since 0.1.0
     *
     * @param int $post_id Post ID being saved.
     * @return void
     */
    private static function save_features( int $post_id ): void {
        if ( ! isset( $_POST['estatein_features'] ) || ! is_array( $_POST['estatein_features'] ) ) {
            update_post_meta( $post_id, 'features', [] );
            return;
        }
        $features = array_map(
            'sanitize_text_field',
            array_map( 'wp_unslash', (array) $_POST['estatein_features'] )
        );
        $features = array_values( array_filter( $features, static fn( $f ) => '' !== trim( (string) $f ) ) );
        update_post_meta( $post_id, 'features', $features );
    }

    // ──────────────────────────────────────────────────────────────────────
    // Gallery (multi-image picker via WP media frame)
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Renders the "Property Gallery" metabox — a multi-image picker.
     *
     * Stores attachment IDs as a comma-separated list in a hidden input
     * that admin-pricing.js syncs with selections from wp.media. The
     * first image is treated as the gallery hero on the frontend.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post Current property post.
     * @return void
     */
    public static function render_gallery( WP_Post $post ): void {
        $ids = get_post_meta( $post->ID, 'gallery', true );
        $ids = is_array( $ids ) ? array_values( array_filter( array_map( 'absint', $ids ) ) ) : [];
        ?>
        <div class="estatein-gallery-picker" data-js="gallery-picker">
            <input type="hidden" name="estatein_gallery" data-js-value
                   value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">

            <div class="estatein-gallery-picker__thumbs" data-js-thumbs>
                <?php foreach ( $ids as $id ) : ?>
                    <?php $img = wp_get_attachment_image_url( $id, 'thumbnail' ); ?>
                    <?php if ( $img ) : ?>
                        <div class="estatein-gallery-picker__thumb" data-id="<?php echo esc_attr( (string) $id ); ?>">
                            <img src="<?php echo esc_url( $img ); ?>" alt="">
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <p>
                <button type="button" class="button button-secondary" data-js-open>
                    <?php esc_html_e( 'Select Images', 'estatein' ); ?>
                </button>
                <button type="button" class="button-link" data-js-clear>
                    <?php esc_html_e( 'Clear', 'estatein' ); ?>
                </button>
            </p>
            <p class="description">
                <?php esc_html_e( 'First image is the main hero in the property gallery.', 'estatein' ); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Persists the "Property Gallery" attachment IDs.
     *
     * Reads the comma-separated hidden input, coerces each token to a
     * positive integer, and drops invalid / zero IDs before saving.
     *
     * @since 0.1.0
     *
     * @param int $post_id Post ID being saved.
     * @return void
     */
    private static function save_gallery( int $post_id ): void {
        $raw = isset( $_POST['estatein_gallery'] ) ? sanitize_text_field( wp_unslash( $_POST['estatein_gallery'] ) ) : '';
        $ids = $raw === ''
            ? []
            : array_values( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) );
        update_post_meta( $post_id, 'gallery', $ids );
    }

    // ──────────────────────────────────────────────────────────────────────
    // Pricing breakdown (4 categories × N rows of {label, amount, description})
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Renders the "Pricing Breakdown" metabox.
     *
     * Outputs one collapsible <details> per pricing category from
     * self::PRICING_CATEGORIES, each containing a nested repeater of
     * {label, amount, description} rows plus an "Add Row" button.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post Current property post.
     * @return void
     */
    public static function render_pricing( WP_Post $post ): void {
        $data = get_post_meta( $post->ID, 'pricing_breakdown', true );
        $data = is_array( $data ) ? $data : [];

        // Translatable labels for each category — kept here (not in the
        // const) because __() requires a literal string for .pot extraction.
        $labels = [
            'additional_fees'  => __( 'Additional Fees', 'estatein' ),
            'monthly_costs'    => __( 'Monthly Costs', 'estatein' ),
            'total_loan'       => __( 'Total Loan Amount', 'estatein' ),
            'monthly_expenses' => __( 'Monthly Expenses', 'estatein' ),
        ];
        ?>
        <div class="estatein-pricing" data-js="pricing">
            <p class="description">
                <?php esc_html_e( 'Edit the pricing details shown on the Property Detail page. Each category renders as its own tab on the front-end.', 'estatein' ); ?>
            </p>

            <?php foreach ( self::PRICING_CATEGORIES as $cat_key ) : ?>
                <?php
                $rows = isset( $data[ $cat_key ] ) && is_array( $data[ $cat_key ] )
                    ? array_values( $data[ $cat_key ] )
                    : [];
                ?>
                <details class="estatein-pricing__cat" data-js-category="<?php echo esc_attr( $cat_key ); ?>" <?php echo empty( $rows ) ? '' : 'open'; ?>>
                    <summary><strong><?php echo esc_html( $labels[ $cat_key ] ); ?></strong> <span class="estatein-pricing__count">(<span data-js-count><?php echo count( $rows ); ?></span>)</span></summary>

                    <div class="estatein-pricing__rows" data-js-rows>
                        <?php foreach ( $rows as $i => $row ) : ?>
                            <?php self::render_pricing_row( $cat_key, $row, (string) $i ); ?>
                        <?php endforeach; ?>
                    </div>

                    <p>
                        <button type="button" class="button button-secondary" data-js-add>
                            + <?php esc_html_e( 'Add Row', 'estatein' ); ?>
                        </button>
                    </p>

                    <template data-js-template>
                        <?php self::render_pricing_row( $cat_key, [], '__INDEX__' ); ?>
                    </template>
                </details>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /**
     * Renders a single pricing-row triplet (label / amount / description).
     *
     * Used both for the live rows inside each category and for the
     * `<template>` element that admin-pricing.js clones when the user
     * clicks "Add Row". Each row gets an explicit index in its `name=`
     * attributes so PHP can collate all three fields back into the same
     * row on submit (an `[]` placeholder would auto-increment per field
     * and shred each row into three).
     *
     * @since 0.1.0
     *
     * @param string               $cat_key Pricing category key (one of self::PRICING_CATEGORIES).
     * @param array<string,string> $row     Existing row values; pass `[]` for an empty template row.
     * @param string               $index   Row index baked into the `name=` attribute. Pass an integer
     *                                      string for rendered rows and the literal `'__INDEX__'`
     *                                      placeholder for the `<template>` (JS rewrites it to a
     *                                      unique value when cloning).
     * @return void
     */
    private static function render_pricing_row( string $cat_key, array $row, string $index ): void {
        $label       = isset( $row['label'] )       ? (string) $row['label']       : '';
        $amount      = isset( $row['amount'] )      ? (string) $row['amount']      : '';
        $description = isset( $row['description'] ) ? (string) $row['description'] : '';
        $name        = "estatein_pricing[{$cat_key}][{$index}]";
        ?>
        <div class="estatein-pricing__row" data-js-row>
            <input type="text"   name="<?php echo esc_attr( $name ); ?>[label]"       value="<?php echo esc_attr( $label ); ?>"  placeholder="<?php esc_attr_e( 'Label', 'estatein' ); ?>"  class="estatein-pricing__label">
            <input type="number" name="<?php echo esc_attr( $name ); ?>[amount]"      value="<?php echo esc_attr( $amount ); ?>" placeholder="<?php esc_attr_e( 'Amount', 'estatein' ); ?>" min="0" step="1" class="estatein-pricing__amount">
            <input type="text"   name="<?php echo esc_attr( $name ); ?>[description]" value="<?php echo esc_attr( $description ); ?>" placeholder="<?php esc_attr_e( 'Description (optional)', 'estatein' ); ?>" class="estatein-pricing__desc">
            <button type="button" class="button-link estatein-pricing__remove" data-js-remove aria-label="<?php esc_attr_e( 'Remove row', 'estatein' ); ?>">✕</button>
        </div>
        <?php
    }

    /**
     * Persists the "Pricing Breakdown" nested repeater.
     *
     * Walks the four pricing categories from self::PRICING_CATEGORIES,
     * sanitises each submitted row to {label, amount, description},
     * drops fully-blank rows, and stores the result as a single
     * `pricing_breakdown` meta entry keyed by category.
     *
     * @since 0.1.0
     *
     * @param int $post_id Post ID being saved.
     * @return void
     */
    private static function save_pricing( int $post_id ): void {
        $raw = isset( $_POST['estatein_pricing'] ) && is_array( $_POST['estatein_pricing'] )
            ? wp_unslash( $_POST['estatein_pricing'] )
            : [];

        $clean = [];
        foreach ( self::PRICING_CATEGORIES as $cat_key ) {
            $rows = isset( $raw[ $cat_key ] ) && is_array( $raw[ $cat_key ] ) ? $raw[ $cat_key ] : [];
            $clean_rows = [];
            foreach ( $rows as $row ) {
                if ( ! is_array( $row ) ) {
                    continue;
                }
                $label       = isset( $row['label'] )       ? sanitize_text_field( (string) $row['label'] )       : '';
                $amount      = isset( $row['amount'] )      ? absint( (string) $row['amount'] )                   : 0;
                $description = isset( $row['description'] ) ? sanitize_text_field( (string) $row['description'] ) : '';
                // Skip fully-blank rows.
                if ( '' === $label && 0 === $amount && '' === $description ) {
                    continue;
                }
                $clean_rows[] = [
                    'label'       => $label,
                    'amount'      => $amount,
                    'description' => $description,
                ];
            }
            $clean[ $cat_key ] = $clean_rows;
        }

        update_post_meta( $post_id, 'pricing_breakdown', $clean );
    }
}
