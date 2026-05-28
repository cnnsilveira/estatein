<?php
/**
 * Testimonial metabox — quote, rating, author info.
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Meta;

use WP_Post;

/**
 * Renders and persists the Testimonial CPT's custom fields.
 *
 * Fields: quote, rating (1–5), author_name, author_handle, author_avatar (attachment ID).
 *
 * @since 0.1.0
 */
final class TestimonialMeta {

    /**
     * Nonce action for the testimonial metabox save handler.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_ACTION = 'estatein_testimonial_meta';

    /**
     * Nonce field name posted with the metabox form.
     *
     * @since 0.1.0
     * @var string
     */
    private const NONCE_FIELD = 'estatein_testimonial_meta_nonce';

    /**
     * Registers the metabox on the Testimonial edit screen.
     *
     * Hooked on `add_meta_boxes_testimonial` from Theme::init.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function register(): void {
        add_meta_box(
            'estatein_testimonial',
            __( 'Testimonial Details', 'estatein' ),
            [ self::class, 'render' ],
            'testimonial',
            'normal',
            'high'
        );
    }

    /**
     * Renders the metabox HTML.
     *
     * @since 0.1.0
     *
     * @param WP_Post $post The current Testimonial post.
     * @return void
     */
    public static function render( WP_Post $post ): void {
        wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

        $headline      = (string) get_post_meta( $post->ID, 'headline', true );
        $quote         = (string) get_post_meta( $post->ID, 'quote', true );
        $rating        = (string) get_post_meta( $post->ID, 'rating', true );
        $author_name   = (string) get_post_meta( $post->ID, 'author_name', true );
        $author_handle = (string) get_post_meta( $post->ID, 'author_handle', true );
        $author_avatar = (int) get_post_meta( $post->ID, 'author_avatar', true );
        ?>
        <p>
            <label for="estatein-headline"><strong><?php esc_html_e( 'Headline (bold lead above the quote)', 'estatein' ); ?></strong></label><br>
            <input type="text" id="estatein-headline" name="estatein_headline" value="<?php echo esc_attr( $headline ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'Exceptional Service!', 'estatein' ); ?>">
        </p>
        <p>
            <label for="estatein-quote"><strong><?php esc_html_e( 'Quote', 'estatein' ); ?></strong></label><br>
            <textarea id="estatein-quote" name="estatein_quote" rows="4" class="large-text"><?php echo esc_textarea( $quote ); ?></textarea>
        </p>
        <p>
            <label for="estatein-rating"><strong><?php esc_html_e( 'Rating (1–5)', 'estatein' ); ?></strong></label><br>
            <input type="number" id="estatein-rating" name="estatein_rating" value="<?php echo esc_attr( $rating ); ?>" min="1" max="5">
        </p>
        <p>
            <label for="estatein-author-name"><strong><?php esc_html_e( 'Author Name', 'estatein' ); ?></strong></label><br>
            <input type="text" id="estatein-author-name" name="estatein_author_name" value="<?php echo esc_attr( $author_name ); ?>" class="regular-text">
        </p>
        <p>
            <label for="estatein-author-handle"><strong><?php esc_html_e( 'Author Handle', 'estatein' ); ?></strong></label><br>
            <input type="text" id="estatein-author-handle" name="estatein_author_handle" value="<?php echo esc_attr( $author_handle ); ?>" class="regular-text" placeholder="@username">
        </p>
        <div class="estatein-meta-field">
            <label><strong><?php esc_html_e( 'Author Avatar', 'estatein' ); ?></strong></label><br>
            <?php self::render_image_picker( 'estatein_author_avatar', $author_avatar ); ?>
        </div>
        <?php
    }

    /**
     * Renders a single-image picker (hidden ID input + preview + buttons).
     *
     * Driven on the JS side by the generic `[data-js="image-picker"]` handler
     * in `assets/js/modules/admin-pricing.js`.
     *
     * @since 0.1.0
     *
     * @param string $field      Hidden input name (the POST key sanitised in save()).
     * @param int    $current_id Currently saved attachment ID (0 if none).
     * @return void
     */
    private static function render_image_picker( string $field, int $current_id ): void {
        $thumb = $current_id ? wp_get_attachment_image_url( $current_id, 'thumbnail' ) : '';
        ?>
        <div class="estatein-image-picker" data-js="image-picker">
            <input type="hidden" name="<?php echo esc_attr( $field ); ?>" data-js-value value="<?php echo esc_attr( (string) $current_id ); ?>">
            <div class="estatein-image-picker__preview" data-js-preview>
                <?php if ( $thumb ) : ?>
                    <img src="<?php echo esc_url( $thumb ); ?>" alt="">
                <?php endif; ?>
            </div>
            <p>
                <button type="button" class="button button-secondary" data-js-open><?php esc_html_e( 'Select Image', 'estatein' ); ?></button>
                <button type="button" class="button-link" data-js-clear><?php esc_html_e( 'Clear', 'estatein' ); ?></button>
            </p>
        </div>
        <?php
    }

    /**
     * Sanitises and persists the posted fields.
     *
     * Hooked on `save_post_testimonial` from Theme::init.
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

        $headline      = isset( $_POST['estatein_headline'] )      ? sanitize_text_field( wp_unslash( $_POST['estatein_headline'] ) )                  : '';
        $quote         = isset( $_POST['estatein_quote'] )         ? sanitize_textarea_field( wp_unslash( $_POST['estatein_quote'] ) )                : '';
        $rating        = isset( $_POST['estatein_rating'] )        ? max( 0, min( 5, absint( wp_unslash( $_POST['estatein_rating'] ) ) ) )            : 0;
        $author_name   = isset( $_POST['estatein_author_name'] )   ? sanitize_text_field( wp_unslash( $_POST['estatein_author_name'] ) )              : '';
        $author_handle = isset( $_POST['estatein_author_handle'] ) ? sanitize_text_field( wp_unslash( $_POST['estatein_author_handle'] ) )            : '';
        $author_avatar = isset( $_POST['estatein_author_avatar'] ) ? absint( wp_unslash( $_POST['estatein_author_avatar'] ) )                         : 0;

        update_post_meta( $post_id, 'headline',      $headline );
        update_post_meta( $post_id, 'quote',         $quote );
        update_post_meta( $post_id, 'rating',        $rating );
        update_post_meta( $post_id, 'author_name',   $author_name );
        update_post_meta( $post_id, 'author_handle', $author_handle );
        update_post_meta( $post_id, 'author_avatar', $author_avatar );
    }
}
