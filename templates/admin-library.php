<?php defined('ABSPATH') || exit; ?>
<?php $library = get_option('onpress_library', []); ?>

<div class="wrap onpress-wrap">
    <div class="onpress-header">
        <div class="onpress-logo">0n</div>
        <div>
            <h1>My Generations</h1>
            <p class="description">Previously generated themes and plugins.</p>
        </div>
    </div>

    <div class="onpress-card">
        <?php if (empty($library)) : ?>
            <div style="text-align:center; padding:40px; color:#888;">
                <p style="font-size:18px;">No generations yet.</p>
                <p>Go to <a href="<?php echo admin_url('admin.php?page=onpress'); ?>">Theme Generator</a> or <a href="<?php echo admin_url('admin.php?page=onpress-plugin'); ?>">Plugin Generator</a> to create your first.</p>
            </div>
        <?php else : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Files</th>
                        <th>Created</th>
                        <th>Download</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse($library) as $item) : ?>
                        <tr>
                            <td>
                                <span style="background:<?php echo $item['type'] === 'theme' ? '#7ed95720' : '#a78bfa20'; ?>; color:<?php echo $item['type'] === 'theme' ? '#7ed957' : '#a78bfa'; ?>; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:700; text-transform:uppercase;">
                                    <?php echo esc_html($item['type']); ?>
                                </span>
                            </td>
                            <td><strong><?php echo esc_html($item['name']); ?></strong></td>
                            <td><code><?php echo esc_html($item['slug']); ?></code></td>
                            <td><?php echo intval($item['file_count']); ?></td>
                            <td><?php echo esc_html($item['created_at']); ?></td>
                            <td>
                                <?php if (!empty($item['download_url'])) : ?>
                                    <a href="<?php echo esc_url($item['download_url']); ?>" class="button button-small" download>Download</a>
                                <?php else : ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<style>
.onpress-wrap { max-width: 900px; }
.onpress-header { display:flex; align-items:center; gap:16px; margin-bottom:24px; padding:20px; background:#0A0E17; border-radius:12px; color:#fff; }
.onpress-header h1 { color:#fff; margin:0; }
.onpress-header p { color:#888; margin:4px 0 0; }
.onpress-logo { width:42px; height:42px; background:linear-gradient(135deg,#7ed957,#5cb83a); border-radius:10px; display:flex; align-items:center; justify-content:center; font-weight:900; font-size:16px; color:#0A0E17; }
.onpress-card { background:#fff; border:1px solid #ddd; border-radius:12px; padding:24px; }
</style>
