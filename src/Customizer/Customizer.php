<?php
/**
 * Customizer registration — all global theme settings.
 *
 * Single "Theme Settings" panel containing Header, Footer (which holds the
 * CTA strip), Social, Branding, and Property Archive sections. Section
 * bodies are filled across Tasks 8.2 – 8.6.
 *
 * @package Estatein
 * @since   0.1.0
 */

declare(strict_types=1);

namespace Estatein\Theme\Customizer;

use WP_Customize_Manager;
use WP_Customize_Media_Control;
use WP_Customize_Image_Control;
use WP_Customize_Color_Control;

/**
 * Registers the Customizer panel + sections and emits inline CSS that
 * exposes Customizer values to the frontend (e.g. `--color-primary`).
 *
 * Wired by Theme::init on `customize_register` and `wp_head`.
 *
 * @since 0.1.0
 */
final class Customizer {

    /**
     * Customizer panel ID — every theme section attaches here.
     *
     * @since 0.1.0
     * @var string
     */
    public const PANEL_ID = 'estatein_theme_settings';

    /**
     * Registers the panel + 5 sections.
     *
     * Hooked on `customize_register` from Theme::init.
     *
     * @since 0.1.0
     *
     * @param WP_Customize_Manager $wp_customize The Customizer manager.
     * @return void
     */
    public static function register( WP_Customize_Manager $wp_customize ): void {
        $wp_customize->add_panel( self::PANEL_ID, [
            'title'       => __( 'Theme Settings', 'estatein' ),
            'description' => __( 'Global content used across every page of the Estatein theme.', 'estatein' ),
            'priority'    => 30,
        ] );

        self::register_header( $wp_customize );
        self::register_footer( $wp_customize );
        self::register_social( $wp_customize );
        self::register_branding( $wp_customize );
        self::register_property_archive( $wp_customize );

        // Promote selected settings to live-preview (no full reload).
        // Settings whose IDs appear in this list AND have already been
        // registered above flip transport to postMessage here so the
        // Branding section can pass `transport => postMessage` to its
        // setting register and we still surface the canonical list in one
        // place.
        foreach ( self::live_preview_settings() as $setting_id ) {
            $setting = $wp_customize->get_setting( $setting_id );
            if ( $setting ) {
                $setting->transport = 'postMessage';
            }
        }
    }

    /**
     * Emits a tiny inline `<style>` block exposing Customizer values as CSS.
     *
     * Currently only `--color-primary`. Runs late on `wp_head` (priority 11)
     * so it lands AFTER the main stylesheet and wins specificity ties.
     *
     * @since 0.1.0
     *
     * @return void
     */
    public static function output_inline_css(): void {
        $primary = (string) get_theme_mod( 'estatein_primary_color', '#703BF7' );
        if ( $primary === '' ) {
            return;
        }
        $sanitised = sanitize_hex_color( $primary );
        if ( $sanitised === null ) {
            $sanitised = '#703BF7';
        }
        printf(
            "<style id='estatein-customizer'>:root{--color-primary:%s;}</style>\n",
            esc_attr( $sanitised )
        );
    }

    /**
     * IDs of settings that should preview live (no full reload).
     *
     * @since 0.1.0
     *
     * @return array<int,string>
     */
    private static function live_preview_settings(): array {
        return [
            'blogname',
            'blogdescription',
            'estatein_primary_color',
        ];
    }

