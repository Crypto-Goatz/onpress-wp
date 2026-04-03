<?php
/**
 * OnPress Connection Page — OAuth with 0nmcp.com
 * Shows connect button (not connected) or user info + disconnect (connected).
 */
defined('ABSPATH') || exit;

$is_connected = OnPress_OAuth::is_connected();
$user_info    = OnPress_OAuth::get_user_info();

// Handle OAuth callback
if (!empty($_GET['onpress_oauth_callback']) && !empty($_GET['code'])) {
    $result = OnPress_OAuth::handle_callback(
        sanitize_text_field($_GET['code']),
        sanitize_text_field($_GET['state'] ?? '')
    );

    if (is_wp_error($result)) {
        $oauth_error = $result->get_error_message();
    } else {
        // Redirect to clean URL after successful auth
        wp_safe_redirect(admin_url('admin.php?page=onpress-connect&connected=1'));
        exit;
    }
}

$just_connected = !empty($_GET['connected']);
?>

<div class="wrap onpress-wrap">
    <div class="onpress-header">
        <div class="onpress-logo">0n</div>
        <div>
            <h1><?php esc_html_e('0nMCP Connection', 'onpress'); ?></h1>
            <p><?php esc_html_e('Connect to 0nmcp.com for cloud-powered Figma extraction and generation.', 'onpress'); ?></p>
        </div>
        <div class="onpress-header-right">
            <span id="connection-badge" class="onpress-badge <?php echo $is_connected ? 'onpress-badge--connected' : 'onpress-badge--disconnected'; ?>">
                <span class="onpress-badge__dot"></span>
                <?php echo $is_connected ? esc_html__('Connected', 'onpress') : esc_html__('Disconnected', 'onpress'); ?>
            </span>
        </div>
    </div>

    <?php if (!empty($oauth_error)) : ?>
        <div class="onpress-card" style="border-color: var(--op-red); background: var(--op-red-dim);">
            <h2 style="color: var(--op-red);"><?php esc_html_e('Connection Failed', 'onpress'); ?></h2>
            <p><?php echo esc_html($oauth_error); ?></p>
            <p class="desc"><?php esc_html_e('Please try again. If the problem persists, check your WordPress site URL and try from a different browser.', 'onpress'); ?></p>
        </div>
    <?php endif; ?>

    <?php if ($just_connected) : ?>
        <div class="onpress-card onpress-card--success">
            <h2><?php esc_html_e('Connected!', 'onpress'); ?></h2>
            <p><?php esc_html_e('You\'re now connected to 0nMCP. Cloud extraction and generation are ready.', 'onpress'); ?></p>
        </div>
    <?php endif; ?>

    <?php if ($is_connected) : ?>
    <!-- Connected State -->
    <div class="onpress-card">
        <h2><?php esc_html_e('Connected to 0nMCP', 'onpress'); ?></h2>

        <?php if ($user_info) : ?>
        <div class="onpress-user-info">
            <div class="onpress-user-avatar">
                <?php echo esc_html(strtoupper(substr($user_info['email'] ?? '?', 0, 1))); ?>
            </div>
            <div class="onpress-user-details">
                <strong><?php echo esc_html($user_info['name'] ?? $user_info['email'] ?? ''); ?></strong>
                <span><?php echo esc_html($user_info['email'] ?? ''); ?></span>
            </div>
            <?php if (!empty($user_info['plan'])) : ?>
                <span class="onpress-tag onpress-tag--ready"><?php echo esc_html(ucfirst($user_info['plan'])); ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="onpress-mt-2">
            <p class="desc"><?php esc_html_e('Your WordPress site is connected to 0nMCP. You can use cloud-powered Figma extraction (no PAT needed) and server-side generation.', 'onpress'); ?></p>
        </div>

        <div class="onpress-mt-2 onpress-flex">
            <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-theme')); ?>" class="onpress-btn onpress-btn--primary">
                <?php esc_html_e('Start Generating', 'onpress'); ?>
            </a>
            <button id="btn-disconnect" class="onpress-btn onpress-btn--danger">
                <?php esc_html_e('Disconnect', 'onpress'); ?>
            </button>
        </div>
    </div>

    <?php else : ?>
    <!-- Disconnected State -->
    <div class="onpress-card onpress-connect-card">
        <h2><?php esc_html_e('Connect to 0nMCP', 'onpress'); ?></h2>
        <p class="desc"><?php esc_html_e('Link your WordPress site with 0nmcp.com to unlock the full OnPress experience.', 'onpress'); ?></p>

        <ul class="onpress-connect-benefits">
            <li><?php esc_html_e('Cloud-powered Figma extraction — no Personal Access Token needed', 'onpress'); ?></li>
            <li><?php esc_html_e('Server-side generation — faster, more reliable', 'onpress'); ?></li>
            <li><?php esc_html_e('Access to premium templates and components', 'onpress'); ?></li>
            <li><?php esc_html_e('Automatic updates and priority support', 'onpress'); ?></li>
        </ul>

        <div class="onpress-mt-3">
            <a href="<?php echo esc_url(OnPress_OAuth::get_authorize_url()); ?>" id="btn-connect" class="onpress-btn onpress-btn--primary onpress-btn--hero">
                <?php esc_html_e('Connect to 0nMCP', 'onpress'); ?>
            </a>
        </div>

        <p class="onpress-mt-2 onpress-text-muted" style="font-size:12px;">
            <?php esc_html_e('You\'ll be redirected to 0nmcp.com to authorize. Your Figma token stays on 0nMCP\'s servers — never stored here.', 'onpress'); ?>
        </p>
    </div>

    <div class="onpress-card">
        <h3><?php esc_html_e('Prefer Local Mode?', 'onpress'); ?></h3>
        <p class="desc"><?php esc_html_e('You can still use OnPress without connecting. Go to Settings and enter your Figma Personal Access Token to use local extraction and generation.', 'onpress'); ?></p>
        <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-settings')); ?>" class="onpress-btn onpress-btn--secondary onpress-btn--sm">
            <?php esc_html_e('Go to Settings', 'onpress'); ?>
        </a>
    </div>
    <?php endif; ?>
</div>
