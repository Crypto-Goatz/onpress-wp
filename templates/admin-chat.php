<?php
/**
 * OnPress Admin — AI Chat Settings
 * Dark theme matching existing OnPress admin pages.
 */
defined('ABSPATH') || exit;

$settings   = OnPress_Chat::get_chat_settings();
$connected  = OnPress_OAuth::is_connected();
$has_key    = ! empty(OnPress_Chat::get_anthropic_key());
$available  = $connected || $has_key;
$mode_label = $connected ? __('Connected', 'onpress') : ($has_key ? __('Local Mode', 'onpress') : __('Not Configured', 'onpress'));
$mode_class = $available ? 'connected' : 'disconnected';

// Handle form save
if (isset($_POST['onpress_chat_save']) && check_admin_referer('onpress_chat_settings')) {
    update_option('onpress_chat_enabled',      ! empty($_POST['onpress_chat_enabled']));
    update_option('onpress_chat_name',         sanitize_text_field($_POST['onpress_chat_name'] ?? 'Chat Assistant'));
    update_option('onpress_chat_welcome',      sanitize_text_field($_POST['onpress_chat_welcome'] ?? ''));
    update_option('onpress_chat_personality',  sanitize_textarea_field($_POST['onpress_chat_personality'] ?? ''));
    update_option('onpress_chat_position',     sanitize_text_field($_POST['onpress_chat_position'] ?? 'bottom-right'));
    update_option('onpress_chat_color',        sanitize_hex_color($_POST['onpress_chat_color'] ?? '#8B6F5C') ?: '#8B6F5C');
    update_option('onpress_chat_rate_limit',   max(0, (int) ($_POST['onpress_chat_rate_limit'] ?? 20)));
    update_option('onpress_chat_custom_context', sanitize_textarea_field($_POST['onpress_chat_custom_context'] ?? ''));

    $caps = [];
    $allowed_caps = ['faq', 'booking', 'lead_capture', 'vision'];
    if (! empty($_POST['onpress_chat_capabilities']) && is_array($_POST['onpress_chat_capabilities'])) {
        foreach ($_POST['onpress_chat_capabilities'] as $cap) {
            if (in_array($cap, $allowed_caps, true)) {
                $caps[] = $cap;
            }
        }
    }
    update_option('onpress_chat_capabilities', $caps);

    // Handle Anthropic API key (only store if provided, keep existing if empty)
    if (isset($_POST['onpress_chat_anthropic_key'])) {
        $key = sanitize_text_field($_POST['onpress_chat_anthropic_key']);
        if (! empty($key) && $key !== '••••••••') {
            OnPress_Chat::store_anthropic_key($key);
        } elseif ($key === '') {
            OnPress_Chat::store_anthropic_key('');
        }
    }

    // Clear context cache so changes take effect
    delete_transient('onpress_chat_site_context');

    // Refresh settings
    $settings  = OnPress_Chat::get_chat_settings();
    $has_key   = ! empty(OnPress_Chat::get_anthropic_key());
    $available = $connected || $has_key;
    echo '<div class="onpress-toast onpress-toast-success"><strong>' . esc_html__('Settings saved.', 'onpress') . '</strong></div>';
}
?>

