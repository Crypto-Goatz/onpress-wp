<?php
/**
 * OnPress Dashboard — Main landing page
 * Shows connection status, quick stats, recent generations.
 */
defined('ABSPATH') || exit;

$is_connected = OnPress_OAuth::is_connected();
$user_info    = OnPress_OAuth::get_user_info();
$library      = get_option('onpress_library', []);
$recent       = array_slice(array_reverse($library), 0, 5);
$mode         = get_option('onpress_mode', 'local');

// Count stats
$theme_count  = count(array_filter($library, fn($i) => $i['type'] === 'theme'));
$plugin_count = count(array_filter($library, fn($i) => $i['type'] === 'plugin'));
$total_count  = count($library);
?>

<div class="wrap onpress-wrap">
    <div class="onpress-header">
        <div class="onpress-logo">0n</div>
        <div>
            <h1><?php esc_html_e('OnPress Dashboard', 'onpress'); ?></h1>
            <p><?php esc_html_e('Figma to WordPress — design systems, themes, and plugins.', 'onpress'); ?></p>
        </div>
        <div class="onpress-header-right">
            <span id="connection-badge" class="onpress-badge <?php echo $is_connected ? 'onpress-badge--connected' : 'onpress-badge--disconnected'; ?>">
                <span class="onpress-badge__dot"></span>
                <?php echo $is_connected ? esc_html__('Connected', 'onpress') : esc_html__('Disconnected', 'onpress'); ?>
            </span>
        </div>
    </div>

    <?php if (!$is_connected) : ?>
    <!-- Connection Prompt -->
    <div class="onpress-card onpress-card--highlight">
        <div class="onpress-flex-between">
            <div>
                <h2><?php esc_html_e('Connect to 0nMCP', 'onpress'); ?></h2>
                <p class="desc onpress-mb-0"><?php esc_html_e('Unlock cloud-powered Figma extraction and generation. No Figma API token needed.', 'onpress'); ?></p>
            </div>
            <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-connect')); ?>" class="onpress-btn onpress-btn--primary">
                <?php esc_html_e('Connect Now', 'onpress'); ?>
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Quick Stats -->
    <div class="onpress-stats">
        <div class="onpress-stat">
            <span class="onpress-stat__value"><?php echo intval($total_count); ?></span>
            <span class="onpress-stat__label"><?php esc_html_e('Generations', 'onpress'); ?></span>
        </div>
        <div class="onpress-stat">
            <span class="onpress-stat__value"><?php echo intval($theme_count); ?></span>
            <span class="onpress-stat__label"><?php esc_html_e('Themes', 'onpress'); ?></span>
        </div>
        <div class="onpress-stat">
            <span class="onpress-stat__value"><?php echo intval($plugin_count); ?></span>
            <span class="onpress-stat__label"><?php esc_html_e('Plugins', 'onpress'); ?></span>
        </div>
        <div class="onpress-stat">
            <span class="onpress-stat__value"><?php echo $is_connected ? esc_html__('Cloud', 'onpress') : esc_html__('Local', 'onpress'); ?></span>
            <span class="onpress-stat__label"><?php esc_html_e('Mode', 'onpress'); ?></span>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="onpress-grid onpress-grid--2 onpress-mb-3">
        <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-theme')); ?>" class="onpress-card" style="text-decoration:none;">
            <h3><?php esc_html_e('Generate Theme', 'onpress'); ?></h3>
            <p class="desc onpress-mb-0"><?php esc_html_e('Convert a Figma design into a complete WordPress theme with CSS variables, templates, and customizer support.', 'onpress'); ?></p>
        </a>
        <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-plugin')); ?>" class="onpress-card" style="text-decoration:none;">
            <h3><?php esc_html_e('Generate Plugin', 'onpress'); ?></h3>
            <p class="desc onpress-mb-0"><?php esc_html_e('Create a design-system plugin with Gutenberg blocks, shortcodes, and a REST API for your tokens.', 'onpress'); ?></p>
        </a>
    </div>

    <!-- Recent Generations -->
    <div class="onpress-card">
        <div class="onpress-flex-between onpress-mb-2">
            <h2 class="onpress-mb-0"><?php esc_html_e('Recent Generations', 'onpress'); ?></h2>
            <?php if (!empty($library)) : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-library')); ?>" class="onpress-btn onpress-btn--ghost onpress-btn--sm">
                    <?php esc_html_e('View All', 'onpress'); ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if (empty($recent)) : ?>
            <div class="onpress-empty">
                <p><?php esc_html_e('No generations yet.', 'onpress'); ?></p>
                <small><?php esc_html_e('Use the Theme or Plugin Generator to create your first.', 'onpress'); ?></small>
            </div>
        <?php else : ?>
            <table class="onpress-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Type', 'onpress'); ?></th>
                        <th><?php esc_html_e('Name', 'onpress'); ?></th>
                        <th><?php esc_html_e('Slug', 'onpress'); ?></th>
                        <th><?php esc_html_e('Files', 'onpress'); ?></th>
                        <th><?php esc_html_e('Created', 'onpress'); ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $item) : ?>
                        <tr>
                            <td>
                                <span class="onpress-tag onpress-tag--<?php echo esc_attr($item['type']); ?>">
                                    <?php echo esc_html($item['type']); ?>
                                </span>
                            </td>
                            <td><strong><?php echo esc_html($item['name']); ?></strong></td>
                            <td><code class="onpress-code"><?php echo esc_html($item['slug']); ?></code></td>
                            <td><?php echo intval($item['file_count']); ?></td>
                            <td><?php echo esc_html($item['created_at']); ?></td>
                            <td>
                                <?php if (!empty($item['download_url'])) : ?>
                                    <a href="<?php echo esc_url($item['download_url']); ?>" class="onpress-btn onpress-btn--ghost onpress-btn--sm" download>
                                        <?php esc_html_e('Download', 'onpress'); ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
