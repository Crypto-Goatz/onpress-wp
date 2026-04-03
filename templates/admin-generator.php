<?php
/**
 * OnPress Generator — Theme or Plugin generation UI
 * Supports Cloud mode (0nmcp.com) and Local mode (direct Figma PAT).
 */
defined('ABSPATH') || exit;

$mode         = get_option('onpress_mode', 'local');
$is_connected = OnPress_OAuth::is_connected();
$gen_type     = $_GET['onpress_mode'] ?? 'theme';
$type_label   = $gen_type === 'plugin' ? __('Plugin', 'onpress') : __('Theme', 'onpress');
$has_pat      = !empty(get_option('onpress_figma_token', ''));

// If connected, default to cloud mode
if ($is_connected && $mode === 'local') {
    $mode = 'connected';
}
?>

<div class="wrap onpress-wrap">
    <div class="onpress-header">
        <div class="onpress-logo">0n</div>
        <div>
            <h1>OnPress — <?php printf(esc_html__('Figma to WordPress %s', 'onpress'), esc_html($type_label)); ?></h1>
            <p><?php printf(esc_html__('Paste a Figma URL. Get a production-ready WordPress %s.', 'onpress'), esc_html(strtolower($type_label))); ?></p>
        </div>
        <div class="onpress-header-right">
            <span id="connection-badge" class="onpress-badge <?php echo $is_connected ? 'onpress-badge--connected' : 'onpress-badge--disconnected'; ?>">
                <span class="onpress-badge__dot"></span>
                <?php echo $is_connected ? esc_html__('Connected', 'onpress') : esc_html__('Local Mode', 'onpress'); ?>
            </span>
        </div>
    </div>

    <!-- Mode Tabs -->
    <div class="onpress-tabs">
        <button class="onpress-tab <?php echo $mode === 'connected' ? 'onpress-tab--active' : ''; ?>" data-mode-tab="connected" <?php echo !$is_connected ? 'disabled title="' . esc_attr__('Connect to 0nMCP first', 'onpress') . '"' : ''; ?>>
            <?php esc_html_e('Cloud Mode', 'onpress'); ?>
        </button>
        <button class="onpress-tab <?php echo $mode === 'local' ? 'onpress-tab--active' : ''; ?>" data-mode-tab="local">
            <?php esc_html_e('Local Mode', 'onpress'); ?>
        </button>
    </div>

    <div id="onpress-app">
        <!-- Cloud mode notice (when not connected) -->
        <div data-mode-content="connected" <?php echo $mode !== 'connected' ? 'style="display:none"' : ''; ?>>
            <?php if (!$is_connected) : ?>
                <div class="onpress-card onpress-card--highlight onpress-text-center">
                    <p class="desc"><?php esc_html_e('Connect to 0nMCP to use Cloud Mode.', 'onpress'); ?></p>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-connect')); ?>" class="onpress-btn onpress-btn--primary">
                        <?php esc_html_e('Connect Now', 'onpress'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Local mode notice (when no PAT) -->
        <div data-mode-content="local" <?php echo $mode !== 'local' ? 'style="display:none"' : ''; ?>>
            <?php if (!$has_pat) : ?>
                <div class="onpress-card" style="border-color: var(--op-yellow); background: rgba(251, 191, 36, 0.03);">
                    <p class="desc onpress-mb-1"><?php esc_html_e('Local Mode requires a Figma Personal Access Token.', 'onpress'); ?></p>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-settings')); ?>" class="onpress-btn onpress-btn--secondary onpress-btn--sm">
                        <?php esc_html_e('Add Token in Settings', 'onpress'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Step 1: Input -->
        <div class="onpress-card" id="step-input">
            <h2><?php esc_html_e('1. Paste Your Figma URL', 'onpress'); ?></h2>
            <p class="desc"><?php esc_html_e('Share your Figma file link. We\'ll extract every color, font, spacing value, and component.', 'onpress'); ?></p>

            <div class="onpress-input-row">
                <div class="onpress-input-group">
                    <input type="text" id="figma-url"
                           placeholder="https://figma.com/design/abc123/My-Design"
                           class="onpress-input" />
                </div>
                <button class="onpress-btn onpress-btn--primary" id="btn-extract">
                    <?php esc_html_e('Extract Design', 'onpress'); ?>
                </button>
            </div>

            <div class="onpress-divider"><span><?php esc_html_e('OR', 'onpress'); ?></span></div>

            <p class="desc"><?php esc_html_e('Upload design tokens JSON (exported from OnPress Figma plugin):', 'onpress'); ?></p>
            <div class="onpress-file-upload">
                <input type="file" id="token-upload" accept=".json" />
            </div>
        </div>

        <!-- Step 2: Preview -->
        <div class="onpress-card" id="step-preview" style="display:none">
            <h2><?php esc_html_e('2. Design System Extracted', 'onpress'); ?></h2>

            <div class="onpress-stats">
                <div class="onpress-stat">
                    <span class="onpress-stat__value" id="stat-colors">0</span>
                    <span class="onpress-stat__label"><?php esc_html_e('Colors', 'onpress'); ?></span>
                </div>
                <div class="onpress-stat">
                    <span class="onpress-stat__value" id="stat-fonts">0</span>
                    <span class="onpress-stat__label"><?php esc_html_e('Fonts', 'onpress'); ?></span>
                </div>
                <div class="onpress-stat">
                    <span class="onpress-stat__value" id="stat-components">0</span>
                    <span class="onpress-stat__label"><?php esc_html_e('Components', 'onpress'); ?></span>
                </div>
                <div class="onpress-stat">
                    <span class="onpress-stat__value" id="stat-pages">0</span>
                    <span class="onpress-stat__label"><?php esc_html_e('Pages', 'onpress'); ?></span>
                </div>
            </div>

            <div id="color-preview" class="onpress-swatches"></div>
            <div id="font-preview" style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px;"></div>

            <div class="onpress-input-row onpress-mt-2">
                <div class="onpress-input-group">
                    <label><?php esc_html_e('Project Name', 'onpress'); ?></label>
                    <input type="text" id="project-name" value=""
                           placeholder="<?php printf(esc_attr__('My %s', 'onpress'), esc_attr($type_label)); ?>"
                           class="onpress-input" />
                </div>
                <div class="onpress-input-group">
                    <label><?php esc_html_e('Slug / Text Domain', 'onpress'); ?></label>
                    <input type="text" id="project-slug" value=""
                           placeholder="<?php echo esc_attr('my-' . $gen_type); ?>"
                           class="onpress-input onpress-input--mono" />
                </div>
            </div>
        </div>

        <!-- Step 3: Generate -->
        <div class="onpress-card" id="step-generate" style="display:none">
            <h2><?php esc_html_e('3. Generate & Install', 'onpress'); ?></h2>

            <div class="onpress-actions">
                <button class="onpress-btn onpress-btn--primary onpress-btn--hero" data-generate="zip">
                    <?php esc_html_e('Download ZIP', 'onpress'); ?>
                </button>
                <button class="onpress-btn onpress-btn--secondary onpress-btn--hero" data-generate="install">
                    <?php esc_html_e('Install Directly', 'onpress'); ?>
                </button>
            </div>
        </div>

        <!-- Result -->
        <div class="onpress-card onpress-card--success" id="step-result" style="display:none">
            <h2 id="result-title"><?php esc_html_e('Done!', 'onpress'); ?></h2>
            <p id="result-message"></p>
            <div class="onpress-actions onpress-mt-2">
                <a id="result-download" href="#" class="onpress-btn onpress-btn--primary" style="display:none" download>
                    <?php esc_html_e('Download ZIP', 'onpress'); ?>
                </a>
                <a id="result-activate" href="#" class="onpress-btn onpress-btn--secondary" style="display:none">
                    <?php esc_html_e('Activate', 'onpress'); ?>
                </a>
            </div>
        </div>

        <!-- Progress -->
        <div id="onpress-progress" style="display:none">
            <div class="onpress-progress__bar">
                <div class="onpress-progress__fill" id="progress-fill"></div>
            </div>
            <p class="onpress-progress__label" id="progress-label"><?php esc_html_e('Working...', 'onpress'); ?></p>
        </div>
    </div>
</div>
