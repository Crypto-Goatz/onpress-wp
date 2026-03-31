<?php
/**
 * OnPress Vault Bridge
 *
 * Connects to the user's 0nVault via OAuth, fetches encrypted credentials,
 * decrypts them client-side (browser JS), and stores them encrypted with WP salts.
 * This gives the WordPress site access to all connected services.
 */

defined('ABSPATH') || exit;

class OnPress_Vault {

    const VAULT_LIST_URL  = 'https://0nmcp.com/api/onpress/vault';
    const VAULT_FETCH_URL = 'https://0nmcp.com/api/onpress/vault';
    const CIPHER          = 'aes-256-cbc';

    /**
     * Initialize vault hooks.
     */
    public static function init() {
        add_action('rest_api_init', [__CLASS__, 'register_routes']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_assets']);
    }

    /**
     * Register REST API endpoints for vault operations.
     */
    public static function register_routes() {
        register_rest_route('onpress/v1', '/vault/list', [
            'methods'             => 'GET',
            'callback'            => [__CLASS__, 'api_list_entries'],
            'permission_callback' => function() { return current_user_can('manage_options'); },
        ]);

        register_rest_route('onpress/v1', '/vault/fetch', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'api_fetch_encrypted'],
            'permission_callback' => function() { return current_user_can('manage_options'); },
        ]);

