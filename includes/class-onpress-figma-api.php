<?php
/**
 * OnPress Figma API Client
 * Reads Figma files via REST API and extracts design data
 */

defined('ABSPATH') || exit;

class OnPress_Figma_API {

    private $token;
    private $base_url = 'https://api.figma.com/v1';

    public function __construct($token = null) {
        $this->token = $token ?: get_option('onpress_figma_token', '');
    }

    /**
     * Parse a Figma URL into file key and optional node ID
     * Supports: figma.com/file/KEY/name, figma.com/design/KEY/name
     */
    public static function parse_url($url) {
        $url = trim($url);

        // figma.com/file/KEY/... or figma.com/design/KEY/...
        if (preg_match('#figma\.com/(?:file|design|proto)/([a-zA-Z0-9]+)#', $url, $m)) {
            $result = ['file_key' => $m[1], 'node_id' => null];

            // Check for node-id param
            if (preg_match('#node-id=([^&]+)#', $url, $n)) {
                $result['node_id'] = urldecode($n[1]);
            }

            return $result;
        }

        // Raw file key
        if (preg_match('/^[a-zA-Z0-9]{22,}$/', $url)) {
            return ['file_key' => $url, 'node_id' => null];
        }

        return null;
    }

    /**
     * Get full file data
     */
    public function get_file($file_key) {
        return $this->request("/files/{$file_key}");
    }

    /**
     * Get specific nodes
     */
    public function get_nodes($file_key, $node_ids) {
        $ids = implode(',', array_map('urlencode', (array) $node_ids));
        return $this->request("/files/{$file_key}/nodes?ids={$ids}");
    }

    /**
     * Get file styles (colors, typography, effects)
     */
    public function get_styles($file_key) {
        return $this->request("/files/{$file_key}/styles");
    }

    /**
     * Get file components
     */
    public function get_components($file_key) {
        return $this->request("/files/{$file_key}/components");
    }

    /**
     * Export nodes as images
     */
    public function export_images($file_key, $node_ids, $format = 'PNG', $scale = 2) {
        $ids = implode(',', array_map('urlencode', (array) $node_ids));
        return $this->request("/images/{$file_key}?ids={$ids}&format={$format}&scale={$scale}");
    }

    /**
     * Get image fill URLs
     */
    public function get_image_fills($file_key) {
        return $this->request("/files/{$file_key}/images");
    }

    /**
     * Make API request
     */
    private function request($endpoint) {
        if (empty($this->token)) {
            return new WP_Error('no_token', 'Figma Personal Access Token not configured. Go to OnPress → Settings.');
        }

        $url = $this->base_url . $endpoint;

        $response = wp_remote_get($url, [
            'headers' => [
                'X-Figma-Token' => $this->token,
            ],
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($code === 403) {
            return new WP_Error('auth_failed', 'Figma authentication failed. Check your Personal Access Token in OnPress → Settings.');
        }

        if ($code === 404) {
            return new WP_Error('not_found', 'Figma file not found. Check the URL and make sure you have access.');
        }

        if ($code !== 200) {
            return new WP_Error('api_error', "Figma API returned {$code}: " . ($data['err'] ?? $body));
        }

        return $data;
    }
}
