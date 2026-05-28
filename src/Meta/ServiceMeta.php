<?php
/**
 * Service metabox — short description + icon (image attachment, SVG recommended).
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Meta;

use WP_Post;

/**
 * Renders and persists the Service CPT's custom fields.
 *
 * Fields: short_description, icon (attachment ID; SVG recommended — Safe SVG
 * is auto-activated by the theme so .svg uploads are allowed and sanitised).
 *
 * @since 0.1.0
 */
final class ServiceMeta {

    /**
     * Nonce action for the service metabox save handler.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_ACTION = 'estatein_service_meta';

    /**
     * Nonce field name posted with the metabox form.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_FIELD = 'estatein_service_meta_nonce';

    /**
     * Registers the metabox on the Service edit screen.
     *
     * Hooked on `add_meta_boxes_service` from Theme::init.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register(): void {
        add_meta_box(
            'estatein_service',
            __( 'Service Details', 'estatein' ),
            [ self::class, 'render' ],
            'service',
            'normal',
            'high'
        );
    }

    /**
     * Renders the metabox HTML.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The current Service post.
     * @return void
     */
    public static function render( WP_Post $post ): void {
        wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

        $short = (string) get_post_meta( $post->ID, 'short_description', true );
        $icon  = (int) get_post_meta( $post->ID, 'icon', true );
        $thumb = $icon ? wp_get_attachment_image_url( $icon, 'thumbnail' ) : '';
        ?>
        <p>
            <label for="estatein-short"><strong><?php esc_html_e( 'Short Description', 'estatein' ); ?></strong></label><br>
            <textarea id="estatein-short" name="estatein_short_description" rows="3" class="large-text"><?php echo esc_textarea( $short ); ?></textarea>
        </p>
        <div class="estatein-meta-field">
            <label><strong><?php esc_html_e( 'Icon (SVG recommended)', 'estatein' ); ?></strong></label><br>
            <div class="estatein-image-picker" data-js="image-picker">
                <input type="hidden" name="estatein_icon" data-js-value value="<?php echo esc_attr( (string) $icon ); ?>">
                <div class="estatein-image-picker__preview" data-js-preview>
                    <?php if ( $thumb ) : ?><img src="<?php echo esc_url( $thumb ); ?>" alt=""><?php endif; ?>
                </div>
                <p>
                    <button type="button" class="button button-secondary" data-js-open><?php esc_html_e( 'Select Image', 'estatein' ); ?></button>
                    <button type="button" class="button-link" data-js-clear><?php esc_html_e( 'Clear', 'estatein' ); ?></button>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Sanitises and persists the posted fields.
     *
     * Hooked on `save_post_service` from Theme::init.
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

        $short = isset( $_POST['estatein_short_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['estatein_short_description'] ) ) : '';
        $icon  = isset( $_POST['estatein_icon'] )              ? absint( wp_unslash( $_POST['estatein_icon'] ) )                              : 0;

        update_post_meta( $post_id, 'short_description', $short );
        update_post_meta( $post_id, 'icon',              $icon );
    }
}
