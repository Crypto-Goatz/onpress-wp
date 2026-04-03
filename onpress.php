<?php
/**
 * Plugin Name: OnPress — Figma to WordPress
 * Plugin URI: https://0nmcp.com/onpress
 * Description: Convert Figma designs into WordPress themes and plugins. Paste a Figma URL, extract design tokens, and generate production-ready WordPress code — directly from your dashboard. Connect to 0nmcp.com for cloud-powered extraction or use Local Mode with your own Figma PAT.
 * Version: 2.1.0
 * Author: RocketOpp LLC
 * Author URI: https://0nmcp.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: onpress
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

defined('ABSPATH') || exit;

define('ONPRESS_VERSION', '2.1.0');
define('ONPRESS_PATH', plugin_dir_path(__FILE__));
define('ONPRESS_URL', plugin_dir_url(__FILE__));

// Load classes
require_once ONPRESS_PATH . 'includes/class-onpress-oauth.php';
require_once ONPRESS_PATH . 'includes/class-onpress-api-client.php';
require_once ONPRESS_PATH . 'includes/class-onpress-admin.php';
require_once ONPRESS_PATH . 'includes/class-onpress-figma-api.php';
require_once ONPRESS_PATH . 'includes/class-onpress-extractor.php';
require_once ONPRESS_PATH . 'includes/class-onpress-theme-generator.php';
require_once ONPRESS_PATH . 'includes/class-onpress-plugin-generator.php';
require_once ONPRESS_PATH . 'includes/class-onpress-rest.php';
require_once ONPRESS_PATH . 'includes/class-onpress-chat.php';
require_once ONPRESS_PATH . 'includes/class-onpress-vault.php';
require_once ONPRESS_PATH . 'includes/class-onpress-modules.php';
require_once ONPRESS_PATH . 'includes/class-onpress-patterns.php';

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
        new OnPress_Chat();
        OnPress_Modules::instance();
        OnPress_Vault::init();
        new OnPress_Patterns();

        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'onpress') === false) return;

        // Dark theme CSS
        wp_enqueue_style(
            'onpress-admin-dark',
            ONPRESS_URL . 'assets/css/admin-dark.css',
            [],
            ONPRESS_VERSION
        );

        // Modern JS app
        wp_enqueue_script(
            'onpress-admin-app',
            ONPRESS_URL . 'assets/js/admin-app.js',
            [],
            ONPRESS_VERSION,
            true
        );

        // Determine current generator type from page
        $gen_type = 'theme';
        if (isset($_GET['page']) && $_GET['page'] === 'onpress-plugin') {
            $gen_type = 'plugin';
        }

        wp_localize_script('onpress-admin-app', 'onpress', [
            'ajax_url'       => admin_url('admin-ajax.php'),
            'rest_url'       => rest_url('onpress/v1/'),
            'nonce'          => wp_create_nonce('wp_rest'),
            'mode'           => get_option('onpress_mode', 'local'),
            'is_connected'   => OnPress_OAuth::is_connected(),
            'oauth_url'      => OnPress_OAuth::get_authorize_url(),
            'generator_type' => $gen_type,
            'themes_url'     => admin_url('themes.php'),
            'plugins_url'    => admin_url('plugins.php'),
            'version'        => ONPRESS_VERSION,
        ]);

        // Chat admin JS (only on chat settings page)
        if (isset($_GET['page']) && $_GET['page'] === 'onpress-chat') {
            wp_enqueue_script(
                'onpress-chat-admin',
                ONPRESS_URL . 'assets/js/onpress-chat-admin.js',
                [],
                ONPRESS_VERSION,
                true
            );
        }
    }
}

// Initialize
add_action('plugins_loaded', ['OnPress', 'instance']);

// Activation
register_activation_hook(__FILE__, function () {
    // Create output directories
    $upload_dir = wp_upload_dir();
    $onpress_dir = $upload_dir['basedir'] . '/onpress';
    wp_mkdir_p($onpress_dir);
    wp_mkdir_p($onpress_dir . '/themes');
    wp_mkdir_p($onpress_dir . '/plugins');
    wp_mkdir_p($onpress_dir . '/downloads');

    // Version migration: set defaults for new options
    $old_version = get_option('onpress_version', '0');

    if (version_compare($old_version, '2.0.0', '<')) {
        // Existing v1.x users default to local mode (preserves their setup)
        if ($old_version !== '0') {
            if (!get_option('onpress_mode')) {
                update_option('onpress_mode', 'local');
            }
        }
    }

    update_option('onpress_version', ONPRESS_VERSION);
});
