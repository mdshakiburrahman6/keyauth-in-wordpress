<?php
/**
 * Plugin Name: Test KeyAuth
 * Plugin URI:  https://example.com
 * Description: Test KeyAuth API connection with WordPress.
 * Version:     1.0.0
 * Author:      Md Shakibur Rahman
 * Author URI:  https://example.com
 * License:     GPL v2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Direct access block
}

add_action('admin_notices', function () {
    echo '<div class="notice notice-success"><p>Test KeyAuth Plugin Activated Successfully!</p></div>';
});


require_once plugin_dir_path( __FILE__ ) . 'includes/class-keyauth.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/settings-page.php';
require_once plugin_dir_path( __FILE__ ) . 'public/shortcode-license.php';
