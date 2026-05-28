<?php
/**
 * Site header — doctype, head, opening <body>, skip link, header nav, opening <main>.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

// Preload the primary Urbanist weight (400) if it's been self-hosted.
// Self-hosted as ttf in Stage 12.10 — woff2 wasn't available; the type/
// extension here must match what's actually on disk.
$font_path = get_stylesheet_directory() . '/assets/fonts/Urbanist-400.ttf';
$font_uri  = file_exists( $font_path )
    ? get_stylesheet_directory_uri() . '/assets/fonts/Urbanist-400.ttf'
    : '';
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="profile" href="https://gmpg.org/xfn/11">

    <?php if ( $font_uri ) : ?>
    <link rel="preload" as="font" type="font/ttf" crossorigin
          href="<?php echo esc_url( $font_uri ); ?>">
    <?php endif; ?>

    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to main content', 'estatein' ); ?></a>

<?php get_template_part( 'templates/parts/header-nav' ); ?>

<main id="main" class="site-main" tabindex="-1">
