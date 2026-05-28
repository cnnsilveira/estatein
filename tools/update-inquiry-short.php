<?php
/**
 * One-off updater — overwrites the seeded `inquiry-short` CF7 form's
 * `_form` meta from the current definition in inc/cf7-forms.php.
 * Run after editing the definition:
 *   ddev wp eval-file wp-content/themes/estatein/tools/update-inquiry-short.php
 */

require_once get_stylesheet_directory() . '/inc/cf7-forms.php';

$defs = estatein_cf7_form_definitions();
foreach ( $defs as $def ) {
    if ( $def['post_name'] !== 'inquiry-short' ) {
        continue;
    }
    $form = get_page_by_path( 'inquiry-short', OBJECT, 'wpcf7_contact_form' );
    if ( ! $form ) {
        echo "No inquiry-short form found.\n";
        return;
    }
    update_post_meta( $form->ID, '_form', $def['_form'] );
    echo "Updated _form for inquiry-short (ID {$form->ID}).\n";
    return;
}
