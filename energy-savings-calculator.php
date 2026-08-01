<?php
/**
 * Plugin Name:       Energy Savings Calculator
 * Plugin URI:        https://example.test/ 
 * Description:       Calculates estimated energy savings based on building details and captures leads.
 * Version:           1.0.0
 * Author:            Sang Huynh Xuan
 * Author URI:        https://example.test/ 
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       energy-savings-calculator
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

define( 'ESC_VERSION', '1.0.0' );
define( 'ESC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ESC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Include necessary files
require_once ESC_PLUGIN_DIR . 'includes/esc-data-helpers.php';
require_once ESC_PLUGIN_DIR . 'includes/class-esc-admin-settings.php';
require_once ESC_PLUGIN_DIR . 'includes/class-esc-shortcode.php';
require_once ESC_PLUGIN_DIR . 'includes/class-esc-ajax.php';

/**
 * Initialize the plugin components.
 */
function esc_init() {
    ESC_Admin_Settings::init();
    ESC_Shortcode::init();
    ESC_Ajax::init();

    // Enqueue scripts and styles
    add_action( 'wp_enqueue_scripts', 'esc_enqueue_frontend_assets' );
}
add_action( 'plugins_loaded', 'esc_init' );

/**
 * Enqueue frontend scripts and styles.
 */
function esc_enqueue_frontend_assets() {
    // Only load on pages where the shortcode might be used (basic check)
    global $post;
    if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'energy_savings_calculator' ) ) {

        // Enqueue jQuery UI styles (already present)
        wp_enqueue_style( 'jquery-ui-css', '//code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css', array(), '1.13.2' );
        // Enqueue your custom CSS (already present)
        wp_enqueue_style( 'esc-frontend-css', ESC_PLUGIN_URL . 'assets/css/esc-frontend.css', array('jquery-ui-css'), ESC_VERSION );

        // Enqueue core jQuery and jQuery UI Slider (already present implicitly or explicitly)
        wp_enqueue_script('jquery'); // Make sure jQuery is loaded
        wp_enqueue_script('jquery-ui-slider'); // Make sure slider JS is loaded

        // *** ADD THIS LINE ***
        // Enqueue jQuery UI Touch Punch - MUST load AFTER jquery-ui-slider
        wp_enqueue_script(
            'jquery-ui-touch-punch',                  // Handle
            ESC_PLUGIN_URL . 'assets/js/jquery.ui.touch-punch.min.js', // Path to the file
            array('jquery', 'jquery-ui-slider'),      // Dependencies: Load after jQuery and Slider
            '0.2.3',                                  // Version number (optional but recommended)
            true                                      // Load in footer
        );
        // *** END OF ADDED LINE ***

        // Enqueue your custom JS (already present)
        wp_enqueue_script( 'esc-frontend-js', ESC_PLUGIN_URL . 'assets/js/esc-frontend.js', array('jquery', 'jquery-ui-slider', 'jquery-ui-touch-punch'), ESC_VERSION, true ); // Add touch-punch as dependency

        // Localize script (already present)
        wp_localize_script( 'esc-frontend-js', 'esc_params', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'esc_calculate_nonce' )
        ));
    }
}
// Ensure the action hook is still there
// add_action( 'wp_enqueue_scripts', 'esc_enqueue_frontend_assets' ); // This should be called in esc_init() or globally in the main file

/**
 * Activation hook: Set default options if they don't exist.
 */
function esc_activate() {
    // Include helpers file in case it's not loaded yet during activation
    if ( ! function_exists('esc_set_initial_options') ) {
        require_once plugin_dir_path( __FILE__ ) . 'includes/esc-data-helpers.php';
    }
    esc_set_initial_options(); // Call the function to set defaults
}
register_activation_hook( __FILE__, 'esc_activate' );

/**
 * Deactivation hook (optional, for cleanup)
 */
function esc_deactivate() {
    // Clean up options or scheduled events if necessary
}
register_deactivation_hook( __FILE__, 'esc_deactivate' );

?>