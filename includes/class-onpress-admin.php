<?php
/**
 * OnPress Admin — Dashboard pages and settings
 */

defined('ABSPATH') || exit;

class OnPress_Admin {

    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_init', [$this, 'register_settings']);
    }

    public function add_menu() {
        add_menu_page(
            'OnPress',
            'OnPress',
            'manage_options',
            'onpress',
            [$this, 'render_main_page'],
            'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#7ed957"><rect width="24" height="24" rx="4"/><text x="4" y="17" font-size="12" font-weight="900" fill="#0A0E17">0n</text></svg>'),
            59
        );

        add_submenu_page('onpress', 'Generate Theme', 'Theme Generator', 'manage_options', 'onpress', [$this, 'render_main_page']);
        add_submenu_page('onpress', 'Generate Plugin', 'Plugin Generator', 'manage_options', 'onpress-plugin', [$this, 'render_plugin_page']);
        add_submenu_page('onpress', 'My Generations', 'My Generations', 'manage_options', 'onpress-library', [$this, 'render_library_page']);
        add_submenu_page('onpress', 'Settings', 'Settings', 'manage_options', 'onpress-settings', [$this, 'render_settings_page']);
    }

    public function register_settings() {
        register_setting('onpress_settings', 'onpress_figma_token');
        register_setting('onpress_settings', 'onpress_default_author');
        register_setting('onpress_settings', 'onpress_default_license');
    }

    public function render_main_page() {
        include ONPRESS_PATH . 'templates/admin-generator.php';
    }

    public function render_plugin_page() {
        $_GET['onpress_mode'] = 'plugin';
        include ONPRESS_PATH . 'templates/admin-generator.php';
    }

    public function render_library_page() {
        include ONPRESS_PATH . 'templates/admin-library.php';
    }

    public function render_settings_page() {
        include ONPRESS_PATH . 'templates/admin-settings.php';
    }
}
