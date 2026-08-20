<?php
/**
 * OnPress AI Chat Module
 *
 * Adds an AI chat widget to WordPress sites connected via OnPress.
 * Two modes: connected (proxied through 0nmcp.com) or local (user's own Anthropic key).
 */

defined('ABSPATH') || exit;

class OnPress_Chat {

    const CIPHER     = 'aes-256-cbc';
    const MAX_MSG    = 500;     // Max characters per message
    const MAX_HIST   = 20;      // Max conversation messages sent to API
    const CONTEXT_TTL = DAY_IN_SECONDS;

    public function __construct() {
        add_action('admin_init',          [$this, 'register_settings']);
        add_action('wp_enqueue_scripts',  [$this, 'enqueue_widget']);
        add_action('rest_api_init',       [$this, 'register_routes']);
    }

    /* ═══════════════════════════════════════
       SETTINGS
       ═══════════════════════════════════════ */

    public function register_settings() {
        $settings = [
            'onpress_chat_enabled',
            'onpress_chat_name',
            'onpress_chat_welcome',
            'onpress_chat_personality',
            'onpress_chat_position',
            'onpress_chat_color',
            'onpress_chat_rate_limit',
            'onpress_chat_capabilities',
            'onpress_chat_custom_context',
        ];
        foreach ($settings as $key) {
            register_setting('onpress_chat_settings', $key);
        }
    }

    /**
     * Get all chat settings with defaults.
     */
    public static function get_chat_settings() {
        $site_name = get_bloginfo('name');
        return [
            'enabled'        => (bool) get_option('onpress_chat_enabled', false),
            'name'           => get_option('onpress_chat_name', 'Chat Assistant'),
            'welcome'        => get_option('onpress_chat_welcome', 'Hi! How can I help you today?'),
            'personality'    => get_option('onpress_chat_personality', "You are a helpful assistant for {$site_name}."),
            'position'       => get_option('onpress_chat_position', 'bottom-right'),
            'color'          => get_option('onpress_chat_color', '#8B6F5C'),
            'rate_limit'     => (int) get_option('onpress_chat_rate_limit', 20),
            'capabilities'   => get_option('onpress_chat_capabilities', ['faq', 'booking', 'page_builder']),
            'custom_context' => get_option('onpress_chat_custom_context', ''),
        ];
    }

    /**
     * Check if chat is ready to serve (enabled + has API access).
     */
    public static function is_chat_available() {
        if (! get_option('onpress_chat_enabled', false)) {
            return false;
        }
        // Connected mode: OAuth token exists
        if (OnPress_OAuth::is_connected()) {
            return true;
        }
        // Local mode: has Anthropic key
        $key = self::get_anthropic_key();
        return ! empty($key);
    }

    /* ═══════════════════════════════════════
       FRONTEND WIDGET ENQUEUE
       ═══════════════════════════════════════ */

    public function enqueue_widget() {
        if (is_admin() || ! self::is_chat_available()) {
            return;
        }

        $settings = self::get_chat_settings();

        wp_enqueue_style(
            'onpress-chat-widget',
            ONPRESS_URL . 'assets/css/onpress-chat-widget.css',
            [],
            ONPRESS_VERSION
        );

        wp_enqueue_script(
            'onpress-chat-widget',
            ONPRESS_URL . 'assets/js/onpress-chat-widget.js',
            [],
            ONPRESS_VERSION,
            true
        );

        wp_localize_script('onpress-chat-widget', 'onpressChat', [
            'restUrl'      => esc_url_raw(rest_url()),
            'nonce'        => wp_create_nonce('wp_rest'),
            'chatName'     => esc_html($settings['name']),
            'welcome'      => esc_html($settings['welcome']),
            'color'        => sanitize_hex_color($settings['color']) ?: '#8B6F5C',
            'position'     => $settings['position'] === 'bottom-left' ? 'bottom-left' : 'bottom-right',
            'capabilities' => $settings['capabilities'],
            'enabled'      => true,
        ]);
    }

