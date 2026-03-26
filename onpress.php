<?php
/**
 * Plugin Name: OnPress — Figma to WordPress
 * Plugin URI: https://0nmcp.com/onpress
 * Description: Convert Figma designs into WordPress themes and plugins. Paste a Figma URL, extract design tokens, and generate production-ready WordPress code — directly from your dashboard.
 * Version: 1.0.0
 * Author: RocketOpp LLC
 * Author URI: https://0nmcp.com
 * License: GPL v2 or later
 * Text Domain: onpress
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

defined('ABSPATH') || exit;

define('ONPRESS_VERSION', '1.0.0');
define('ONPRESS_PATH', plugin_dir_path(__FILE__));
define('ONPRESS_URL', plugin_dir_url(__FILE__));

// Load classes
require_once ONPRESS_PATH . 'includes/class-onpress-admin.php';
require_once ONPRESS_PATH . 'includes/class-onpress-figma-api.php';
require_once ONPRESS_PATH . 'includes/class-onpress-extractor.php';
require_once ONPRESS_PATH . 'includes/class-onpress-theme-generator.php';
require_once ONPRESS_PATH . 'includes/class-onpress-plugin-generator.php';
require_once ONPRESS_PATH . 'includes/class-onpress-rest.php';

class OnPress {

    private static $instance = null;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        new OnPress_Admin();
        new OnPress_REST();

        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'onpress') === false) return;

        wp_enqueue_style('onpress-admin', ONPRESS_URL . 'assets/css/admin.css', [], ONPRESS_VERSION);
        wp_enqueue_script('onpress-admin', ONPRESS_URL . 'assets/js/admin.js', ['jquery'], ONPRESS_VERSION, true);
        wp_localize_script('onpress-admin', 'onpress', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_url' => rest_url('onpress/v1/'),
            'nonce'    => wp_create_nonce('wp_rest'),
        ]);
    }
}

// Initialize
add_action('plugins_loaded', ['OnPress', 'instance']);

// Activation
register_activation_hook(__FILE__, function() {
    // Create output directory for generated themes/plugins
    $upload_dir = wp_upload_dir();
    $onpress_dir = $upload_dir['basedir'] . '/onpress';
    if (!file_exists($onpress_dir)) {
        wp_mkdir_p($onpress_dir);
        wp_mkdir_p($onpress_dir . '/themes');
        wp_mkdir_p($onpress_dir . '/plugins');
    }
    update_option('onpress_version', ONPRESS_VERSION);
});
