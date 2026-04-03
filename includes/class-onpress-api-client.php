<?php
/**
 * OnPress API Client for 0nmcp.com
 *
 * HTTP client that proxies requests to the 0nmcp.com cloud API.
 * Uses Bearer token auth via OnPress_OAuth.
 */

defined('ABSPATH') || exit;

class OnPress_API_Client {

    const BASE_URL = 'https://0nmcp.com/api/onpress';

    /**
     * Extract design system from a Figma URL via cloud.
     *
     * @param string $figma_url Figma design URL
     * @return array|WP_Error Design system data or error
     */
    public static function extract_design($figma_url) {
        return self::request('POST', '/extract', [
            'figma_url' => $figma_url,
        ]);
    }

    /**
     * Start a cloud generation (theme or plugin).
     *
     * @param string $type          'theme' or 'plugin'
     * @param array  $design_system Extracted design tokens
     * @param array  $config        Generation config (slug, name, options)
     * @return array|WP_Error Response with generation_id or error
     */
    public static function generate($type, $design_system, $config) {
        return self::request('POST', '/generate', [
            'type'          => $type,
            'design_system' => $design_system,
            'slug'          => $config['slug'] ?? 'onpress-output',
            'name'          => $config['name'] ?? 'OnPress Output',
            'options'       => $config['options'] ?? [],
            'source'        => 'wordpress',
            'wp_version'    => get_bloginfo('version'),
            'plugin_version' => ONPRESS_VERSION,
        ]);
    }

    /**
     * Poll generation status.
     *
     * @param string $generation_id
     * @return array|WP_Error Status data or error
     */
    public static function get_status($generation_id) {
        return self::request('GET', '/projects/' . urlencode($generation_id));
    }

    /**
     * Download a completed generation as ZIP.
     *
     * @param string $generation_id
     * @return string|WP_Error Local file path to downloaded ZIP or error
     */
    public static function download($generation_id) {
        $token = OnPress_OAuth::get_access_token();
        if (!$token) {
            return new WP_Error('not_connected', __('Not connected to 0nMCP. Please connect first.', 'onpress'));
        }

        $url = self::BASE_URL . '/download/' . urlencode($generation_id);

        $response = wp_remote_get($url, [
            'timeout' => 120,
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Accept'        => 'application/zip',
            ],
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);

        if ($status === 401) {
            OnPress_OAuth::disconnect();
            return new WP_Error('auth_expired', __('Session expired. Please reconnect to 0nMCP.', 'onpress'));
        }

        if ($status !== 200) {
            $body = json_decode(wp_remote_retrieve_body($response), true);
            return new WP_Error(
                'download_failed',
                $body['error'] ?? __('Download failed.', 'onpress'),
                ['status' => $status]
            );
        }

        // Save ZIP to uploads directory
        $upload_dir = wp_upload_dir();
        $onpress_dir = $upload_dir['basedir'] . '/onpress/downloads';
        wp_mkdir_p($onpress_dir);

        $filename = 'cloud-' . $generation_id . '.zip';
        $filepath = $onpress_dir . '/' . $filename;

        $written = file_put_contents($filepath, wp_remote_retrieve_body($response));
        if ($written === false) {
            return new WP_Error('write_failed', __('Could not save downloaded file.', 'onpress'));
        }

        return $filepath;
    }

    /**
     * Install a cloud-generated ZIP directly into WordPress.
     *
     * @param string $filepath Path to the ZIP file
     * @param string $type     'theme' or 'plugin'
     * @return array|WP_Error Installation result
     */
    public static function install_from_zip($filepath, $type) {
        if (!file_exists($filepath)) {
            return new WP_Error('file_missing', __('ZIP file not found.', 'onpress'));
        }

        $target_dir = ($type === 'theme')
            ? get_theme_root()
            : WP_PLUGIN_DIR;

        $zip = new ZipArchive();
        if ($zip->open($filepath) !== true) {
            return new WP_Error('zip_open_failed', __('Could not open ZIP file.', 'onpress'));
        }

        // Get the root directory name from the ZIP
        $first_entry = $zip->getNameIndex(0);
        $slug = rtrim(explode('/', $first_entry)[0], '/');

        $extract_path = $target_dir . '/' . $slug;

        // Remove existing if present
        if (is_dir($extract_path)) {
            self::remove_directory($extract_path);
        }

        $zip->extractTo($target_dir);
        $zip->close();

        return [
            'installed' => true,
            'slug'      => $slug,
            'path'      => $extract_path,
            'type'      => $type,
        ];
    }

    /**
     * Make an authenticated API request to 0nmcp.com.
     *
     * @param string $method  HTTP method
     * @param string $path    API path (relative to BASE_URL)
     * @param array  $body    Request body (for POST)
     * @return array|WP_Error Response data or error
     */
    private static function request($method, $path, $body = null) {
        $token = OnPress_OAuth::get_access_token();
        if (!$token) {
            return new WP_Error('not_connected', __('Not connected to 0nMCP. Please connect first.', 'onpress'));
        }

        $url = self::BASE_URL . $path;

        $args = [
            'method'  => $method,
            'timeout' => 60,
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
                'X-OnPress-Version' => ONPRESS_VERSION,
            ],
        ];

        if ($body !== null && $method === 'POST') {
            $args['body'] = wp_json_encode($body);
        }

        $response = ($method === 'GET')
            ? wp_remote_get($url, $args)
            : wp_remote_post($url, $args);

        if (is_wp_error($response)) {
            return new WP_Error('api_request_failed', __('Could not reach 0nmcp.com. Please try again.', 'onpress'));
        }

        $status = wp_remote_retrieve_response_code($response);
        $data   = json_decode(wp_remote_retrieve_body($response), true);

        // Handle specific status codes
        if ($status === 401) {
            OnPress_OAuth::disconnect();
            return new WP_Error('auth_expired', __('Session expired. Please reconnect to 0nMCP.', 'onpress'));
        }

        if ($status === 429) {
            $retry_after = wp_remote_retrieve_header($response, 'retry-after') ?: '60';
            return new WP_Error(
                'rate_limited',
                sprintf(__('Rate limited. Please try again in %s seconds.', 'onpress'), $retry_after),
                ['status' => 429, 'retry_after' => intval($retry_after)]
            );
        }

        if ($status >= 500) {
            return new WP_Error(
                'server_error',
                __('0nmcp.com is experiencing issues. Try Local Mode or try again later.', 'onpress'),
                ['status' => $status]
            );
        }

        if ($status >= 400) {
            $msg = $data['error'] ?? $data['message'] ?? __('Request failed.', 'onpress');
            return new WP_Error('api_error', $msg, ['status' => $status]);
        }

        return $data;
    }

    /**
     * Recursively remove a directory.
     */
    private static function remove_directory($dir) {
        if (!is_dir($dir)) return;
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getRealPath()) : unlink($item->getRealPath());
        }
        rmdir($dir);
    }
}
