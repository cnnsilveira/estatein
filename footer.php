<?php
/**
 * Site footer — closing <main>, CTA strip, footer columns, wp_footer.
 *
 * CTA strip is rendered as a sibling of <main>, not a child, so
 * `nav.js` can target `'main, footer, .cta-strip'` and mark all three
 * inert while the mobile drawer is open. If the CTA strip is ever moved
 * back inside <main>, update the inert selector list in nav.js to match.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;
?>
</main>

<?php get_template_part( 'templates/parts/footer-cta' ); ?>
<?php get_template_part( 'templates/parts/footer-columns' ); ?>

<?php wp_footer(); ?>
</body>
</html>
