<?php
include_once plugin_dir_path(__FILE__) . 'includes/class-wp-fund-bar-stripe.php';
/**
 * Plugin Name: Fundraising Bar Pro
 * Description: A savvy donation bar plugin that encourages giving on your WordPress site—accepting PayPal or Stripe donations (one-time or recurring), with fee coverage, sandbox testing, and a live admin preview.
 * Version: 1.0.0
 * Author: Dmitry
 * License: GPL2
 */

if ( ! defined('ABSPATH') ) {
    exit; // Exit if accessed directly
}



register_activation_hook(__FILE__, 'create_donors_table');

function create_donors_table() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'fundraising_donors';

    // Check if the table already exists
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
        // Define the SQL query to create the table
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            donation_amount DECIMAL(10, 2) NOT NULL,
            donation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY email (email)
        ) $charset_collate;";

        // Include the WordPress upgrade file to use dbDelta
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql); // Create the table if it does not exist
    }
}


// Define constants
define( 'WP_FUND_BAR_VERSION', '1.0.0' );
define( 'WP_FUND_BAR_PLUGIN_DIR', plugin_dir_path(__FILE__) );
define( 'WP_FUND_BAR_PLUGIN_URL', plugin_dir_url(__FILE__) );

// 1) Include Stripe's Autoloader (assuming composer has installed stripe/stripe-php)
if ( file_exists( WP_FUND_BAR_PLUGIN_DIR . 'vendor/autoload.php' ) ) {
    require_once WP_FUND_BAR_PLUGIN_DIR . 'vendor/autoload.php';
}

// 2) Include required classes
require_once WP_FUND_BAR_PLUGIN_DIR . 'includes/class-wp-fund-bar-settings.php';
require_once WP_FUND_BAR_PLUGIN_DIR . 'includes/class-wp-fund-bar-front.php';
require_once WP_FUND_BAR_PLUGIN_DIR . 'includes/class-wp-fund-bar-stripe.php';

// 3) Initialize
if ( is_admin() ) {
    new WP_Fund_Bar_Settings();
}
new WP_Fund_Bar_Front();

// 4) Ajax actions for Stripe
add_action('wp_ajax_create_stripe_session', ['WP_Fund_Bar_Stripe', 'create_stripe_session']);
add_action('wp_ajax_nopriv_create_stripe_session', ['WP_Fund_Bar_Stripe', 'create_stripe_session']);

add_action('admin_menu', 'add_info_help_tab');
function add_info_help_tab() {
    add_submenu_page(
        'wp_fund_bar_settings',
        'Info & Help',
        'Info & Help',
        'manage_options',
        'wp-fund-bar-info-help',
        'wp_fund_bar_info_help_page'
    );
}

function wp_fund_bar_info_help_page() {
    echo '<div class="wrap">';
    echo '<h1>WP Fund Bar - Info & Help</h1>';
    echo '<h2>Features</h2>';
    echo '<ul>';
    echo '<li><span class="dashicons dashicons-update"></span> Recurring Payments <span style="color:green;">✔</span></li>';
    echo '<li><span class="dashicons dashicons-paypal"></span> PayPal Integration <span style="color:green;">✔</span></li>';
    echo '<li><span class="dashicons dashicons-money"></span> Stripe Integration <span style="color:green;">✔</span></li>';
    echo '<li><span class="dashicons dashicons-admin-tools"></span> Recovery Fee Management <span style="color:green;">✔</span></li>';
    echo '</ul>';
    echo '<h2>Help</h2>';
    echo '<div id="accordion">';
    echo '<h3>How do I set up recurring payments?</h3>';
    echo '<div><p>Navigate to the settings page and enable the recurring payments option...</p></div>';
    echo '<h3>How do I integrate PayPal?</h3>';
    echo '<div><p>Go to the payment settings and enter your PayPal API credentials...</p></div>';
    echo '<h3>How do I customize the notification bar?</h3>';
    echo '<div><p>Visit the Appearance section and choose the customization options...</p></div>';
    echo '</div>';
    echo '</div>';
}
