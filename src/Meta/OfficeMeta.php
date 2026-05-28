<?php
/**
 * Office metabox — address, phone, email, hours, map URL.
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Meta;

use WP_Post;

/**
 * Renders and persists the Office CPT's custom fields.
 *
 * Fields: address, phone, email, hours, map_url.
 *
 * @since 0.1.0
 */
final class OfficeMeta {

    /**
     * Nonce action for the office metabox save handler.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_ACTION = 'estatein_office_meta';

    /**
     * Nonce field name posted with the metabox form.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_FIELD = 'estatein_office_meta_nonce';

    /**
     * Registers the metabox on the Office edit screen.
     *
     * Hooked on `add_meta_boxes_office` from Theme::init.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register(): void {
        add_meta_box(
            'estatein_office',
            __( 'Office Details', 'estatein' ),
            [ self::class, 'render' ],
            'office',
            'normal',
            'high'
        );
    }

    /**
     * Renders the metabox HTML.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The current Office post.
     * @return void
     */
    public static function render( WP_Post $post ): void {
        wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

        $address = (string) get_post_meta( $post->ID, 'address', true );
        $phone   = (string) get_post_meta( $post->ID, 'phone', true );
        $email   = (string) get_post_meta( $post->ID, 'email', true );
        $hours   = (string) get_post_meta( $post->ID, 'hours', true );
        $map_url = (string) get_post_meta( $post->ID, 'map_url', true );
        ?>
        <p>
            <label for="estatein-address"><strong><?php esc_html_e( 'Address', 'estatein' ); ?></strong></label><br>
            <textarea id="estatein-address" name="estatein_address" rows="2" class="large-text"><?php echo esc_textarea( $address ); ?></textarea>
        </p>
        <p>
            <label for="estatein-phone"><strong><?php esc_html_e( 'Phone', 'estatein' ); ?></strong></label><br>
            <input type="text" id="estatein-phone" name="estatein_phone" value="<?php echo esc_attr( $phone ); ?>" class="regular-text">
        </p>
        <p>
            <label for="estatein-email"><strong><?php esc_html_e( 'Email', 'estatein' ); ?></strong></label><br>
            <input type="email" id="estatein-email" name="estatein_email" value="<?php echo esc_attr( $email ); ?>" class="regular-text">
        </p>
        <p>
            <label for="estatein-hours"><strong><?php esc_html_e( 'Hours', 'estatein' ); ?></strong></label><br>
            <input type="text" id="estatein-hours" name="estatein_hours" value="<?php echo esc_attr( $hours ); ?>" class="large-text"
                   placeholder="<?php esc_attr_e( 'Mon–Fri 9am–5pm', 'estatein' ); ?>">
        </p>
        <p>
            <label for="estatein-map"><strong><?php esc_html_e( 'Map URL', 'estatein' ); ?></strong></label><br>
            <input type="url" id="estatein-map" name="estatein_map_url" value="<?php echo esc_attr( $map_url ); ?>" class="large-text"
                   placeholder="https://maps.google.com/?q=...">
        </p>
        <?php
    }

    /**
     * Sanitises and persists the posted fields.
     *
     * Hooked on `save_post_office` from Theme::init.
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

        $address = isset( $_POST['estatein_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['estatein_address'] ) ) : '';
        $phone   = isset( $_POST['estatein_phone'] )   ? sanitize_text_field( wp_unslash( $_POST['estatein_phone'] ) )       : '';
        $email   = isset( $_POST['estatein_email'] )   ? sanitize_email( wp_unslash( $_POST['estatein_email'] ) )             : '';
        $hours   = isset( $_POST['estatein_hours'] )   ? sanitize_text_field( wp_unslash( $_POST['estatein_hours'] ) )       : '';
        $map_url = isset( $_POST['estatein_map_url'] ) ? esc_url_raw( wp_unslash( $_POST['estatein_map_url'] ) )              : '';

        update_post_meta( $post_id, 'address', $address );
        update_post_meta( $post_id, 'phone',   $phone );
        update_post_meta( $post_id, 'email',   $email );
        update_post_meta( $post_id, 'hours',   $hours );
        update_post_meta( $post_id, 'map_url', $map_url );
    }
}
