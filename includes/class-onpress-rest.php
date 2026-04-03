<?php
/**
 * OnPress REST API
 * Handles Figma extraction + WordPress generation via AJAX/REST.
 * v2.0 adds cloud endpoints for 0nmcp.com integration.
 */

defined('ABSPATH') || exit;

class OnPress_REST {

    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes() {
        $ns = 'onpress/v1';

        // ── Existing Local Endpoints ──

        register_rest_route($ns, '/extract', [
            'methods'             => 'POST',
            'callback'            => [$this, 'extract_design'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/generate/theme', [
            'methods'             => 'POST',
            'callback'            => [$this, 'generate_theme'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/generate/plugin', [
            'methods'             => 'POST',
            'callback'            => [$this, 'generate_plugin'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/install/theme', [
            'methods'             => 'POST',
            'callback'            => [$this, 'install_theme'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/install/plugin', [
            'methods'             => 'POST',
            'callback'            => [$this, 'install_plugin'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/library', [
            'methods'             => 'GET',
            'callback'            => [$this, 'list_library'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/upload-tokens', [
            'methods'             => 'POST',
            'callback'            => [$this, 'upload_tokens'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        // ── v2.0 Cloud Endpoints ──

        register_rest_route($ns, '/connection/status', [
            'methods'             => 'GET',
            'callback'            => [$this, 'connection_status'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/connection/disconnect', [
            'methods'             => 'POST',
            'callback'            => [$this, 'connection_disconnect'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/extract/cloud', [
            'methods'             => 'POST',
            'callback'            => [$this, 'extract_cloud'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/generate/cloud/(?P<type>theme|plugin)', [
            'methods'             => 'POST',
            'callback'            => [$this, 'generate_cloud'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/generation/(?P<id>[a-zA-Z0-9_-]+)', [
            'methods'             => 'GET',
            'callback'            => [$this, 'generation_status'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/download/(?P<id>[a-zA-Z0-9_-]+)', [
            'methods'             => 'GET',
            'callback'            => [$this, 'download_generation'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/download/(?P<id>[a-zA-Z0-9_-]+)/install', [
            'methods'             => 'POST',
            'callback'            => [$this, 'download_and_install'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/settings/mode', [
            'methods'             => 'POST',
            'callback'            => [$this, 'save_mode'],
            'permission_callback' => [$this, 'check_admin'],
        ]);
    }

    public function check_admin() {
        return current_user_can('manage_options');
    }

    /* ═══════════════════════════════════════
       CONNECTION ENDPOINTS (v2.0)
       ═══════════════════════════════════════ */

    /**
     * Check OAuth connection status.
     */
    public function connection_status() {
        $connected = OnPress_OAuth::is_connected();
        $user      = OnPress_OAuth::get_user_info();

        return rest_ensure_response([
            'connected' => $connected,
            'user'      => $connected ? $user : null,
            'mode'      => get_option('onpress_mode', 'local'),
        ]);
    }

    /**
     * Disconnect from 0nmcp.com.
     */
    public function connection_disconnect() {
        OnPress_OAuth::disconnect();
        return rest_ensure_response([
            'success'   => true,
            'connected' => false,
        ]);
    }

    /* ═══════════════════════════════════════
       CLOUD ENDPOINTS (v2.0)
       ═══════════════════════════════════════ */

    /**
     * Extract design via 0nmcp.com cloud API (uses user's Figma OAuth token).
     */
    public function extract_cloud($request) {
        $figma_url = $request->get_param('figma_url');

        if (empty($figma_url)) {
            return new WP_Error('missing_url', __('Figma URL is required.', 'onpress'), ['status' => 400]);
        }

        $result = OnPress_API_Client::extract_design($figma_url);

        if (is_wp_error($result)) {
            return $result;
        }

        // Cache locally for session use
        if (!empty($result['design_system'])) {
            set_transient('onpress_last_extraction', $result['design_system'], HOUR_IN_SECONDS);
        }

        return rest_ensure_response([
            'success'       => true,
            'design_system' => $result['design_system'] ?? $result,
            'stats'         => $result['stats'] ?? [
                'colors'     => count($result['design_system']['colors'] ?? []),
                'typography' => count($result['design_system']['typography'] ?? []),
                'components' => count($result['design_system']['components'] ?? []),
                'pages'      => count($result['design_system']['pages'] ?? []),
            ],
        ]);
    }

    /**
     * Start cloud generation via 0nmcp.com.
     */
    public function generate_cloud($request) {
        $type          = $request->get_param('type');
        $design_system = $request->get_param('design_system') ?: get_transient('onpress_last_extraction');
        $slug          = $request->get_param('slug') ?: 'onpress-' . $type;
        $name          = $request->get_param('name') ?: 'OnPress ' . ucfirst($type);

        if (!$design_system) {
            return new WP_Error('no_design', __('No design system found. Extract a Figma file first.', 'onpress'), ['status' => 400]);
        }

        $result = OnPress_API_Client::generate($type, $design_system, [
            'slug'    => $slug,
            'name'    => $name,
            'options' => $request->get_param('options') ?: [],
        ]);

        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response([
            'success'       => true,
            'generation_id' => $result['generation_id'] ?? $result['id'] ?? null,
            'status'        => $result['status'] ?? 'processing',
            'message'       => $result['message'] ?? 'Generation started.',
        ]);
    }

    /**
     * Poll generation status from cloud.
     */
    public function generation_status($request) {
        $id = $request->get_param('id');

        $result = OnPress_API_Client::get_status($id);

        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response([
            'success' => true,
            'status'  => $result['status'] ?? 'unknown',
            'message' => $result['message'] ?? '',
            'error'   => $result['error'] ?? null,
        ]);
    }

    /**
     * Download a cloud generation as ZIP and return URL.
     */
    public function download_generation($request) {
        $id = $request->get_param('id');

        $filepath = OnPress_API_Client::download($id);

        if (is_wp_error($filepath)) {
            return $filepath;
        }

        $upload_dir = wp_upload_dir();
        $url = str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $filepath);

        // Save to library
        $this->save_to_library('cloud', [
            'slug'     => 'cloud-' . $id,
            'name'     => 'Cloud Generation ' . $id,
            'zip_url'  => $url,
            'files'    => [],
        ]);

        return rest_ensure_response([
            'success'      => true,
            'download_url' => esc_url($url),
            'file_path'    => $filepath,
        ]);
    }

    /**
     * Download a cloud generation and install directly.
     */
    public function download_and_install($request) {
        $id   = $request->get_param('id');
        $type = $request->get_param('type') ?: 'theme';

        $filepath = OnPress_API_Client::download($id);

        if (is_wp_error($filepath)) {
            return $filepath;
        }

        $result = OnPress_API_Client::install_from_zip($filepath, $type);

        if (is_wp_error($result)) {
            return $result;
        }

        // Clean up ZIP after install
        @unlink($filepath);

        $label = ucfirst($type);
        return rest_ensure_response([
            'success'   => true,
            'installed' => true,
            'type'      => $type,
            'slug'      => $result['slug'],
            'message'   => sprintf(
                __('%s installed! Go to %s to activate it.', 'onpress'),
                $label,
                $type === 'theme' ? __('Appearance → Themes', 'onpress') : __('Plugins', 'onpress')
            ),
        ]);
    }

    /**
     * Save user's mode preference.
     */
    public function save_mode($request) {
        $mode = $request->get_param('mode');
        if (!in_array($mode, ['connected', 'local'], true)) {
            return new WP_Error('invalid_mode', __('Invalid mode.', 'onpress'), ['status' => 400]);
        }

        update_option('onpress_mode', $mode);

        return rest_ensure_response([
            'success' => true,
            'mode'    => $mode,
        ]);
    }

    /* ═══════════════════════════════════════
       LOCAL ENDPOINTS (v1.x — unchanged)
       ═══════════════════════════════════════ */

    /**
     * Extract design system from Figma URL (local mode).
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

        $file_data = $api->get_file($parsed['file_key']);
        if (is_wp_error($file_data)) {
            return $file_data;
        }

        $design_system = OnPress_Extractor::extract($file_data);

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
     * Generate WordPress theme ZIP (local mode).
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
     * Generate WordPress plugin ZIP (local mode).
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
     * Install theme directly into WordPress (local mode).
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
     * Install plugin directly into WordPress (local mode).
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
     * Upload design tokens manually.
     */
    public function upload_tokens($request) {
        $tokens = $request->get_json_params();

        if (empty($tokens)) {
            return new WP_Error('no_tokens', 'No design tokens provided.', ['status' => 400]);
        }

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
     * List generated themes and plugins.
     */
    public function list_library($request) {
        $library = get_option('onpress_library', []);
        return rest_ensure_response([
            'success' => true,
            'items'   => $library,
            'count'   => count($library),
        ]);
    }

    /* ═══════════════════════════════════════
       HELPERS
       ═══════════════════════════════════════ */

    private function save_to_library($type, $result) {
        $library = get_option('onpress_library', []);
        $library[] = [
            'type'         => $type,
            'slug'         => $result['slug'],
            'name'         => $result['name'],
            'download_url' => $result['zip_url'] ?? '',
            'file_count'   => count($result['files'] ?? []),
            'created_at'   => current_time('mysql'),
        ];
        // Keep last 50
        $library = array_slice($library, -50);
        update_option('onpress_library', $library);
    }
}
