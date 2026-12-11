
<?php

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Preserve user data by default.
// Remove plugin-specific data only when the user
// explicitly enables the cleanup option.

$settings = get_option( 'sfkb_settings', array() );

if (
    isset( $settings['delete_data_on_uninstall'] ) &&
    1 === (int) $settings['delete_data_on_uninstall']
) {

    delete_option( 'sfkb_settings' );
    delete_option( 'sfkb_version' );

    // FAQ post type and associated data cleanup
    // will be implemented in a later stage.

}
