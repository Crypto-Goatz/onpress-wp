<?php
/**
 * OnPress OAuth 2.0 Client for 0nmcp.com
 *
 * Handles authorization flow, token exchange, refresh, and encrypted storage.
 * OAuth client: ONPRESS_WP registered in 0nmcp.com oauth_clients table.
 */

defined('ABSPATH') || exit;

class OnPress_OAuth {

    const AUTH_URL    = 'https://www.0nmcp.com/api/oauth/authorize';
    const TOKEN_URL   = 'https://www.0nmcp.com/api/oauth/token';
    const USERINFO_URL = 'https://www.0nmcp.com/api/oauth/userinfo';
    const CLIENT_ID     = 'ONPRESS_WP';
    const SCOPES        = 'vault:read runs:spend';
    const CIPHER        = 'aes-256-cbc';

    /**
     * Client secret for ONPRESS_WP. Set it in wp-config.php:
     *   define('ONPRESS_CLIENT_SECRET', '...');
     * It is never shipped in the plugin source.
     */
    private static function client_secret() {
        return defined('ONPRESS_CLIENT_SECRET') ? (string) ONPRESS_CLIENT_SECRET : '';
    }

    /**
     * Build the OAuth consent URL with CSRF state.
     */
    public static function get_authorize_url() {
        // Self-validating state: HMAC-signed timestamp — no server-side storage needed.
        // WP Engine's aggressive caching makes server-side state storage unreliable.
        // Instead, the state IS the proof: HMAC(timestamp, secret_key)
        $timestamp = time();
        $secret    = wp_salt('auth') . 'onpress_oauth';
        $signature = hash_hmac('sha256', $timestamp . '|' . self::CLIENT_ID, $secret);
        $state     = $timestamp . '.' . substr($signature, 0, 32);

        $redirect_uri = self::get_redirect_uri();

        $params = [
            'response_type' => 'code',
            'client_id'     => self::CLIENT_ID,
            'redirect_uri'  => $redirect_uri,
            'scope'         => self::SCOPES,
            'state'         => $state,
        ];

        return self::AUTH_URL . '?' . http_build_query($params);
    }

