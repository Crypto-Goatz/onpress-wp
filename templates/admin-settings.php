<?php
/**
 * OnPress Settings — Dark themed, with connection status and mode toggle.
 */
defined('ABSPATH') || exit;

$is_connected = OnPress_OAuth::is_connected();
$mode         = get_option('onpress_mode', 'local');
$has_pat      = !empty(get_option('onpress_figma_token', ''));
?>

<div class="wrap onpress-wrap">
    <div class="onpress-header">
        <div class="onpress-logo">0n</div>
        <div>
            <h1><?php esc_html_e('OnPress Settings', 'onpress'); ?></h1>
            <p><?php esc_html_e('Configure your connection, Figma token, and default preferences.', 'onpress'); ?></p>
        </div>
        <div class="onpress-header-right">
            <span id="connection-badge" class="onpress-badge <?php echo $is_connected ? 'onpress-badge--connected' : 'onpress-badge--disconnected'; ?>">
                <span class="onpress-badge__dot"></span>
                <?php echo $is_connected ? esc_html__('Connected', 'onpress') : esc_html__('Disconnected', 'onpress'); ?>
            </span>
        </div>
    </div>

    <!-- Connection Status Card -->
    <div class="onpress-card <?php echo $is_connected ? 'onpress-card--highlight' : ''; ?>">
        <div class="onpress-flex-between">
            <div>
                <h2><?php esc_html_e('0nMCP Connection', 'onpress'); ?></h2>
                <p class="desc onpress-mb-0">
                    <?php if ($is_connected) : ?>
                        <?php esc_html_e('Connected to 0nmcp.com. Cloud extraction and generation are active.', 'onpress'); ?>
                    <?php else : ?>
                        <?php esc_html_e('Not connected. Connect to unlock cloud features, or use Local Mode with a Figma PAT.', 'onpress'); ?>
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($is_connected) : ?>
                <button id="btn-disconnect" class="onpress-btn onpress-btn--danger onpress-btn--sm">
                    <?php esc_html_e('Disconnect', 'onpress'); ?>
                </button>
            <?php else : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-connect')); ?>" class="onpress-btn onpress-btn--primary onpress-btn--sm">
                    <?php esc_html_e('Connect', 'onpress'); ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Mode Preference -->
    <div class="onpress-card">
        <h2><?php esc_html_e('Mode Preference', 'onpress'); ?></h2>
        <p class="desc"><?php esc_html_e('Choose how OnPress connects to Figma and generates code.', 'onpress'); ?></p>

        <div class="onpress-tabs" style="max-width:400px;">
            <button class="onpress-tab <?php echo $mode === 'connected' ? 'onpress-tab--active' : ''; ?>" data-mode-tab="connected" <?php echo !$is_connected ? 'disabled' : ''; ?>>
                <?php esc_html_e('Cloud', 'onpress'); ?>
            </button>
            <button class="onpress-tab <?php echo $mode === 'local' ? 'onpress-tab--active' : ''; ?>" data-mode-tab="local">
                <?php esc_html_e('Local', 'onpress'); ?>
            </button>
        </div>

        <div data-mode-content="connected" <?php echo $mode !== 'connected' ? 'style="display:none"' : ''; ?>>
            <div class="onpress-mode-section active">
                <h3><?php esc_html_e('Cloud Mode', 'onpress'); ?></h3>
                <p class="desc onpress-mb-0"><?php esc_html_e('Figma extraction and generation happen on 0nmcp.com servers. No Figma API token needed on this site. Requires an active 0nMCP connection.', 'onpress'); ?></p>
            </div>
        </div>

        <div data-mode-content="local" <?php echo $mode !== 'local' ? 'style="display:none"' : ''; ?>>
            <div class="onpress-mode-section active">
                <h3><?php esc_html_e('Local Mode', 'onpress'); ?></h3>
                <p class="desc onpress-mb-0"><?php esc_html_e('Figma extraction and generation happen directly on your WordPress server. Requires a Figma Personal Access Token configured below.', 'onpress'); ?></p>
            </div>
        </div>
    </div>

    <!-- Local Mode Settings -->
    <form method="post" action="options.php">
        <?php settings_fields('onpress_settings'); ?>

        <div class="onpress-card">
            <h2><?php esc_html_e('Local Mode — Figma Token', 'onpress'); ?></h2>
            <p class="desc">
                <?php printf(
                    esc_html__('Get your Personal Access Token from %s.', 'onpress'),
                    '<a href="https://www.figma.com/developers/api#access-tokens" target="_blank">' . esc_html__('Figma Settings', 'onpress') . '</a>'
                ); ?>
            </p>

            <table class="form-table">
                <tr>
                    <th><label for="onpress_figma_token"><?php esc_html_e('Figma Access Token', 'onpress'); ?></label></th>
                    <td>
                        <input type="password" id="onpress_figma_token" name="onpress_figma_token"
                               value="<?php echo esc_attr(get_option('onpress_figma_token', '')); ?>"
                               class="regular-text" placeholder="figd_..." />
                        <p class="description"><?php esc_html_e('Your Figma Personal Access Token. Stored on this WordPress site only.', 'onpress'); ?></p>
                    </td>
                </tr>
            </table>

            <div class="onpress-section-title"><?php esc_html_e('Defaults', 'onpress'); ?></div>

            <table class="form-table">
                <tr>
                    <th><label for="onpress_default_author"><?php esc_html_e('Default Author', 'onpress'); ?></label></th>
                    <td>
                        <input type="text" id="onpress_default_author" name="onpress_default_author"
                               value="<?php echo esc_attr(get_option('onpress_default_author', get_bloginfo('name'))); ?>"
                               class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th><label for="onpress_default_license"><?php esc_html_e('Default License', 'onpress'); ?></label></th>
                    <td>
                        <select id="onpress_default_license" name="onpress_default_license">
                            <option value="gpl" <?php selected(get_option('onpress_default_license'), 'gpl'); ?>><?php esc_html_e('GPL v2 or later', 'onpress'); ?></option>
                            <option value="mit" <?php selected(get_option('onpress_default_license'), 'mit'); ?>><?php esc_html_e('MIT', 'onpress'); ?></option>
                            <option value="proprietary" <?php selected(get_option('onpress_default_license'), 'proprietary'); ?>><?php esc_html_e('Proprietary', 'onpress'); ?></option>
                        </select>
                    </td>
                </tr>
            </table>

            <?php submit_button(__('Save Settings', 'onpress')); ?>
        </div>
    </form>

    <!-- Connection Test -->
    <div class="onpress-card">
        <h2><?php esc_html_e('Connection Test', 'onpress'); ?></h2>
        <p class="desc"><?php esc_html_e('Test your Figma token to verify it\'s working.', 'onpress'); ?></p>
        <div class="onpress-flex">
            <button class="onpress-btn onpress-btn--secondary onpress-btn--sm" id="btn-test-figma" onclick="testFigma()">
                <?php esc_html_e('Test Figma Connection', 'onpress'); ?>
            </button>
            <span id="figma-test-result" style="font-size:13px;"></span>
        </div>
    </div>
