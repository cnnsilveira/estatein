<?php
/**
 * Template-hierarchy fallback. Used when no more-specific template matches.
 *
 * Default behaviour: render header + a basic post loop + footer. Most pages
 * have specific templates that pre-empt this file (front-page, page-*,
 * single-property, archive-property — landed across Stages 13-17).
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container">
    <?php if ( have_posts() ) : ?>
        <?php while ( have_posts() ) : the_post(); ?>
            <article <?php post_class(); ?>>
                <h1><?php the_title(); ?></h1>
                <?php the_content(); ?>
            </article>
        <?php endwhile; ?>
    <?php else : ?>
        <p><?php esc_html_e( 'No posts found.', 'estatein' ); ?></p>
    <?php endif; ?>
</div>
<?php
get_footer();