    /**
     * Handle the OAuth callback: verify state, exchange code for token.
     *
     * @param string $code  Authorization code from 0nmcp.com
     * @param string $state CSRF state parameter
     * @return true|WP_Error
     */
    public static function handle_callback($code, $state) {
        // Self-validating state — no server-side storage.
        // State format: "timestamp.signature" — we re-derive the signature and compare.
        if (empty($state) || strpos($state, '.') === false) {
            return new WP_Error('invalid_state', __('Invalid state format. Please try connecting again.', 'onpress'));
        }

        list($timestamp, $received_sig) = explode('.', $state, 2);
        $timestamp = (int) $timestamp;

        // Verify the signature matches (proves we generated this state)
        $secret       = wp_salt('auth') . 'onpress_oauth';
        $expected_sig = substr(hash_hmac('sha256', $timestamp . '|' . self::CLIENT_ID, $secret), 0, 32);

        if (!hash_equals($expected_sig, $received_sig)) {
            error_log('[OnPress OAuth] Signature mismatch — tampering detected');
            return new WP_Error('invalid_state', __('OAuth state verification failed. Please try again.', 'onpress'));
        }

        // Verify not expired (10 minute window)
        $age = time() - $timestamp;
        if ($age > 600 || $age < -30) {
            error_log('[OnPress OAuth] State expired — age: ' . $age . 's');
            return new WP_Error('state_expired', __('Connection timed out. Please try again.', 'onpress'));
        }

        error_log('[OnPress OAuth] State verified OK — age: ' . $age . 's');

        if (self::client_secret() === '') {
            return new WP_Error('not_configured', __('OnPress is missing ONPRESS_CLIENT_SECRET in wp-config.php.', 'onpress'));
        }

        // Exchange code for token
        $response = wp_remote_post(self::TOKEN_URL, [
            'timeout' => 30,
            'body'    => [
                'grant_type'    => 'authorization_code',
                'code'          => $code,
                'client_id'     => self::CLIENT_ID,
                'client_secret' => self::client_secret(),
                'redirect_uri'  => self::get_redirect_uri(),
            ],
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('token_request_failed', __('Could not reach 0nmcp.com. Try again.', 'onpress'));
        }

        $status = wp_remote_retrieve_response_code($response);
        $body   = json_decode(wp_remote_retrieve_body($response), true);

        if ($status !== 200 || empty($body['access_token'])) {
            $msg = $body['error_description'] ?? $body['error'] ?? 'Unknown error';
            return new WP_Error('token_exchange_failed', sprintf(__('Token exchange failed: %s', 'onpress'), $msg));
        }

        // Store encrypted token data
        $token_data = [
            'access_token'  => $body['access_token'],
            'refresh_token' => $body['refresh_token'] ?? '',
            'expires_at'    => time() + intval($body['expires_in'] ?? 3600),
            'scope'         => $body['scope'] ?? self::SCOPES,
        ];

        self::store_token($token_data);

        // Fetch and cache user info
        self::fetch_user_info($body['access_token']);

        return true;
    }

    /**
     * Get a valid access token, auto-refreshing if expired.
     *
     * @return string|false Access token or false if not connected
     */
    public static function get_access_token() {
        $token_data = self::get_token_data();
        if (!$token_data) {
            return false;
        }

        // Check expiry with 60s buffer
        if (!empty($token_data['expires_at']) && $token_data['expires_at'] < (time() + 60)) {
            if (!empty($token_data['refresh_token'])) {
                $refreshed = self::refresh_token($token_data['refresh_token']);
                if ($refreshed) {
                    return $refreshed;
                }
            }
            // Refresh failed — disconnect
            self::disconnect();
            return false;
        }

        return $token_data['access_token'];
    }

    /**
     * Check if a valid OAuth connection exists.
     */
    public static function is_connected() {
        return (bool) self::get_access_token();
    }

    /**
     * Get cached user info.
     *
     * @return array|false
     */
    public static function get_user_info() {
        return get_option('onpress_oauth_user', false);
    }

    /**
     * Disconnect: clear all OAuth data.
     */
    public static function disconnect() {
        delete_option('onpress_oauth_token');
        delete_option('onpress_oauth_user');
        delete_transient('onpress_oauth_state');
    }

    /**
     * Refresh an expired access token.
     *
     * @param string $refresh_token
     * @return string|false New access token or false
     */
    private static function refresh_token($refresh_token) {
        if (self::client_secret() === '') {
            error_log('[OnPress OAuth] ONPRESS_CLIENT_SECRET is not defined in wp-config.php');
            return false;
        }
        $response = wp_remote_post(self::TOKEN_URL, [
            'timeout' => 30,
            'body'    => [
                'grant_type'    => 'refresh_token',
                'refresh_token' => $refresh_token,
                'client_id'     => self::CLIENT_ID,
                'client_secret' => self::client_secret(),
            ],
        ]);

        if (is_wp_error($response)) {
            return false;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (empty($body['access_token'])) {
            return false;
        }

        $token_data = [
            'access_token'  => $body['access_token'],
            'refresh_token' => $body['refresh_token'] ?? $refresh_token,
            'expires_at'    => time() + intval($body['expires_in'] ?? 3600),
            'scope'         => $body['scope'] ?? self::SCOPES,
        ];

        self::store_token($token_data);
        return $body['access_token'];
    }

    /**
     * Fetch user info from 0nmcp.com and cache it.
     */
    private static function fetch_user_info($access_token) {
        $response = wp_remote_get(self::USERINFO_URL, [
            'timeout' => 15,
            'headers' => ['Authorization' => 'Bearer ' . $access_token],
        ]);

        if (is_wp_error($response)) {
            return;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (!empty($body['email'])) {
            update_option('onpress_oauth_user', [
                'email' => sanitize_email($body['email']),
                'name'  => sanitize_text_field($body['name'] ?? ''),
                'plan'  => sanitize_text_field($body['plan'] ?? 'free'),
            ]);
        }
    }

    /**
     * Encrypt and store token data.
     */
    private static function store_token($token_data) {
        $json = wp_json_encode($token_data);
        $key  = self::get_encryption_key();
        $iv   = openssl_random_pseudo_bytes(openssl_cipher_iv_length(self::CIPHER));

        $encrypted = openssl_encrypt($json, self::CIPHER, $key, 0, $iv);
        $stored    = base64_encode($iv . '::' . $encrypted);

        update_option('onpress_oauth_token', $stored, false); // no autoload
    }

    /**
     * Decrypt and retrieve token data.
     *
     * @return array|false
     */
    private static function get_token_data() {
        $stored = get_option('onpress_oauth_token', '');
        if (empty($stored)) {
            return false;
        }

        $decoded = base64_decode($stored);
        if ($decoded === false || strpos($decoded, '::') === false) {
            return false;
        }

        list($iv, $encrypted) = explode('::', $decoded, 2);
        $key  = self::get_encryption_key();
        $json = openssl_decrypt($encrypted, self::CIPHER, $key, 0, $iv);

        if ($json === false) {
            return false;
        }

        $data = json_decode($json, true);
        if (!is_array($data) || empty($data['access_token'])) {
            return false;
        }

        return $data;
    }

    /**
     * Derive encryption key from WordPress salts.
     */
    private static function get_encryption_key() {
        return hash('sha256', wp_salt('secure_auth') . 'onpress_oauth', true);
    }

    /**
     * Get the OAuth redirect URI for this WP installation.
     */
    public static function get_redirect_uri() {
        return admin_url('admin.php?page=onpress-connect&onpress_oauth_callback=1');
    }
}
