<?php
/**
 * OnPress Admin — Dashboard pages, menu structure, and settings registration.
 * v2.0 adds Dashboard, Connection page, and 6-submenu structure.
 */

defined('ABSPATH') || exit;

class OnPress_Admin {

    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_init', [$this, 'register_settings']);
    }

    public function add_menu() {
        $icon = 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#7ed957">'
            . '<rect width="24" height="24" rx="4"/>'
            . '<text x="4" y="17" font-size="12" font-weight="900" fill="#0A0E17">0n</text>'
            . '</svg>'
        );

        add_menu_page(
            'OnPress',
            'OnPress',
            'manage_options',
            'onpress',
            [$this, 'render_dashboard'],
            $icon,
            59
        );

        // Submenu pages
        add_submenu_page('onpress', 'Dashboard',        'Dashboard',        'manage_options', 'onpress',          [$this, 'render_dashboard']);
        add_submenu_page('onpress', 'Connection',        'Connection',        'manage_options', 'onpress-connect',  [$this, 'render_connect']);
        add_submenu_page('onpress', 'Theme Generator',   'Theme Generator',   'manage_options', 'onpress-theme',    [$this, 'render_theme_page']);
        add_submenu_page('onpress', 'Plugin Generator',  'Plugin Generator',  'manage_options', 'onpress-plugin',   [$this, 'render_plugin_page']);
        add_submenu_page('onpress', 'My Generations',    'My Generations',    'manage_options', 'onpress-library',  [$this, 'render_library_page']);
        add_submenu_page('onpress', 'Settings',          'Settings',          'manage_options', 'onpress-settings', [$this, 'render_settings_page']);
        add_submenu_page('onpress', 'AI Chat',           'AI Chat',           'manage_options', 'onpress-chat',     [$this, 'render_chat']);
    }

    public function register_settings() {
        register_setting('onpress_settings', 'onpress_figma_token');
        register_setting('onpress_settings', 'onpress_default_author');
        register_setting('onpress_settings', 'onpress_default_license');
    }

    public function render_dashboard() {
        include ONPRESS_PATH . 'templates/admin-dashboard.php';
    }

    public function render_connect() {
        include ONPRESS_PATH . 'templates/admin-connect.php';
    }

    public function render_theme_page() {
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

    public function render_chat() {
        include ONPRESS_PATH . 'templates/admin-chat.php';
    }
}
