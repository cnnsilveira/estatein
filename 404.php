<?php
/**
 * 404 — page not found.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container container--narrow">
    <section class="error-404">
        <h1><?php esc_html_e( 'Page not found', 'estatein' ); ?></h1>
        <p><?php esc_html_e( "The page you're looking for doesn't exist or has moved.", 'estatein' ); ?></p>
        <p>
            <a class="btn btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                <?php esc_html_e( 'Back home', 'estatein' ); ?>
            </a>
        </p>
    </section>
</div>
<?php
get_footer();