    /**
     * Header section — logo (image), CTA button label + URL.
     *
     * @since 0.1.0
     *
     * @param WP_Customize_Manager $wp_customize Customizer manager.
     * @return void
     */
    private static function register_header( WP_Customize_Manager $wp_customize ): void {
        $section_id = 'estatein_header';
        $wp_customize->add_section( $section_id, [
            'title'    => __( 'Header', 'estatein' ),
            'panel'    => self::PANEL_ID,
            'priority' => 10,
        ] );

        $wp_customize->add_setting( 'estatein_header_logo', [
            'default'           => 0,
            'sanitize_callback' => 'absint',
            'capability'        => 'edit_theme_options',
        ] );
        $wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'estatein_header_logo', [
            'label'       => __( 'Logo', 'estatein' ),
            'description' => __( 'Falls back to the site title if empty.', 'estatein' ),
            'section'     => $section_id,
            'mime_type'   => 'image',
        ] ) );

        $wp_customize->add_setting( 'estatein_header_cta_label', [
            'default'           => __( 'Contact Us', 'estatein' ),
            'sanitize_callback' => 'sanitize_text_field',
            'capability'        => 'edit_theme_options',
        ] );
        $wp_customize->add_control( 'estatein_header_cta_label', [
            'label'   => __( 'CTA Button Label', 'estatein' ),
            'section' => $section_id,
            'type'    => 'text',
        ] );

        $wp_customize->add_setting( 'estatein_header_cta_url', [
            'default'           => '/contact/',
            'sanitize_callback' => 'esc_url_raw',
            'capability'        => 'edit_theme_options',
        ] );
        $wp_customize->add_control( 'estatein_header_cta_url', [
            'label'   => __( 'CTA Button URL', 'estatein' ),
            'section' => $section_id,
            'type'    => 'url',
        ] );
    }

    /**
     * Footer section — footer chrome + CTA strip (the strip is grouped
     * here because it visually sits at the top of the footer band).
     *
     * @since 0.1.0
     *
     * @param WP_Customize_Manager $wp_customize Customizer manager.
     * @return void
     */
    private static function register_footer( WP_Customize_Manager $wp_customize ): void {
        $section_id = 'estatein_footer';
        $wp_customize->add_section( $section_id, [
            'title'    => __( 'Footer', 'estatein' ),
            'panel'    => self::PANEL_ID,
            'priority' => 20,
        ] );

        $fields = [
            'estatein_footer_logo' => [
                'label'    => __( 'Footer Logo', 'estatein' ),
                'kind'     => 'image',
                'default'  => 0,
                'sanitize' => 'absint',
            ],
            'estatein_footer_tagline' => [
                'label'    => __( 'Tagline', 'estatein' ),
                'kind'     => 'textarea',
                'default'  => '',
                'sanitize' => 'sanitize_textarea_field',
            ],
            'estatein_footer_email_capture_label' => [
                'label'    => __( 'Email Capture Placeholder', 'estatein' ),
                'kind'     => 'text',
                'default'  => __( 'Enter Your Email', 'estatein' ),
                'sanitize' => 'sanitize_text_field',
            ],
            'estatein_footer_copyright' => [
                'label'    => __( 'Copyright Text', 'estatein' ),
                'kind'     => 'text',
                'default'  => __( '©2026 Estatein. All Rights Reserved.', 'estatein' ),
                'sanitize' => 'sanitize_text_field',
            ],

            // CTA strip — grouped at the top of the footer visually.
            'estatein_cta_strip_eyebrow' => [
                'label'    => __( 'CTA Strip — Eyebrow', 'estatein' ),
                'kind'     => 'text',
                'default'  => '',
                'sanitize' => 'sanitize_text_field',
            ],
            'estatein_cta_strip_title' => [
                'label'    => __( 'CTA Strip — Title', 'estatein' ),
                'kind'     => 'text',
                'default'  => __( 'Start Your Real Estate Journey Today', 'estatein' ),
                'sanitize' => 'sanitize_text_field',
            ],
            'estatein_cta_strip_body' => [
                'label'    => __( 'CTA Strip — Body', 'estatein' ),
                'kind'     => 'textarea',
                'default'  => '',
                'sanitize' => 'sanitize_textarea_field',
            ],
            'estatein_cta_strip_button_label' => [
                'label'    => __( 'CTA Strip — Button Label', 'estatein' ),
                'kind'     => 'text',
                'default'  => __( 'Explore Properties', 'estatein' ),
                'sanitize' => 'sanitize_text_field',
            ],
            'estatein_cta_strip_button_url' => [
                'label'    => __( 'CTA Strip — Button URL', 'estatein' ),
                'kind'     => 'url',
                'default'  => '/properties/',
                'sanitize' => 'esc_url_raw',
            ],
        ];

        foreach ( $fields as $id => $field ) {
            $wp_customize->add_setting( $id, [
                'default'           => $field['default'],
                'sanitize_callback' => $field['sanitize'],
                'capability'        => 'edit_theme_options',
            ] );

            if ( $field['kind'] === 'image' ) {
                $wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $id, [
                    'label'     => $field['label'],
                    'section'   => $section_id,
                    'mime_type' => 'image',
                ] ) );
            } else {
                $wp_customize->add_control( $id, [
                    'label'   => $field['label'],
                    'section' => $section_id,
                    'type'    => $field['kind'],
                ] );
            }
        }
    }

    /**
     * Social section — five URL fields for the supported networks.
     *
     * @since 0.1.0
     *
     * @param WP_Customize_Manager $wp_customize Customizer manager.
     * @return void
     */
    private static function register_social( WP_Customize_Manager $wp_customize ): void {
        $section_id = 'estatein_social';
        $wp_customize->add_section( $section_id, [
            'title'    => __( 'Social', 'estatein' ),
            'panel'    => self::PANEL_ID,
            'priority' => 30,
        ] );

        // Defaults: the 4 networks in the Figma footer (Facebook/LinkedIn/
        // Twitter/YouTube) render placeholder '#' links so the icon row
        // shows on a fresh install. Editors override per-network in the
        // Customizer. Instagram is opt-in (no Figma slot, default empty).
        $networks = [
            'facebook'  => [ 'label' => __( 'Facebook URL', 'estatein' ),  'default' => '#' ],
            'twitter'   => [ 'label' => __( 'Twitter URL', 'estatein' ),   'default' => '#' ],
            'linkedin'  => [ 'label' => __( 'LinkedIn URL', 'estatein' ),  'default' => '#' ],
            'instagram' => [ 'label' => __( 'Instagram URL', 'estatein' ), 'default' => '' ],
            'youtube'   => [ 'label' => __( 'YouTube URL', 'estatein' ),   'default' => '#' ],
        ];

        foreach ( $networks as $key => $cfg ) {
            $id = "estatein_social_{$key}";
            $wp_customize->add_setting( $id, [
                'default'           => $cfg['default'],
                'sanitize_callback' => 'esc_url_raw',
                'capability'        => 'edit_theme_options',
            ] );
            $wp_customize->add_control( $id, [
                'label'   => $cfg['label'],
                'section' => $section_id,
                'type'    => 'url',
            ] );
        }
    }

    /**
     * Branding section — primary accent color exposed as `--color-primary`.
     *
     * Transport is set to `postMessage` both here and in `live_preview_settings()`
     * so the inline-CSS bridge updates live in the Customizer preview.
     *
     * @since 0.1.0
     *
     * @param WP_Customize_Manager $wp_customize Customizer manager.
     * @return void
     */
    private static function register_branding( WP_Customize_Manager $wp_customize ): void {
        $section_id = 'estatein_branding';
        $wp_customize->add_section( $section_id, [
            'title'    => __( 'Branding', 'estatein' ),
            'panel'    => self::PANEL_ID,
            'priority' => 40,
        ] );

        $wp_customize->add_setting( 'estatein_primary_color', [
            'default'           => '#703BF7',
            'sanitize_callback' => 'sanitize_hex_color',
            'capability'        => 'edit_theme_options',
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'estatein_primary_color', [
            'label'       => __( 'Primary Accent Color', 'estatein' ),
            'description' => __( 'Exposed as --color-primary CSS variable.', 'estatein' ),
            'section'     => $section_id,
        ] ) );
    }

    /**
     * Property Archive section — copy used on `/properties/`.
     *
     * Lives in the Customizer (rather than in PageMeta) because the archive
     * is a CPT archive — there is no corresponding `page` post that PageMeta
     * could attach to.
     *
     * @since 0.1.0
     *
     * @param WP_Customize_Manager $wp_customize Customizer manager.
     * @return void
     */
    private static function register_property_archive( WP_Customize_Manager $wp_customize ): void {
        $section_id = 'estatein_property_archive';
        $wp_customize->add_section( $section_id, [
            'title'    => __( 'Property Archive', 'estatein' ),
            'panel'    => self::PANEL_ID,
            'priority' => 50,
        ] );

        $fields = [
            'estatein_archive_hero_title' => [
                'label'   => __( 'Hero Title', 'estatein' ),
                'kind'    => 'text',
                'default' => __( 'Find Your Dream Property', 'estatein' ),
            ],
            'estatein_archive_hero_body' => [
                'label'   => __( 'Hero Body', 'estatein' ),
                'kind'    => 'textarea',
                'default' => '',
            ],
            'estatein_archive_discover_title' => [
                'label'   => __( '"Discover" Section Title', 'estatein' ),
                'kind'    => 'text',
                'default' => __( 'Discover a World of Possibilities', 'estatein' ),
            ],
            'estatein_archive_discover_body' => [
                'label'   => __( '"Discover" Section Body', 'estatein' ),
                'kind'    => 'textarea',
                'default' => '',
            ],
            'estatein_archive_form_title' => [
                'label'   => __( 'Inquiry Form Title', 'estatein' ),
                'kind'    => 'text',
                'default' => __( "Let's Make It Happen", 'estatein' ),
            ],
            'estatein_archive_form_body' => [
                'label'   => __( 'Inquiry Form Body', 'estatein' ),
                'kind'    => 'textarea',
                'default' => '',
            ],
        ];

        foreach ( $fields as $id => $field ) {
            $sanitize = $field['kind'] === 'textarea' ? 'sanitize_textarea_field' : 'sanitize_text_field';
            $wp_customize->add_setting( $id, [
                'default'           => $field['default'],
                'sanitize_callback' => $sanitize,
                'capability'        => 'edit_theme_options',
            ] );
            $wp_customize->add_control( $id, [
                'label'   => $field['label'],
                'section' => $section_id,
                'type'    => $field['kind'],
            ] );
        }
    }
}