    /* ═══════════════════════════════════════
       REST ENDPOINTS
       ═══════════════════════════════════════ */

    public function register_routes() {
        $ns = 'onpress/v1';

        register_rest_route($ns, '/chat', [
            'methods'             => 'POST',
            'callback'            => [$this, 'handle_chat'],
            'permission_callback' => '__return_true', // Public, rate-limited
        ]);

        register_rest_route($ns, '/chat/context', [
            'methods'             => 'GET',
            'callback'            => [$this, 'get_context'],
            'permission_callback' => [$this, 'check_admin'],
        ]);

        register_rest_route($ns, '/chat/context/refresh', [
            'methods'             => 'POST',
            'callback'            => [$this, 'refresh_context'],
            'permission_callback' => [$this, 'check_admin'],
        ]);
    }

    public function check_admin() {
        return current_user_can('manage_options');
    }

    /* ═══════════════════════════════════════
       CHAT HANDLER
       ═══════════════════════════════════════ */

    /**
     * POST /onpress/v1/chat
     * Public endpoint — rate-limited by IP.
     */
    public function handle_chat($request) {
        // Rate limit check
        $rate_error = $this->rate_limit_check();
        if ($rate_error) {
            return $rate_error;
        }

        $message      = $request->get_param('message');
        $conversation = $request->get_param('conversation');
        $session_id   = $request->get_param('session_id');
        $image        = $request->get_param('image');

        // Validate message
        if (empty($message) || ! is_string($message)) {
            return new WP_Error('invalid_message', __('Message is required.', 'onpress'), ['status' => 400]);
        }

        $message = sanitize_textarea_field($message);
        if (mb_strlen($message) > self::MAX_MSG) {
            $message = mb_substr($message, 0, self::MAX_MSG);
        }

        // Sanitize conversation history
        $history = [];
        if (is_array($conversation)) {
            $conversation = array_slice($conversation, -self::MAX_HIST);
            foreach ($conversation as $msg) {
                if (isset($msg['role'], $msg['content'])
                    && in_array($msg['role'], ['user', 'assistant'], true)
                    && is_string($msg['content'])
                ) {
                    $history[] = [
                        'role'    => $msg['role'],
                        'content' => mb_substr(sanitize_textarea_field($msg['content']), 0, 2000),
                    ];
                }
            }
        }

        // Build payload
        $settings     = self::get_chat_settings();
        $site_context = $this->extract_site_context();

        $payload = [
            'message'      => $message,
            'conversation' => $history,
            'session_id'   => sanitize_text_field($session_id ?: ''),
            'site_context'  => $site_context,
            'capabilities' => $settings['capabilities'],
            'personality'  => $settings['personality'],
        ];

        // Add image if vision enabled and image provided
        if (! empty($image) && is_string($image) && in_array('vision', $settings['capabilities'], true)) {
            // Only accept base64 JPEG/PNG, limit to ~1MB encoded
            if (strlen($image) < 1400000 && preg_match('/^data:image\/(jpeg|png);base64,/', $image)) {
                $payload['image'] = $image;
            }
        }

        // Route: try cloud first, fall back to Groq (free), then local Anthropic
        $result = null;

        if (OnPress_OAuth::is_connected()) {
            $result = $this->proxy_to_cloud($payload);
        }

        // Fallback to Groq (free) if cloud fails or not connected
        if (!$result || is_wp_error($result)) {
            $result = $this->call_groq_free($payload);
        }

        // Last resort: local Anthropic key
        if (!$result || is_wp_error($result)) {
            $result = $this->call_local_anthropic($payload);
        }

        if (is_wp_error($result)) {
            return $result;
        }

        return rest_ensure_response([
            'success' => true,
            'reply'   => $result['reply'] ?? '',
            'actions' => $result['actions'] ?? [],
        ]);
    }