<div class="onpress-wrap">
    <!-- Header -->
    <div class="onpress-header">
        <div class="onpress-flex">
            <div class="onpress-logo">0n</div>
            <div>
                <h1><?php esc_html_e('AI Chat', 'onpress'); ?></h1>
                <p class="onpress-text-muted"><?php esc_html_e('Add an AI assistant to your website', 'onpress'); ?></p>
            </div>
        </div>
        <span class="onpress-badge onpress-badge-<?php echo esc_attr($mode_class); ?>">
            <?php echo esc_html($mode_label); ?>
        </span>
    </div>

    <form method="post" id="onpress-chat-form">
        <?php wp_nonce_field('onpress_chat_settings'); ?>

        <div class="onpress-grid onpress-grid--2">

            <!-- Left Column -->
            <div>
                <!-- Connection Status -->
                <div class="onpress-card">
                    <h3><?php esc_html_e('Connection Status', 'onpress'); ?></h3>
                    <?php if ($connected): ?>
                        <p class="onpress-text-muted"><?php esc_html_e('Chat will use your OnPress account (AI included in your plan).', 'onpress'); ?></p>
                    <?php elseif ($has_key): ?>
                        <p class="onpress-text-muted"><?php esc_html_e('Chat will use your Anthropic API key directly.', 'onpress'); ?></p>
                    <?php else: ?>
                        <p class="onpress-text-muted"><?php esc_html_e('Connect your OnPress account or add an Anthropic API key to enable chat.', 'onpress'); ?></p>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-connect')); ?>" class="onpress-btn onpress-btn--primary onpress-mt-1"><?php esc_html_e('Connect Account', 'onpress'); ?></a>
                    <?php endif; ?>
                </div>

                <!-- Enable/Disable -->
                <div class="onpress-card onpress-mt-2">
                    <div class="onpress-flex-between">
                        <div>
                            <h3 class="onpress-mb-0"><?php esc_html_e('Enable Chat Widget', 'onpress'); ?></h3>
                            <p class="onpress-text-muted"><?php esc_html_e('Show the chat bubble on your site', 'onpress'); ?></p>
                        </div>
                        <label class="onpress-chat-toggle">
                            <input type="checkbox" name="onpress_chat_enabled" value="1" <?php checked($settings['enabled']); ?> <?php disabled(!$available); ?>>
                            <span class="onpress-chat-toggle-slider"></span>
                        </label>
                    </div>
                </div>

                <!-- Widget Settings -->
                <div class="onpress-card onpress-mt-2">
                    <h3><?php esc_html_e('Widget Settings', 'onpress'); ?></h3>

                    <div class="onpress-chat-field">
                        <label><?php esc_html_e('Chat Name', 'onpress'); ?></label>
                        <input type="text" name="onpress_chat_name" value="<?php echo esc_attr($settings['name']); ?>" class="onpress-input" placeholder="Chat Assistant">
                    </div>

                    <div class="onpress-chat-field">
                        <label><?php esc_html_e('Welcome Message', 'onpress'); ?></label>
                        <input type="text" name="onpress_chat_welcome" value="<?php echo esc_attr($settings['welcome']); ?>" class="onpress-input" placeholder="Hi! How can I help you today?">
                    </div>

                    <div class="onpress-chat-field">
                        <label><?php esc_html_e('Position', 'onpress'); ?></label>
                        <select name="onpress_chat_position" class="onpress-input">
                            <option value="bottom-right" <?php selected($settings['position'], 'bottom-right'); ?>><?php esc_html_e('Bottom Right', 'onpress'); ?></option>
                            <option value="bottom-left" <?php selected($settings['position'], 'bottom-left'); ?>><?php esc_html_e('Bottom Left', 'onpress'); ?></option>
                        </select>
                    </div>

                    <div class="onpress-chat-field">
                        <label><?php esc_html_e('Accent Color', 'onpress'); ?></label>
                        <div class="onpress-flex">
                            <input type="color" name="onpress_chat_color" value="<?php echo esc_attr($settings['color']); ?>" id="onpress-chat-color-picker">
                            <input type="text" value="<?php echo esc_attr($settings['color']); ?>" class="onpress-input" id="onpress-chat-color-hex" style="width: 120px;" maxlength="7" pattern="#[0-9a-fA-F]{6}">
                            <div class="onpress-chat-color-preview" id="onpress-chat-color-preview" style="background:<?php echo esc_attr($settings['color']); ?>"></div>
                        </div>
                    </div>
                </div>

                <!-- AI Personality -->
                <div class="onpress-card onpress-mt-2">
                    <h3><?php esc_html_e('AI Personality', 'onpress'); ?></h3>
                    <p class="onpress-text-muted"><?php esc_html_e('Custom instructions for how the AI should behave.', 'onpress'); ?></p>
                    <textarea name="onpress_chat_personality" class="onpress-input" rows="4" placeholder="You are a helpful assistant for our business..."><?php echo esc_textarea($settings['personality']); ?></textarea>
                </div>

                <!-- Local Mode API Key -->
                <?php if (!$connected): ?>
                <div class="onpress-card onpress-mt-2">
                    <h3><?php esc_html_e('Anthropic API Key', 'onpress'); ?></h3>
                    <p class="onpress-text-muted"><?php esc_html_e('For local mode: enter your own Anthropic API key. Stored encrypted.', 'onpress'); ?></p>
                    <div class="onpress-chat-field">
                        <input type="password" name="onpress_chat_anthropic_key" value="<?php echo $has_key ? '••••••••' : ''; ?>" class="onpress-input" placeholder="sk-ant-...">
                    </div>
                    <button type="button" id="onpress-chat-test-key" class="onpress-btn onpress-btn--ghost onpress-mt-1"><?php esc_html_e('Test Key', 'onpress'); ?></button>
                    <span id="onpress-chat-key-status" class="onpress-text-muted onpress-ml-1"></span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Column -->
            <div>
                <!-- Capabilities -->
                <div class="onpress-card">
                    <h3><?php esc_html_e('Capabilities', 'onpress'); ?></h3>
                    <p class="onpress-text-muted"><?php esc_html_e('What should your chat assistant be able to do?', 'onpress'); ?></p>

                    <?php
                    $all_caps = [
                        'faq'          => [__('FAQ & General Questions', 'onpress'), __('Answer common questions about your business', 'onpress')],
                        'booking'      => [__('Booking & Scheduling', 'onpress'),   __('Help visitors book appointments or services', 'onpress')],
                        'lead_capture' => [__('Lead Capture', 'onpress'),            __('Collect visitor contact information', 'onpress')],
                        'vision'       => [__('Image Analysis', 'onpress'),          __('Let visitors upload photos for AI analysis', 'onpress')],
                    ];
                    foreach ($all_caps as $cap_key => $cap_info):
                        $checked = in_array($cap_key, $settings['capabilities'], true);
                    ?>
                    <label class="onpress-chat-capability">
                        <input type="checkbox" name="onpress_chat_capabilities[]" value="<?php echo esc_attr($cap_key); ?>" <?php checked($checked); ?>>
                        <div>
                            <strong><?php echo esc_html($cap_info[0]); ?></strong>
                            <span><?php echo esc_html($cap_info[1]); ?></span>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>

                <!-- Rate Limiting -->
                <div class="onpress-card onpress-mt-2">
                    <h3><?php esc_html_e('Rate Limiting', 'onpress'); ?></h3>
                    <div class="onpress-chat-field">
                        <label><?php esc_html_e('Messages per IP per hour', 'onpress'); ?></label>
                        <input type="number" name="onpress_chat_rate_limit" value="<?php echo esc_attr($settings['rate_limit']); ?>" class="onpress-input" min="0" max="100" style="width: 100px;">
                        <p class="onpress-text-muted"><?php esc_html_e('Set to 0 to disable rate limiting.', 'onpress'); ?></p>
                    </div>
                </div>

                <!-- Site Context -->
                <div class="onpress-card onpress-mt-2">
                    <h3><?php esc_html_e('Site Context', 'onpress'); ?></h3>
                    <p class="onpress-text-muted"><?php esc_html_e('The AI automatically reads your published pages to learn about your business.', 'onpress'); ?></p>

                    <div class="onpress-chat-context-display" id="onpress-chat-context">
                        <pre><?php echo esc_html(wp_json_encode(OnPress_Chat::get_chat_settings()['enabled'] ? (new OnPress_Chat())->extract_site_context() : ['info' => 'Enable chat to see extracted context'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?></pre>
                    </div>

                    <button type="button" id="onpress-chat-refresh-context" class="onpress-btn onpress-btn--ghost onpress-mt-1"><?php esc_html_e('Refresh Context', 'onpress'); ?></button>

                    <div class="onpress-chat-field onpress-mt-2">
                        <label><?php esc_html_e('Custom Context', 'onpress'); ?></label>
                        <p class="onpress-text-muted"><?php esc_html_e('Add additional business info the AI should know (hours, policies, etc).', 'onpress'); ?></p>
                        <textarea name="onpress_chat_custom_context" class="onpress-input" rows="4" placeholder="Business hours: Mon-Fri 9am-5pm..."><?php echo esc_textarea($settings['custom_context']); ?></textarea>
                    </div>
                </div>

                <!-- Preview -->
                <div class="onpress-card onpress-mt-2">
                    <h3><?php esc_html_e('Preview', 'onpress'); ?></h3>
                    <div class="onpress-chat-preview-area">
                        <div class="onpress-chat-preview-bubble" id="onpress-chat-preview-bubble" style="background:<?php echo esc_attr($settings['color']); ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Save Button -->
        <div class="onpress-mt-3">
            <button type="submit" name="onpress_chat_save" class="onpress-btn onpress-btn--primary onpress-btn--hero">
                <?php esc_html_e('Save Chat Settings', 'onpress'); ?>
            </button>
        </div>
    </form>
</div>
