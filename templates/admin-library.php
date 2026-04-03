<?php
/**
 * OnPress Library — Previously generated themes and plugins.
 * Dark themed with status badges, filters, and download buttons.
 */
defined('ABSPATH') || exit;

$library = get_option('onpress_library', []);
$all     = array_reverse($library);

// Filter by type if requested
$filter = sanitize_text_field($_GET['type'] ?? '');
if ($filter && in_array($filter, ['theme', 'plugin', 'cloud'], true)) {
    $items = array_filter($all, fn($i) => $i['type'] === $filter);
} else {
    $items = $all;
    $filter = '';
}

$theme_count  = count(array_filter($all, fn($i) => $i['type'] === 'theme'));
$plugin_count = count(array_filter($all, fn($i) => $i['type'] === 'plugin'));
$cloud_count  = count(array_filter($all, fn($i) => $i['type'] === 'cloud'));
?>

<div class="wrap onpress-wrap">
    <div class="onpress-header">
        <div class="onpress-logo">0n</div>
        <div>
            <h1><?php esc_html_e('My Generations', 'onpress'); ?></h1>
            <p><?php esc_html_e('Previously generated themes and plugins.', 'onpress'); ?></p>
        </div>
    </div>

    <!-- Stats -->
    <div class="onpress-stats">
        <div class="onpress-stat">
            <span class="onpress-stat__value"><?php echo count($all); ?></span>
            <span class="onpress-stat__label"><?php esc_html_e('Total', 'onpress'); ?></span>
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
            <span class="onpress-stat__value"><?php echo intval($cloud_count); ?></span>
            <span class="onpress-stat__label"><?php esc_html_e('Cloud', 'onpress'); ?></span>
        </div>
    </div>

    <!-- Filter Tabs -->
    <?php
    $base_url = admin_url('admin.php?page=onpress-library');
    ?>
    <div class="onpress-tabs" style="max-width:500px; margin-bottom:24px;">
        <a href="<?php echo esc_url($base_url); ?>" class="onpress-tab <?php echo empty($filter) ? 'onpress-tab--active' : ''; ?>" style="text-decoration:none;">
            <?php esc_html_e('All', 'onpress'); ?>
        </a>
        <a href="<?php echo esc_url($base_url . '&type=theme'); ?>" class="onpress-tab <?php echo $filter === 'theme' ? 'onpress-tab--active' : ''; ?>" style="text-decoration:none;">
            <?php esc_html_e('Themes', 'onpress'); ?>
        </a>
        <a href="<?php echo esc_url($base_url . '&type=plugin'); ?>" class="onpress-tab <?php echo $filter === 'plugin' ? 'onpress-tab--active' : ''; ?>" style="text-decoration:none;">
            <?php esc_html_e('Plugins', 'onpress'); ?>
        </a>
        <a href="<?php echo esc_url($base_url . '&type=cloud'); ?>" class="onpress-tab <?php echo $filter === 'cloud' ? 'onpress-tab--active' : ''; ?>" style="text-decoration:none;">
            <?php esc_html_e('Cloud', 'onpress'); ?>
        </a>
    </div>

    <div class="onpress-card">
        <?php if (empty($items)) : ?>
            <div class="onpress-empty">
                <p><?php esc_html_e('No generations yet.', 'onpress'); ?></p>
                <small><?php esc_html_e('Go to the Theme or Plugin Generator to create your first.', 'onpress'); ?></small>
                <div class="onpress-mt-2">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-theme')); ?>" class="onpress-btn onpress-btn--primary onpress-btn--sm">
                        <?php esc_html_e('Theme Generator', 'onpress'); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=onpress-plugin')); ?>" class="onpress-btn onpress-btn--secondary onpress-btn--sm">
                        <?php esc_html_e('Plugin Generator', 'onpress'); ?>
                    </a>
                </div>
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
                    <?php foreach ($items as $item) : ?>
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
                                <?php else : ?>
                                    <span class="onpress-text-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
