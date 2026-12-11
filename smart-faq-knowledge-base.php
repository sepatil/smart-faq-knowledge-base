<?php
/**
 * Plugin Name: Smart FAQ & Knowledge Base
 * Plugin URI: https://example.com/smart-faq
 * Description: A powerful FAQ and knowledge base management plugin for WordPress.
 * Version: 1.1.0
 * Author: Sanjay Patil
 * Author URI: https://www.sepatil.co.in
 * Text Domain: smart-faq-knowledge-base
 * Domain Path: /languages
 * Requires at least: 6.4
 * Requires PHP: 7.4
 *
 * @package Smart_FAQ_Knowledge_Base
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin constants.
 */
define( 'SFKB_VERSION', '1.1.0' );

define( 'SFKB_PLUGIN_FILE', __FILE__ );

define( 'SFKB_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

define( 'SFKB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

define( 'SFKB_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Load required plugin files.
 */
require_once SFKB_PLUGIN_PATH . 'includes/class-sfkb-activator.php';

require_once SFKB_PLUGIN_PATH . 'includes/class-sfkb-deactivator.php';

require_once SFKB_PLUGIN_PATH . 'includes/class-sfkb-loader.php';

/**
 * Activation hook.
 */
register_activation_hook(
    __FILE__,
    array( 'SFKB_Activator', 'activate' )
);

/**
 * Deactivation hook.
 */
register_deactivation_hook(
    __FILE__,
    array( 'SFKB_Deactivator', 'deactivate' )
);

/**
 * Initialize plugin.
 */
function sfkb_initialize_plugin() {

    $plugin = new SFKB_Loader();

    $plugin->run();

}

sfkb_initialize_plugin();
?>
