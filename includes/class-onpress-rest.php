<?php
/**
 * OnPress REST API
 * Handles Figma extraction + WordPress generation via AJAX/REST
 */

defined('ABSPATH') || exit;

class OnPress_REST {

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes() {
        // Extract design from Figma URL
        register_rest_route('onpress/v1', '/extract', [
            'methods'             => 'POST',
            'callback'            => [$this, 'extract_design'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        // Generate theme
        register_rest_route('onpress/v1', '/generate/theme', [
            'methods'             => 'POST',
            'callback'            => [$this, 'generate_theme'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        // Generate plugin
        register_rest_route('onpress/v1', '/generate/plugin', [
            'methods'             => 'POST',
            'callback'            => [$this, 'generate_plugin'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        // Install theme directly
        register_rest_route('onpress/v1', '/install/theme', [
            'methods'             => 'POST',
            'callback'            => [$this, 'install_theme'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        // Install plugin directly
        register_rest_route('onpress/v1', '/install/plugin', [
            'methods'             => 'POST',
            'callback'            => [$this, 'install_plugin'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        // List generated items
        register_rest_route('onpress/v1', '/library', [
            'methods'             => 'GET',
            'callback'            => [$this, 'list_library'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        // Upload JSON tokens (manual mode — no Figma API needed)
        register_rest_route('onpress/v1', '/upload-tokens', [
            'methods'             => 'POST',
            'callback'            => [$this, 'upload_tokens'],
            'permission_callback' => [$this, 'check_admin'],
        ]);
    }

    public function check_admin() {
        return current_user_can('manage_options');
    }

    /**
     * Extract design system from Figma URL
     */
    public function extract_design($request) {
        $figma_url = $request->get_param('figma_url');
        $token     = $request->get_param('token') ?: get_option('onpress_figma_token', '');

        if (empty($figma_url)) {
            return new WP_Error('missing_url', 'Figma URL is required', ['status' => 400]);
        }

        $parsed = OnPress_Figma_API::parse_url($figma_url);
        if (!$parsed) {
            return new WP_Error('invalid_url', 'Could not parse Figma URL. Use format: figma.com/file/KEY/name or figma.com/design/KEY/name', ['status' => 400]);
        }

        $api = new OnPress_Figma_API($token);

        // Fetch file data
        $file_data = $api->get_file($parsed['file_key']);
        if (is_wp_error($file_data)) {
            return $file_data;
        }

        // Extract design tokens
        $design_system = OnPress_Extractor::extract($file_data);

        // Cache it for the session
        set_transient('onpress_last_extraction', $design_system, HOUR_IN_SECONDS);

        return rest_ensure_response([
            'success'       => true,
            'design_system' => $design_system,
            'stats'         => [
                'colors'     => count($design_system['colors']),
                'typography' => count($design_system['typography']),
                'components' => count($design_system['components']),
                'pages'      => count($design_system['pages']),
                'spacing'    => count($design_system['spacing']),
                'radii'      => count($design_system['radii']),
                'effects'    => count($design_system['effects']),
            ],
        ]);
    }

    /**
     * Generate WordPress theme ZIP
     */
    public function generate_theme($request) {
        $design_system = $request->get_param('design_system') ?: get_transient('onpress_last_extraction');
        $slug    = $request->get_param('slug') ?: 'onpress-theme';
        $name    = $request->get_param('name') ?: 'OnPress Theme';
        $options = $request->get_param('options') ?: [];

        if (!$design_system) {
            return new WP_Error('no_design', 'No design system found. Extract a Figma file first.', ['status' => 400]);
        }

        $generator = new OnPress_Theme_Generator($design_system, $slug, $name, $options);
        $result = $generator->generate_zip();

        if (is_wp_error($result)) {
            return $result;
        }

        // Save to library
        $this->save_to_library('theme', $result);

        return rest_ensure_response([
            'success'      => true,
            'type'         => 'theme',
            'name'         => $result['name'],
            'slug'         => $result['slug'],
            'download_url' => esc_url($result['zip_url']),
            'files'        => $result['files'],
            'file_count'   => count($result['files']),
        ]);
    }

    /**
     * Generate WordPress plugin ZIP
     */
    public function generate_plugin($request) {
        $design_system = $request->get_param('design_system') ?: get_transient('onpress_last_extraction');
        $slug    = $request->get_param('slug') ?: 'onpress-plugin';
        $name    = $request->get_param('name') ?: 'OnPress Plugin';
        $options = $request->get_param('options') ?: [];

        if (!$design_system) {
            return new WP_Error('no_design', 'No design system found. Extract a Figma file first.', ['status' => 400]);
        }

        $generator = new OnPress_Plugin_Generator($design_system, $slug, $name, $options);
        $result = $generator->generate_zip();

        if (is_wp_error($result)) {
            return $result;
        }

        $this->save_to_library('plugin', $result);

        return rest_ensure_response([
            'success'      => true,
            'type'         => 'plugin',
            'name'         => $result['name'],
            'slug'         => $result['slug'],
            'download_url' => esc_url($result['zip_url']),
            'files'        => $result['files'],
            'file_count'   => count($result['files']),
        ]);
    }

    /**
     * Install theme directly into WordPress
     */
    public function install_theme($request) {
        $design_system = $request->get_param('design_system') ?: get_transient('onpress_last_extraction');
        $slug = $request->get_param('slug') ?: 'onpress-theme';
        $name = $request->get_param('name') ?: 'OnPress Theme';

        if (!$design_system) {
            return new WP_Error('no_design', 'No design system found.', ['status' => 400]);
        }

        $generator = new OnPress_Theme_Generator($design_system, $slug, $name);
        $result = $generator->install();

        return rest_ensure_response([
            'success'   => true,
            'installed' => true,
            'type'      => 'theme',
            'slug'      => $result['slug'],
            'message'   => "Theme '{$result['name']}' installed! Go to Appearance → Themes to activate it.",
        ]);
    }

    /**
     * Install plugin directly into WordPress
     */
    public function install_plugin($request) {
        $design_system = $request->get_param('design_system') ?: get_transient('onpress_last_extraction');
        $slug = $request->get_param('slug') ?: 'onpress-plugin';
        $name = $request->get_param('name') ?: 'OnPress Plugin';

        if (!$design_system) {
            return new WP_Error('no_design', 'No design system found.', ['status' => 400]);
        }

        $generator = new OnPress_Plugin_Generator($design_system, $slug, $name);
        $result = $generator->install();

        return rest_ensure_response([
            'success'   => true,
            'installed' => true,
            'type'      => 'plugin',
            'slug'      => $result['slug'],
            'message'   => "Plugin '{$result['name']}' installed! Go to Plugins to activate it.",
        ]);
    }

    /**
     * Upload design tokens manually (JSON from Figma plugin export)
     */
    public function upload_tokens($request) {
        $tokens = $request->get_json_params();

        if (empty($tokens)) {
            return new WP_Error('no_tokens', 'No design tokens provided.', ['status' => 400]);
        }

        // If they uploaded the Figma plugin's design system output directly
        if (isset($tokens['colors']) || isset($tokens['typography'])) {
            set_transient('onpress_last_extraction', $tokens, HOUR_IN_SECONDS);
            return rest_ensure_response([
                'success' => true,
                'message' => 'Design tokens uploaded. Ready to generate.',
                'stats'   => [
                    'colors'     => count($tokens['colors'] ?? []),
                    'typography' => count($tokens['typography'] ?? []),
                    'components' => count($tokens['components'] ?? []),
                ],
            ]);
        }

        return new WP_Error('invalid_format', 'Unrecognized token format. Use OnPress Figma plugin export.', ['status' => 400]);
    }

    /**
     * List generated themes and plugins
     */
    public function list_library($request) {
        $library = get_option('onpress_library', []);
        return rest_ensure_response([
            'success' => true,
            'items'   => $library,
            'count'   => count($library),
        ]);
    }

    private function save_to_library($type, $result) {
        $library = get_option('onpress_library', []);
        $library[] = [
            'type'         => $type,
            'slug'         => $result['slug'],
            'name'         => $result['name'],
            'download_url' => $result['zip_url'] ?? '',
            'file_count'   => count($result['files']),
            'created_at'   => current_time('mysql'),
        ];
        // Keep last 50
        $library = array_slice($library, -50);
        update_option('onpress_library', $library);
    }
}
