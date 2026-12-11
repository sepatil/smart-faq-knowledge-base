<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin deactivation functionality.
 */
class SFKB_Deactivator {

    /**
     * Run deactivation tasks.
     */
    public static function deactivate() {

        // Clear scheduled events if added in future.
        wp_clear_scheduled_hook( 'sfkb_daily_maintenance' );

        // Refresh rewrite rules.
        flush_rewrite_rules();

    }

}
