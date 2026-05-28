<?php
/**
 * Client metabox — logo, area_label, tag, rating, quote.
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Meta;

use WP_Post;

/**
 * Renders and persists the Client CPT's custom fields.
 *
 * Fields: logo (attachment ID), area_label, tag, rating (1–5), quote.
 *
 * @since 0.1.0
 */
final class ClientMeta {

    /**
     * Nonce action for the client metabox save handler.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_ACTION = 'estatein_client_meta';

    /**
     * Nonce field name posted with the metabox form.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_FIELD = 'estatein_client_meta_nonce';

    /**
     * Registers the metabox on the Client edit screen.
     *
     * Hooked on `add_meta_boxes_client` from Theme::init.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register(): void {
        add_meta_box(
            'estatein_client',
            __( 'Client Details', 'estatein' ),
            [ self::class, 'render' ],
            'client',
            'normal',
            'high'
        );
    }

    /**
     * Renders the metabox HTML.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The current Client post.
     * @return void
     */
    public static function render( WP_Post $post ): void {
        wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

        $logo       = (int) get_post_meta( $post->ID, 'logo', true );
        $area_label = (string) get_post_meta( $post->ID, 'area_label', true );
        $tag        = (string) get_post_meta( $post->ID, 'tag', true );
        $rating     = (string) get_post_meta( $post->ID, 'rating', true );
        $quote      = (string) get_post_meta( $post->ID, 'quote', true );

        $thumb = $logo ? wp_get_attachment_image_url( $logo, 'thumbnail' ) : '';
        ?>
        <div class="estatein-meta-field">
            <label><strong><?php esc_html_e( 'Logo', 'estatein' ); ?></strong></label><br>
            <div class="estatein-image-picker" data-js="image-picker">
                <input type="hidden" name="estatein_logo" data-js-value value="<?php echo esc_attr( (string) $logo ); ?>">
                <div class="estatein-image-picker__preview" data-js-preview>
                    <?php if ( $thumb ) : ?><img src="<?php echo esc_url( $thumb ); ?>" alt=""><?php endif; ?>
                </div>
                <p>
                    <button type="button" class="button button-secondary" data-js-open><?php esc_html_e( 'Select Image', 'estatein' ); ?></button>
                    <button type="button" class="button-link" data-js-clear><?php esc_html_e( 'Clear', 'estatein' ); ?></button>
                </p>
            </div>
        </div>
        <p>
            <label for="estatein-area-label"><strong><?php esc_html_e( 'Area Label', 'estatein' ); ?></strong></label><br>
            <input type="text" id="estatein-area-label" name="estatein_area_label" value="<?php echo esc_attr( $area_label ); ?>" class="regular-text"
                   placeholder="<?php esc_attr_e( 'e.g. Area Sold', 'estatein' ); ?>">
        </p>
        <p>
            <label for="estatein-tag"><strong><?php esc_html_e( 'Category Tag', 'estatein' ); ?></strong></label><br>
            <input type="text" id="estatein-tag" name="estatein_tag" value="<?php echo esc_attr( $tag ); ?>" class="regular-text"
                   placeholder="<?php esc_attr_e( 'e.g. Luxury Homes Development', 'estatein' ); ?>">
        </p>
        <p>
            <label for="estatein-client-rating"><strong><?php esc_html_e( 'Rating (1–5)', 'estatein' ); ?></strong></label><br>
            <input type="number" id="estatein-client-rating" name="estatein_rating" value="<?php echo esc_attr( $rating ); ?>" min="1" max="5">
        </p>
        <p>
            <label for="estatein-client-quote"><strong><?php esc_html_e( 'Quote', 'estatein' ); ?></strong></label><br>
            <textarea id="estatein-client-quote" name="estatein_quote" rows="4" class="large-text"><?php echo esc_textarea( $quote ); ?></textarea>
        </p>
        <?php
    }

    /**
     * Sanitises and persists the posted fields.
     *
     * Hooked on `save_post_client` from Theme::init.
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

        $logo       = isset( $_POST['estatein_logo'] )       ? absint( wp_unslash( $_POST['estatein_logo'] ) )                              : 0;
        $area_label = isset( $_POST['estatein_area_label'] ) ? sanitize_text_field( wp_unslash( $_POST['estatein_area_label'] ) )           : '';
        $tag        = isset( $_POST['estatein_tag'] )        ? sanitize_text_field( wp_unslash( $_POST['estatein_tag'] ) )                  : '';
        $rating     = isset( $_POST['estatein_rating'] )     ? max( 0, min( 5, absint( wp_unslash( $_POST['estatein_rating'] ) ) ) )         : 0;
        $quote      = isset( $_POST['estatein_quote'] )      ? sanitize_textarea_field( wp_unslash( $_POST['estatein_quote'] ) )            : '';

        update_post_meta( $post_id, 'logo',       $logo );
        update_post_meta( $post_id, 'area_label', $area_label );
        update_post_meta( $post_id, 'tag',        $tag );
        update_post_meta( $post_id, 'rating',     $rating );
        update_post_meta( $post_id, 'quote',      $quote );
    }
}