        register_rest_route('onpress/v1', '/vault/store', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'api_store_decrypted'],
            'permission_callback' => function() { return current_user_can('manage_options'); },
        ]);

        register_rest_route('onpress/v1', '/vault/keys', [
            'methods'             => 'GET',
            'callback'            => [__CLASS__, 'api_get_stored_keys'],
            'permission_callback' => function() { return current_user_can('manage_options'); },
        ]);

        register_rest_route('onpress/v1', '/vault/clear', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'api_clear_vault'],
            'permission_callback' => function() { return current_user_can('manage_options'); },
        ]);
    }

    /**
     * List vault entries (names + hints only) from 0nMCP.
     */
    public static function api_list_entries() {
        $token = OnPress_OAuth::get_access_token();
        if (!$token) {
            return new WP_Error('not_connected', 'Not connected to 0nMCP', ['status' => 401]);
        }

        $response = wp_remote_get(self::VAULT_LIST_URL, [
            'timeout' => 15,
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Accept'        => 'application/json',
            ],
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('vault_error', $response->get_error_message(), ['status' => 502]);
        }

        $status = wp_remote_retrieve_response_code($response);
        $body   = json_decode(wp_remote_retrieve_body($response), true);

        if ($status !== 200) {
            return new WP_Error('vault_error', $body['message'] ?? 'Failed to fetch vault', ['status' => $status]);
        }

        // Merge with locally stored keys to show unlock status
        $local_keys = self::get_all_stored_services();

        $entries = array_map(function($entry) use ($local_keys) {
            $entry['unlocked'] = in_array($entry['service_name'], $local_keys, true);
            return $entry;
        }, $body['entries'] ?? []);

        return rest_ensure_response([
            'success' => true,
            'entries' => $entries,
            'count'   => count($entries),
        ]);
    }

    /**
     * Fetch encrypted vault entries for specified services.
     * Returns encrypted data for client-side decryption.
     */
    public static function api_fetch_encrypted($request) {
        $token = OnPress_OAuth::get_access_token();
        if (!$token) {
            return new WP_Error('not_connected', 'Not connected to 0nMCP', ['status' => 401]);
        }

        $services = $request->get_param('services');

        $response = wp_remote_post(self::VAULT_FETCH_URL, [
            'timeout' => 15,
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ],
            'body' => wp_json_encode(['services' => $services]),
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('vault_error', $response->get_error_message(), ['status' => 502]);
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        return rest_ensure_response($body);
    }

    /**
     * Store decrypted keys (received from browser after client-side decryption).
     * Re-encrypts with WordPress salts for server-side storage.
     */
    public static function api_store_decrypted($request) {
        $keys = $request->get_param('keys');

        if (!is_array($keys) || empty($keys)) {
            return new WP_Error('invalid_input', 'No keys provided', ['status' => 400]);
        }

        $stored = [];
        foreach ($keys as $entry) {
            if (empty($entry['service_name']) || empty($entry['key'])) {
                continue;
            }

            $service = sanitize_text_field($entry['service_name']);
            $key     = sanitize_text_field($entry['key']);

            self::store_key($service, $key);
            $stored[] = $service;
        }

        return rest_ensure_response([
            'success' => true,
            'stored'  => $stored,
            'count'   => count($stored),
        ]);
    }

    /**
     * Get list of locally stored (unlocked) keys.
     */
    public static function api_get_stored_keys() {
        $services = self::get_all_stored_services();

        $keys = [];
        foreach ($services as $service) {
            $key = self::get_key($service);
            $keys[] = [
                'service_name' => $service,
                'hint'         => $key ? self::mask_key($key) : null,
                'available'    => !empty($key),
            ];
        }

        return rest_ensure_response([
            'success' => true,
            'keys'    => $keys,
            'count'   => count($keys),
        ]);
    }

    /**
     * Clear all locally stored vault keys.
     */
    public static function api_clear_vault() {
        $services = self::get_all_stored_services();
        foreach ($services as $service) {
            delete_option('onpress_vault_' . sanitize_key($service));
        }
        delete_option('onpress_vault_services');

        return rest_ensure_response([
            'success' => true,
            'cleared' => count($services),
        ]);
    }

    // ── Storage helpers ─────────────────────────────────────────────────────

    /**
     * Store an API key encrypted with WordPress salts.
     */
    public static function store_key($service, $plaintext_key) {
        $key = self::get_encryption_key();
        $iv  = openssl_random_pseudo_bytes(openssl_cipher_iv_length(self::CIPHER));

        $encrypted = openssl_encrypt($plaintext_key, self::CIPHER, $key, 0, $iv);
        $stored    = base64_encode($iv . '::' . $encrypted);

        $safe_name = sanitize_key($service);
        update_option('onpress_vault_' . $safe_name, $stored, false);

        // Track which services are stored
        $services = get_option('onpress_vault_services', []);
        if (!in_array($service, $services, true)) {
            $services[] = $service;
            update_option('onpress_vault_services', $services, false);
        }
    }

    /**
     * Retrieve and decrypt a stored API key.
     *
     * @param string $service Service name (e.g., 'anthropic', 'stripe', 'crm')
     * @return string|false Decrypted key or false
     */
    public static function get_key($service) {
        $safe_name = sanitize_key($service);
        $stored = get_option('onpress_vault_' . $safe_name, '');

        if (empty($stored)) {
            return false;
        }

        $decoded = base64_decode($stored);
        if ($decoded === false || strpos($decoded, '::') === false) {
            return false;
        }

        list($iv, $encrypted) = explode('::', $decoded, 2);
        $key = self::get_encryption_key();

        $plaintext = openssl_decrypt($encrypted, self::CIPHER, $key, 0, $iv);
        return ($plaintext !== false) ? $plaintext : false;
    }

    /**
     * Check if a specific service key is available.
     */
    public static function has_key($service) {
        return (bool) self::get_key($service);
    }

    /**
     * Get list of all locally stored service names.
     */
    public static function get_all_stored_services() {
        return get_option('onpress_vault_services', []);
    }

    /**
     * Mask a key for display (show first 6 and last 4 chars).
     */
    private static function mask_key($key) {
        $len = strlen($key);
        if ($len <= 10) return str_repeat('*', $len);
        return substr($key, 0, 6) . '...' . substr($key, -4);
    }

    /**
     * Derive encryption key from WordPress salts.
     */
    private static function get_encryption_key() {
        return hash('sha256', wp_salt('secure_auth') . 'onpress_vault', true);
    }

    /**
     * Enqueue vault admin scripts.
     */
    public static function enqueue_admin_assets($hook) {
        if (strpos($hook, 'onpress') === false) {
            return;
        }

        wp_enqueue_script(
            'onpress-vault',
            plugin_dir_url(dirname(__FILE__)) . 'assets/js/vault-bridge.js',
            [],
            ONPRESS_VERSION,
            true
        );

        wp_localize_script('onpress-vault', 'onpressVault', [
            'restUrl' => rest_url('onpress/v1/vault/'),
            'nonce'   => wp_create_nonce('wp_rest'),
        ]);
    }
}
