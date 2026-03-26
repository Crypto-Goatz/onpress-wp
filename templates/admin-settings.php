<?php defined('ABSPATH') || exit; ?>

<div class="wrap onpress-wrap">
    <div class="onpress-header">
        <div class="onpress-logo">0n</div>
        <div>
            <h1>OnPress Settings</h1>
            <p class="description">Configure your Figma connection and defaults.</p>
        </div>
    </div>

    <form method="post" action="options.php">
        <?php settings_fields('onpress_settings'); ?>

        <div class="onpress-card">
            <h2>Figma Connection</h2>
            <p class="desc">Get your Personal Access Token from <a href="https://www.figma.com/developers/api#access-tokens" target="_blank">Figma Settings → Personal Access Tokens</a>.</p>

            <table class="form-table">
                <tr>
                    <th><label for="onpress_figma_token">Figma Access Token</label></th>
                    <td>
                        <input type="password" id="onpress_figma_token" name="onpress_figma_token"
                               value="<?php echo esc_attr(get_option('onpress_figma_token', '')); ?>"
                               class="regular-text" placeholder="figd_..." />
                        <p class="description">Your Figma Personal Access Token. Never shared externally.</p>
                    </td>
                </tr>
                <tr>
                    <th><label for="onpress_default_author">Default Author</label></th>
                    <td>
                        <input type="text" id="onpress_default_author" name="onpress_default_author"
                               value="<?php echo esc_attr(get_option('onpress_default_author', get_bloginfo('name'))); ?>"
                               class="regular-text" />
                    </td>
                </tr>
                <tr>
                    <th><label for="onpress_default_license">Default License</label></th>
                    <td>
                        <select id="onpress_default_license" name="onpress_default_license">
                            <option value="gpl" <?php selected(get_option('onpress_default_license'), 'gpl'); ?>>GPL v2 or later</option>
                            <option value="mit" <?php selected(get_option('onpress_default_license'), 'mit'); ?>>MIT</option>
                            <option value="proprietary" <?php selected(get_option('onpress_default_license'), 'proprietary'); ?>>Proprietary</option>
                        </select>
                    </td>
                </tr>
            </table>

            <?php submit_button('Save Settings'); ?>
        </div>
    </form>

    <div class="onpress-card">
        <h2>Connection Test</h2>
        <button class="button" id="btn-test-figma" onclick="testFigma()">Test Figma Connection</button>
        <span id="figma-test-result" style="margin-left:12px;"></span>
    </div>
</div>

<style>
.onpress-wrap { max-width: 800px; }
.onpress-header { display:flex; align-items:center; gap:16px; margin-bottom:24px; padding:20px; background:#0A0E17; border-radius:12px; color:#fff; }
.onpress-header h1 { color:#fff; margin:0; }
.onpress-header p { color:#888; margin:4px 0 0; }
.onpress-logo { width:42px; height:42px; background:linear-gradient(135deg,#7ed957,#5cb83a); border-radius:10px; display:flex; align-items:center; justify-content:center; font-weight:900; font-size:16px; color:#0A0E17; }
.onpress-card { background:#fff; border:1px solid #ddd; border-radius:12px; padding:24px; margin-bottom:16px; }
.onpress-card h2 { font-size:16px; margin:0 0 8px; }
.onpress-card .desc { color:#888; font-size:13px; }
</style>

<script>
function testFigma() {
    const result = document.getElementById('figma-test-result');
    result.textContent = 'Testing...';
    result.style.color = '#888';

    fetch(onpress.rest_url + 'extract', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': onpress.nonce },
        body: JSON.stringify({ figma_url: 'https://www.figma.com/file/test' }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.code === 'no_token') {
            result.textContent = 'No token configured. Save your token first.';
            result.style.color = '#dc3545';
        } else if (data.code === 'auth_failed') {
            result.textContent = 'Token invalid. Check your Figma Personal Access Token.';
            result.style.color = '#dc3545';
        } else if (data.code === 'not_found') {
            result.textContent = 'Connected! Token is valid. (Test file not found — expected)';
            result.style.color = '#28a745';
        } else {
            result.textContent = 'Connected!';
            result.style.color = '#28a745';
        }
    })
    .catch(() => {
        result.textContent = 'Connection error.';
        result.style.color = '#dc3545';
    });
}
</script>
