<?php
/**
 * Estatein theme bootstrap.
 *
 * Loads Composer autoload, procedural template helpers, and hands off to
 * Estatein\Theme\Theme::init() which wires all the action/filter hooks.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

// Composer autoload (PSR-4 → src/Estatein/Theme/*).
$autoload = __DIR__ . '/vendor/autoload.php';
if ( ! file_exists( $autoload ) ) {
    wp_die( 'Estatein theme: run <code>composer install</code> inside the theme directory.' );
}
require_once $autoload;

// Procedural template helpers used by .php templates.
require_once __DIR__ . '/inc/template-tags.php';
require_once __DIR__ . '/inc/helpers.php';

\Estatein\Theme\Theme::init();
