/**
 * customize-preview — live-preview bridge for Customizer settings whose
 * transport is `postMessage`. Subscribes to setting changes and mirrors
 * them to the DOM without a full preview reload.
 *
 * Currently bridges:
 *   - estatein_primary_color → :root { --color-primary }
 *
 * Loaded directly (not bundled by esbuild) because it has zero imports
 * and depends only on the `wp.customize` global injected by the
 * Customizer preview iframe. Enqueued from src/Assets.php on
 * `customize_preview_init`.
 */

( function ( api ) {
    if ( ! api ) {
        return;
    }

    api( 'estatein_primary_color', function ( setting ) {
        setting.bind( function ( newValue ) {
            // sanitize_hex_color runs server-side; preview-side, an empty
            // string falls back to the SCSS default by simply removing the
            // override so the cascade resolves to whatever the stylesheet says.
            if ( newValue === '' ) {
                document.documentElement.style.removeProperty( '--color-primary' );
                return;
            }
            document.documentElement.style.setProperty( '--color-primary', newValue );
        } );
    } );
} )( window.wp && window.wp.customize );
