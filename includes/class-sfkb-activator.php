<?php
/**
 * PLugin activation functionality.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin activation functionality.
 *
 * @package Smart_FAQ_Knowledge_Base
 */
class SFKB_Activator {

    /**
     * Run activation tasks.
     */
    public static function activate() {

        // Load registration classes if not already loaded.
        require_once SFKB_PLUGIN_PATH .
            'includes/class-sfkb-faq-post-type.php';

        require_once SFKB_PLUGIN_PATH .
            'includes/class-sfkb-faq-taxonomies.php';

        // Add default plugin settings.
        if ( false === get_option( 'sfkb_settings' ) ) {

            add_option(
                'sfkb_settings',
                array(
                    'enable_search'          => 1,
                    'enable_schema'          => 1,
                    'items_per_page'         => 10,
                    'delete_data_on_uninstall' => 0,
                )
            );

        }

        // Store current plugin version.
        update_option(
            'sfkb_version',
            SFKB_VERSION
        );

        // Register post type before flushing rewrite rules.
        SFKB_FAQ_Post_Type::register();

        // Register associated taxonomies.
        SFKB_FAQ_Taxonomies::register();

        // Flush rewrite rules only during activation.
        flush_rewrite_rules();

    }

}