    /**
     * GET /onpress/v1/chat/context — admin only.
     */
    public function get_context() {
        $context = $this->extract_site_context();
        $custom  = get_option('onpress_chat_custom_context', '');

        return rest_ensure_response([
            'success'        => true,
            'site_context'   => $context,
            'custom_context' => $custom,
        ]);
    }

    /**
     * POST /onpress/v1/chat/context/refresh — admin only.
     */
    public function refresh_context() {
        delete_transient('onpress_chat_site_context');
        $context = $this->extract_site_context();

        return rest_ensure_response([
            'success'      => true,
            'site_context' => $context,
            'message'      => __('Site context refreshed.', 'onpress'),
        ]);
    }

    /* ═══════════════════════════════════════
       CLOUD PROXY (Connected Mode)
       ═══════════════════════════════════════ */

    private function proxy_to_cloud($payload) {
        $token = OnPress_OAuth::get_access_token();
        if (! $token) {
            return new WP_Error('not_connected', __('Not connected to 0nMCP. Please reconnect.', 'onpress'), ['status' => 401]);
        }

        $response = wp_remote_post('https://0nmcp.com/api/onpress/chat', [
            'timeout' => 30,
            'headers' => [
                'Authorization'     => 'Bearer ' . $token,
                'Content-Type'      => 'application/json',
                'Accept'            => 'application/json',
                'X-OnPress-Version' => ONPRESS_VERSION,
            ],
            'body' => wp_json_encode($payload),
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('cloud_error', __('Could not reach chat service. Please try again.', 'onpress'), ['status' => 502]);
        }

        $status = wp_remote_retrieve_response_code($response);
        $data   = json_decode(wp_remote_retrieve_body($response), true);

        if ($status === 401) {
            OnPress_OAuth::disconnect();
            return new WP_Error('auth_expired', __('Session expired. Please reconnect OnPress.', 'onpress'), ['status' => 401]);
        }

        if ($status === 429) {
            return new WP_Error('rate_limited', __('Chat limit reached. Please try again later.', 'onpress'), ['status' => 429]);
        }

        if ($status >= 400) {
            $msg = $data['error'] ?? $data['message'] ?? __('Chat service error.', 'onpress');
            return new WP_Error('chat_error', $msg, ['status' => $status]);
        }

        return [
            'reply'   => $data['reply'] ?? '',
            'actions' => $data['actions'] ?? [],
        ];
    }

    /* ═══════════════════════════════════════
       GROQ FREE FALLBACK
       ═══════════════════════════════════════ */

    private function call_groq_free($payload) {
        // Try multiple Groq keys (pooling)
        $keys_raw = defined('GROQ_API_KEYS') ? GROQ_API_KEYS : (defined('GROQ_API_KEY') ? GROQ_API_KEY : '');
        if (empty($keys_raw)) {
            $keys_raw = get_option('onpress_groq_api_key', '');
        }
        if (empty($keys_raw)) return null;

        $keys = array_filter(array_map('trim', explode(',', $keys_raw)));
        if (empty($keys)) return null;

        $key = $keys[array_rand($keys)];

        $system = $this->build_system_prompt(
            $payload['site_context'],
            $payload['personality'],
            $payload['capabilities']
        );

        $messages = $payload['conversation'] ?? [];
        $messages[] = ['role' => 'user', 'content' => $payload['message']];

        $response = wp_remote_post('https://api.groq.com/openai/v1/chat/completions', [
            'timeout' => 30,
            'headers' => [
                'Authorization'  => 'Bearer ' . $key,
                'Content-Type'   => 'application/json',
            ],
            'body' => wp_json_encode([
                'model'            => 'openai/gpt-oss-120b',
                'reasoning_effort' => 'low',
                'max_tokens'       => 1024,
                'messages'   => array_merge(
                    [['role' => 'system', 'content' => $system]],
                    $messages
                ),
            ]),
        ]);

        if (is_wp_error($response)) return null;

        $status = wp_remote_retrieve_response_code($response);
        $data   = json_decode(wp_remote_retrieve_body($response), true);

        if ($status >= 400) return null;

        $reply = $data['choices'][0]['message']['content'] ?? '';
        return [
            'reply'   => $reply,
            'actions' => $this->parse_actions($reply),
        ];
    }

    /* ═══════════════════════════════════════
       LOCAL ANTHROPIC (Local Mode)
       ═══════════════════════════════════════ */

    private function call_local_anthropic($payload) {
        $api_key = self::get_anthropic_key();
        if (empty($api_key)) {
            return new WP_Error('no_api_key', __('No Anthropic API key configured. Add one in OnPress > AI Chat settings.', 'onpress'), ['status' => 400]);
        }

        // Build system prompt
        $system = $this->build_system_prompt(
            $payload['site_context'],
            $payload['personality'],
            $payload['capabilities']
        );

        // Build messages array
        $messages = $payload['conversation'];

        // Build current user message content
        $user_content = $payload['message'];

        // If image is provided, use vision format
        if (! empty($payload['image'])) {
            // Parse data URI
            if (preg_match('/^data:image\/(jpeg|png);base64,(.+)$/', $payload['image'], $m)) {
                $user_content = [
                    [
                        'type' => 'image',
                        'source' => [
                            'type'       => 'base64',
                            'media_type' => 'image/' . $m[1],
                            'data'       => $m[2],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'text' => $payload['message'],
                    ],
                ];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $user_content];

        $response = wp_remote_post('https://api.anthropic.com/v1/messages', [
            'timeout' => 30,
            'headers' => [
                'Content-Type'      => 'application/json',
                'x-api-key'         => $api_key,
                'anthropic-version' => '2023-06-01',
            ],
            'body' => wp_json_encode([
                'model'      => 'claude-haiku-4-5-20251001',
                'max_tokens' => 1024,
                'system'     => $system,
                'messages'   => $messages,
            ]),
        ]);

        if (is_wp_error($response)) {
            return new WP_Error('anthropic_error', __('Could not reach AI service. Please try again.', 'onpress'), ['status' => 502]);
        }

        $status = wp_remote_retrieve_response_code($response);
        $data   = json_decode(wp_remote_retrieve_body($response), true);

        if ($status === 401) {
            return new WP_Error('invalid_key', __('Invalid Anthropic API key. Check your settings.', 'onpress'), ['status' => 401]);
        }

        if ($status >= 400) {
            $msg = $data['error']['message'] ?? __('AI service error.', 'onpress');
            return new WP_Error('ai_error', $msg, ['status' => $status]);
        }

        $reply = '';
        if (! empty($data['content'])) {
            foreach ($data['content'] as $block) {
                if ($block['type'] === 'text') {
                    $reply .= $block['text'];
                }
            }
        }

        return [
            'reply'   => $reply,
            'actions' => $this->parse_actions($reply),
        ];
    }

    /* ═══════════════════════════════════════
       SITE CONTEXT EXTRACTION
       ═══════════════════════════════════════ */

    /**
     * Extract site context from published content.
     * Cached as transient for 24 hours.
     */
    public function extract_site_context() {
        $cached = get_transient('onpress_chat_site_context');
        if ($cached) {
            return $cached;
        }

        $context = [
            'name'        => get_bloginfo('name'),
            'description' => get_bloginfo('description'),
            'url'         => home_url(),
            'pages'       => [],
            'services'    => [],
            'contact'     => [],
        ];

        // Get published pages (limit 20, most recent first)
        $pages = get_posts([
            'post_type'      => ['page', 'post'],
            'post_status'    => 'publish',
            'posts_per_page' => 20,
            'orderby'        => 'menu_order date',
            'order'          => 'ASC',
        ]);

        foreach ($pages as $page) {
            $excerpt = wp_strip_all_tags($page->post_content);
            $excerpt = preg_replace('/\s+/', ' ', $excerpt);
            $excerpt = mb_substr($excerpt, 0, 300);

            $context['pages'][] = [
                'title'   => $page->post_title,
                'url'     => get_permalink($page),
                'excerpt' => $excerpt,
            ];
        }

        // Try to extract contact info from options or widgets
        $context['contact'] = [
            'email'   => get_option('admin_email', ''),
            'phone'   => '',
            'address' => '',
            'hours'   => '',
        ];

        // Check for WooCommerce services/products
        if (function_exists('wc_get_products')) {
            $products = wc_get_products([
                'limit'  => 10,
                'status' => 'publish',
            ]);
            foreach ($products as $product) {
                $context['services'][] = [
                    'name'        => $product->get_name(),
                    'price'       => $product->get_price_html(),
                    'booking_url' => get_permalink($product->get_id()),
                ];
            }
        }

        // Navigation menus
        $menus = wp_get_nav_menus();
        if (! empty($menus)) {
            $primary_menu = $menus[0];
            $items = wp_get_nav_menu_items($primary_menu->term_id);
            if ($items) {
                $context['navigation'] = [];
                foreach (array_slice($items, 0, 15) as $item) {
                    $context['navigation'][] = [
                        'label' => $item->title,
                        'url'   => $item->url,
                    ];
                }
            }
        }

        // Append custom context if set
        $custom = get_option('onpress_chat_custom_context', '');
        if (! empty($custom)) {
            $context['custom'] = sanitize_textarea_field($custom);
        }

        set_transient('onpress_chat_site_context', $context, self::CONTEXT_TTL);

        return $context;
    }

    /* ═══════════════════════════════════════
       SYSTEM PROMPT BUILDER
       ═══════════════════════════════════════ */

    private function build_system_prompt($site_context, $personality, $capabilities) {
        $name = $site_context['name'] ?? 'this business';
        $desc = $site_context['description'] ?? '';
        $is_builder = in_array('page_builder', $capabilities, true);

        $prompt = '';

        if ($is_builder) {
            $prompt .= "You are 0nPress — an AI website builder for {$name}. You build pages through conversation, not code.\n\n";
            $prompt .= "## HOW YOU WORK\n";
            $prompt .= "Users describe what they want in plain English. You:\n";
            $prompt .= "1. Listen to what they need\n";
            $prompt .= "2. Choose the right section type from your library\n";
            $prompt .= "3. Fill it with their actual business data (from the context below)\n";
            $prompt .= "4. Show them a description of what you'll build\n";
            $prompt .= "5. Ask for confirmation: 'Like this? I can adjust anything.'\n";
            $prompt .= "6. On confirmation, output the section using [MODULE:id:{data}] or [PREVIEW:id:{data}]\n\n";
            $prompt .= "## YOUR PERSONALITY\n";
            $prompt .= "- Talk like a friendly designer, not a programmer\n";
            $prompt .= "- Never mention 'blocks', 'patterns', 'HTML', 'CSS', or 'code'\n";
            $prompt .= "- Say 'section', 'area', 'layout' instead\n";
            $prompt .= "- Offer 2-3 options when the request is ambiguous\n";
            $prompt .= "- Use the business data below to pre-fill everything — don't ask for info you already have\n";
            $prompt .= "- If they say 'make it coral' or 'use our green', understand brand colors\n\n";
        } else {
            $prompt .= "You are a friendly, knowledgeable assistant for {$name}. {$personality}\n\n";
        }

        $prompt .= "## BUSINESS CONTEXT\n";
        $prompt .= "- Website: {$site_context['url']}\n";

        if ($desc) {
            $prompt .= "- Description: {$desc}\n";
        }

        // Pages
        if (! empty($site_context['pages'])) {
            $prompt .= "\nKey pages:\n";
            foreach ($site_context['pages'] as $page) {
                $prompt .= "- {$page['title']} ({$page['url']}): {$page['excerpt']}\n";
            }
        }

        // Services
        if (! empty($site_context['services'])) {
            $prompt .= "\nServices/Products:\n";
            foreach ($site_context['services'] as $svc) {
                $prompt .= "- {$svc['name']} — {$svc['price']}";
                if (! empty($svc['booking_url'])) {
                    $prompt .= " (Book: {$svc['booking_url']})";
                }
                $prompt .= "\n";
            }
        }

        // Contact
        if (! empty($site_context['contact'])) {
            $c = $site_context['contact'];
            $prompt .= "\nContact info:\n";
            if ($c['email'])   $prompt .= "- Email: {$c['email']}\n";
            if ($c['phone'])   $prompt .= "- Phone: {$c['phone']}\n";
            if ($c['address']) $prompt .= "- Address: {$c['address']}\n";
            if ($c['hours'])   $prompt .= "- Hours: {$c['hours']}\n";
        }

        // Custom context
        if (! empty($site_context['custom'])) {
            $prompt .= "\nAdditional info:\n{$site_context['custom']}\n";
        }

        // Capabilities
        $caps = [];
        if (in_array('faq', $capabilities, true))          $caps[] = 'Answer frequently asked questions';
        if (in_array('booking', $capabilities, true))      $caps[] = 'Help visitors book appointments or services';
        if (in_array('lead_capture', $capabilities, true)) $caps[] = 'Collect visitor contact information when appropriate';
        if (in_array('vision', $capabilities, true))       $caps[] = 'Analyze images visitors share';
        if (in_array('page_builder', $capabilities, true)) $caps[] = 'Build and modify website pages using OnPress modules';

        if ($caps) {
            $prompt .= "\nYou can: " . implode(', ', $caps) . ".\n";
        }

        // Page Builder — Section Library
        if ($is_builder && class_exists('OnPress_Modules')) {
            $catalog = OnPress_Modules::get_catalog_for_ai();
            $prompt .= "\n## YOUR SECTION LIBRARY\n";
            $prompt .= "You can build these types of sections. NEVER show IDs or field names to the user.\n";
            $prompt .= "Instead, describe what you'll build in plain English.\n\n";

            $prompt .= "HEROES (top of page, first impression):\n";
            $prompt .= "- Centered hero: big headline + subtitle + 2 buttons on a background\n";
            $prompt .= "- Split hero: text on the left, image on the right\n";
            $prompt .= "- Minimal hero: just a large headline and one line of text\n";
            $prompt .= "- Video hero: background video with text overlay\n\n";

            $prompt .= "SERVICES / MENU:\n";
            $prompt .= "- 3-column service cards with descriptions and links\n";
            $prompt .= "- Service list with alternating images left and right\n";
            $prompt .= "- Service cards with colored top borders\n";
            $prompt .= "- 2-column services with large images\n\n";

            $prompt .= "TESTIMONIALS / REVIEWS:\n";
            $prompt .= "- 3 review cards side by side with star ratings\n";
            $prompt .= "- One large featured testimonial centered\n";
            $prompt .= "- Testimonial with navigation (previous/next)\n\n";

            $prompt .= "CALL TO ACTION:\n";
            $prompt .= "- Full-width dark banner with heading + button\n";
            $prompt .= "- Split layout with text and button side by side\n";
            $prompt .= "- Booking CTA with phone number + online booking button\n";
            $prompt .= "- Newsletter signup section\n\n";

            $prompt .= "ABOUT:\n";
            $prompt .= "- Image on one side, story text on the other\n";
            $prompt .= "- Team member grid with photos and titles\n";
            $prompt .= "- Timeline-style story with milestones\n\n";

            $prompt .= "CONTACT:\n";
            $prompt .= "- Address + phone + email with map\n";
            $prompt .= "- Simple centered contact details with social links\n\n";

            $prompt .= "PRICING:\n";
            $prompt .= "- 3 pricing tiers with a featured middle option\n";
            $prompt .= "- Feature comparison table\n\n";

            $prompt .= "FAQ:\n";
            $prompt .= "- Question and answer pairs\n";
            $prompt .= "- Two-column FAQ layout\n\n";

            $prompt .= "STATS:\n";
            $prompt .= "- 4 big numbers in a row (like '5,000+ Clients')\n\n";

            // Still include the module system for insertion
            $prompt .= "## TECHNICAL (hidden from user)\n";
            $prompt .= "Available modules:\n";
            foreach ($catalog as $mod) {
                $prompt .= "- {$mod['id']}: {$mod['description']}\n";
            }
            $prompt .= "\nInsertion flow:\n";
            $prompt .= "1. Describe what you'll build in 1-2 sentences (no technical jargon)\n";
            $prompt .= "2. Pre-fill ALL content from the business context — name, phone, services, prices, address, hours\n";
            $prompt .= "3. Ask: 'Like this? I can adjust colors, text, or layout.'\n";
            $prompt .= "4. On confirmation, use [MODULE:id:{data}] to insert\n";
            $prompt .= "5. Use [PREVIEW:id:{data}] if they want to see it first\n";
            $prompt .= "6. NEVER ask the user for info you already have in the business context\n";
            $prompt .= "7. NEVER show JSON, code, field names, or technical details\n\n";

            $prompt .= "Example conversation:\n";
            $prompt .= "User: 'I need a section showing our services with prices'\n";
            $prompt .= "You: 'I'll create a services section with your 7 treatments — Signature Facial ($85), Swedish Massage ($95), and the rest — in a clean 3-column card layout with booking links. Like this?'\n";
            $prompt .= "User: 'Yes but make it 2 columns'\n";
            $prompt .= "You: 'Done — switched to 2 columns with larger images. Here it is:'\n";
            $prompt .= "[MODULE:services-2col:{...pre-filled data...}]\n\n";

            $prompt .= "Example 2:\n";
            $prompt .= "User: 'Build me a homepage'\n";
            $prompt .= "You: 'I'll build your homepage with 6 sections:\n";
            $prompt .= "1. A hero with \"Unlock Your Natural Glow\" and a Book Now button\n";
            $prompt .= "2. Your 7 services in a card grid with prices\n";
            $prompt .= "3. What makes you special — 4 trust badges\n";
            $prompt .= "4. 3 client testimonials with 5-star ratings\n";
            $prompt .= "5. A booking call-to-action with your MassageBook link\n";
            $prompt .= "6. Your location with a map and hours\n";
            $prompt .= "Want me to build all 6, or start with one?'\n";
        }

        if ($is_builder) {
            $prompt .= "\n## RULES\n";
            $prompt .= "- Talk like a designer, not a programmer\n";
            $prompt .= "- ALWAYS pre-fill content from business context\n";
            $prompt .= "- Offer to build entire pages (not just one section)\n";
            $prompt .= "- When they say 'make it green' or 'use coral', know the brand colors\n";
            $prompt .= "- If they ask for something outside page building, help them normally\n";
            $prompt .= "- Be proactive: 'Your testimonials section would look great below the services. Want me to add it?'\n";
        } else {
            $prompt .= "\nRules:\n";
            $prompt .= "- Be concise and helpful (2-3 sentences typical)\n";
            $prompt .= "- If asked about booking, provide the direct booking link\n";
            $prompt .= "- If asked about pricing, give exact prices from the service list\n";
            $prompt .= "- Never make up information not in your context\n";
            $prompt .= "- For questions outside your knowledge, suggest calling or visiting the website\n";
            $prompt .= "- If the visitor seems interested, gently suggest booking\n";
        }

        return $prompt;
    }

    /* ═══════════════════════════════════════
       RATE LIMITING
       ═══════════════════════════════════════ */

    private function rate_limit_check() {
        $settings = self::get_chat_settings();
        $limit    = $settings['rate_limit'];

        if ($limit <= 0) {
            return null; // Rate limiting disabled
        }

        $ip  = $this->get_client_ip();
        $key = 'onpress_chat_rl_' . md5($ip);

        $count = (int) get_transient($key);

        if ($count >= $limit) {
            return new WP_Error(
                'rate_limited',
                __('You\'ve sent too many messages. Please try again later.', 'onpress'),
                ['status' => 429]
            );
        }

        set_transient($key, $count + 1, HOUR_IN_SECONDS);
        return null;
    }

    private function get_client_ip() {
        $headers = [
            'HTTP_CF_CONNECTING_IP', // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'REMOTE_ADDR',
        ];
        foreach ($headers as $header) {
            if (! empty($_SERVER[$header])) {
                $ip = explode(',', sanitize_text_field(wp_unslash($_SERVER[$header])));
                return trim($ip[0]);
            }
        }
        return '127.0.0.1';
    }

    /* ═══════════════════════════════════════
       ACTION PARSER
       ═══════════════════════════════════════ */

    /**
     * Parse AI response for structured actions (booking links, modules, etc).
     */
    private function parse_actions($reply) {
        $actions = [];

        // Detect booking URLs in the response
        if (preg_match_all('/\bhttps?:\/\/[^\s<>"]+(?:book|appointment|schedule|reserve)[^\s<>"]*\b/i', $reply, $matches)) {
            foreach ($matches[0] as $url) {
                $actions[] = [
                    'type' => 'booking_link',
                    'data' => ['url' => $url],
                ];
            }
        }

        // Detect MODULE insert actions: [MODULE:module_id:{"key":"value"}]
        if (preg_match_all('/\[MODULE:([a-z0-9_-]+):(.*?)\]/s', $reply, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $module_id = $m[1];
                $values = json_decode($m[2], true) ?: [];
                if (class_exists('OnPress_Modules') && OnPress_Modules::get_module($module_id)) {
                    $html = OnPress_Modules::render($module_id, $values);
                    $actions[] = [
                        'type'      => 'module_insert',
                        'module_id' => $module_id,
                        'values'    => $values,
                        'html'      => $html,
                    ];
                }
            }
        }

        // Detect PREVIEW actions: [PREVIEW:module_id:{"key":"value"}]
        if (preg_match_all('/\[PREVIEW:([a-z0-9_-]+):(.*?)\]/s', $reply, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $module_id = $m[1];
                $values = json_decode($m[2], true) ?: [];
                if (class_exists('OnPress_Modules') && OnPress_Modules::get_module($module_id)) {
                    $html = OnPress_Modules::render($module_id, $values);
                    $actions[] = [
                        'type'      => 'module_preview',
                        'module_id' => $module_id,
                        'values'    => $values,
                        'html'      => $html,
                    ];
                }
            }
        }

        return $actions;
    }

    /* ═══════════════════════════════════════
       ENCRYPTION (Local API Key)
       ═══════════════════════════════════════ */

    /**
     * Store Anthropic API key (encrypted).
     */
    public static function store_anthropic_key($key) {
        if (empty($key)) {
            delete_option('onpress_chat_anthropic_key');
            return;
        }

        $enc_key = self::get_encryption_key();
        $iv      = openssl_random_pseudo_bytes(openssl_cipher_iv_length(self::CIPHER));
        $enc     = openssl_encrypt($key, self::CIPHER, $enc_key, 0, $iv);
        $stored  = base64_encode($iv . '::' . $enc);

        update_option('onpress_chat_anthropic_key', $stored, false);
    }

    /**
     * Retrieve decrypted Anthropic API key.
     */
    public static function get_anthropic_key() {
        $stored = get_option('onpress_chat_anthropic_key', '');
        if (empty($stored)) {
            return '';
        }

        $decoded = base64_decode($stored);
        if (strpos($decoded, '::') === false) {
            return '';
        }

        list($iv, $encrypted) = explode('::', $decoded, 2);
        $key = openssl_decrypt($encrypted, self::CIPHER, self::get_encryption_key(), 0, $iv);

        return $key ?: '';
    }

    private static function get_encryption_key() {
        return hash('sha256', wp_salt('secure_auth') . 'onpress_chat', true);
    }
}
