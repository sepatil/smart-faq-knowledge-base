/**
 * Plugin loader.
 *
 * @package Smart_FAQ_Knowledge_Base
 */
<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Main plugin loader.
 *
 * @package Smart_FAQ_Knowledge_Base
 */
class SFKB_Loader {

    /**
     * Load all dependencies.
     */
    private function load_dependencies() {

        // FAQ Custom Post Type.
        require_once SFKB_PLUGIN_PATH .
            'includes/class-sfkb-faq-post-type.php';

        // FAQ Taxonomies.
        require_once SFKB_PLUGIN_PATH .
            'includes/class-sfkb-faq-taxonomies.php';

        // FAQ query service.
        require_once SFKB_PLUGIN_PATH .
            'includes/class-sfkb-faq-query.php';

        // Admin functionality.
        require_once SFKB_PLUGIN_PATH .
            'admin/class-sfkb-admin.php';

        require_once SFKB_PLUGIN_PATH .
            'admin/class-sfkb-faq-meta.php';

        // Frontend functionality.
        require_once SFKB_PLUGIN_PATH .
            'public/class-sfkb-public.php';

        // AJAX functionality.
        require_once SFKB_PLUGIN_PATH .
            'public/class-sfkb-ajax.php';

        require_once SFKB_PLUGIN_PATH .
            'public/class-sfkb-block.php';

    }

    /**
     * Constructor.
     */
    public function __construct() {

        $this->load_dependencies();

    }

    /**
     * Start plugin functionality.
     */
    public function run() {

        add_action(
            'init',
            array( 'SFKB_FAQ_Post_Type', 'register' ),
            5
        );

        add_action(
            'init',
            array( 'SFKB_FAQ_Taxonomies', 'register' ),
            6
        );

        add_action(
            'init',
            array( 'SFKB_FAQ_Meta', 'register_meta_fields' ),
            7
        );

        // Admin.
        new SFKB_Admin();

        new SFKB_FAQ_Meta();

        // Frontend.
        new SFKB_Public();

        // AJAX.
        new SFKB_Ajax();

        // Initialize Gutenberg block.
        new SFKB_FAQ_Block();

    }

}