</div>

<script>
function testFigma() {
    const result = document.getElementById('figma-test-result');
    result.textContent = '<?php echo esc_js(__('Testing...', 'onpress')); ?>';
    result.style.color = 'var(--op-text-secondary)';

    fetch(onpress.rest_url + 'extract', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': onpress.nonce },
        body: JSON.stringify({ figma_url: 'https://www.figma.com/file/test' }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.code === 'no_token') {
            result.textContent = '<?php echo esc_js(__('No token configured. Save your token first.', 'onpress')); ?>';
            result.style.color = 'var(--op-red)';
        } else if (data.code === 'auth_failed') {
            result.textContent = '<?php echo esc_js(__('Token invalid. Check your Figma Personal Access Token.', 'onpress')); ?>';
            result.style.color = 'var(--op-red)';
        } else if (data.code === 'not_found') {
            result.textContent = '<?php echo esc_js(__('Connected! Token is valid.', 'onpress')); ?>';
            result.style.color = 'var(--op-green)';
        } else {
            result.textContent = '<?php echo esc_js(__('Connected!', 'onpress')); ?>';
            result.style.color = 'var(--op-green)';
        }
    })
    .catch(() => {
        result.textContent = '<?php echo esc_js(__('Connection error.', 'onpress')); ?>';
        result.style.color = 'var(--op-red)';
    });
}
</script>
