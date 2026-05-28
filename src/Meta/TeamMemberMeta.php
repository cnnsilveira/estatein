<?php
/**
 * Team Member metabox — role + 4 social URLs. Photo uses featured image.
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Meta;

use WP_Post;

/**
 * Renders and persists the Team Member CPT's custom fields.
 *
 * Fields: role, social_facebook, social_twitter, social_linkedin, social_instagram.
 * The team member's photo is the WP featured image (not a custom field).
 *
 * @since 0.1.0
 */
final class TeamMemberMeta {

    /**
     * Nonce action for the team-member metabox save handler.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_ACTION = 'estatein_team_meta';

    /**
     * Nonce field name posted with the metabox form.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_FIELD = 'estatein_team_meta_nonce';

    /**
     * Registers the metabox on the Team Member edit screen.
     *
     * Hooked on `add_meta_boxes_team_member` from Theme::init.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register(): void {
        add_meta_box(
            'estatein_team_member',
            __( 'Team Member Details', 'estatein' ),
            [ self::class, 'render' ],
            'team_member',
            'normal',
            'high'
        );
    }

    /**
     * Renders the metabox HTML.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The current Team Member post.
     * @return void
     */
    public static function render( WP_Post $post ): void {
        wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

        $role      = (string) get_post_meta( $post->ID, 'role', true );
        $facebook  = (string) get_post_meta( $post->ID, 'social_facebook', true );
        $twitter   = (string) get_post_meta( $post->ID, 'social_twitter', true );
        $linkedin  = (string) get_post_meta( $post->ID, 'social_linkedin', true );
        $instagram = (string) get_post_meta( $post->ID, 'social_instagram', true );
        ?>
        <p>
            <label for="estatein-role"><strong><?php esc_html_e( 'Role / Title', 'estatein' ); ?></strong></label><br>
            <input type="text" id="estatein-role" name="estatein_role" value="<?php echo esc_attr( $role ); ?>" class="regular-text"
                   placeholder="<?php esc_attr_e( 'e.g. Founder & CEO', 'estatein' ); ?>">
        </p>
        <p>
            <label for="estatein-fb"><strong><?php esc_html_e( 'Facebook URL', 'estatein' ); ?></strong></label><br>
            <input type="url" id="estatein-fb" name="estatein_social_facebook" value="<?php echo esc_attr( $facebook ); ?>" class="large-text">
        </p>
        <p>
            <label for="estatein-tw"><strong><?php esc_html_e( 'Twitter / X URL', 'estatein' ); ?></strong></label><br>
            <input type="url" id="estatein-tw" name="estatein_social_twitter" value="<?php echo esc_attr( $twitter ); ?>" class="large-text">
        </p>
        <p>
            <label for="estatein-li"><strong><?php esc_html_e( 'LinkedIn URL', 'estatein' ); ?></strong></label><br>
            <input type="url" id="estatein-li" name="estatein_social_linkedin" value="<?php echo esc_attr( $linkedin ); ?>" class="large-text">
        </p>
        <p>
            <label for="estatein-ig"><strong><?php esc_html_e( 'Instagram URL', 'estatein' ); ?></strong></label><br>
            <input type="url" id="estatein-ig" name="estatein_social_instagram" value="<?php echo esc_attr( $instagram ); ?>" class="large-text">
        </p>
        <p class="description"><?php esc_html_e( 'The team member photo uses the Featured Image (in the right sidebar).', 'estatein' ); ?></p>
        <?php
    }

    /**
     * Sanitises and persists the posted fields.
     *
     * Hooked on `save_post_team_member` from Theme::init.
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

        $fields = [
            'role'             => 'estatein_role',
            'social_facebook'  => 'estatein_social_facebook',
            'social_twitter'   => 'estatein_social_twitter',
            'social_linkedin'  => 'estatein_social_linkedin',
            'social_instagram' => 'estatein_social_instagram',
        ];
        foreach ( $fields as $meta_key => $post_key ) {
            $raw   = isset( $_POST[ $post_key ] ) ? wp_unslash( $_POST[ $post_key ] ) : '';
            $value = str_starts_with( $meta_key, 'social_' )
                ? esc_url_raw( (string) $raw )
                : sanitize_text_field( (string) $raw );
            update_post_meta( $post_id, $meta_key, $value );
        }
    }
}
