<?php defined('ABSPATH') || exit; ?>
<?php $mode = $_GET['onpress_mode'] ?? 'theme'; ?>

<div class="wrap onpress-wrap">
    <div class="onpress-header">
        <div class="onpress-logo">0n</div>
        <div>
            <h1>OnPress — Figma to WordPress <?php echo $mode === 'plugin' ? 'Plugin' : 'Theme'; ?></h1>
            <p class="description">Paste a Figma URL. Get a production-ready WordPress <?php echo $mode === 'plugin' ? 'plugin' : 'theme'; ?>.</p>
        </div>
    </div>

    <div id="onpress-app">
        <!-- Step 1: Input -->
        <div class="onpress-card" id="step-input">
            <h2>1. Paste Your Figma URL</h2>
            <p class="desc">Share your Figma file link. We'll extract every color, font, spacing value, and component.</p>

            <div class="onpress-input-row">
                <input type="text" id="figma-url" placeholder="https://figma.com/design/abc123/My-Design" class="regular-text onpress-input" />
                <button class="button button-primary onpress-btn" id="btn-extract" onclick="onpressExtract()">
                    Extract Design
                </button>
            </div>

            <div class="onpress-divider">
                <span>OR</span>
            </div>

            <p class="desc">Upload design tokens JSON (exported from OnPress Figma plugin):</p>
            <input type="file" id="token-upload" accept=".json" onchange="onpressUploadTokens(this)" />
        </div>

        <!-- Step 2: Preview -->
        <div class="onpress-card" id="step-preview" style="display:none">
            <h2>2. Design System Extracted</h2>

            <div class="onpress-stats">
                <div class="stat"><span id="stat-colors">0</span><label>Colors</label></div>
                <div class="stat"><span id="stat-fonts">0</span><label>Fonts</label></div>
                <div class="stat"><span id="stat-components">0</span><label>Components</label></div>
                <div class="stat"><span id="stat-pages">0</span><label>Pages</label></div>
            </div>

            <div id="color-preview" class="onpress-preview-row"></div>
            <div id="font-preview" class="onpress-preview-row"></div>

            <div class="onpress-input-row" style="margin-top:20px">
                <div style="flex:1">
                    <label>Project Name</label>
                    <input type="text" id="project-name" value="" placeholder="My <?php echo ucfirst($mode); ?>" class="regular-text" />
                </div>
                <div style="flex:1">
                    <label>Slug / Text Domain</label>
                    <input type="text" id="project-slug" value="" placeholder="my-<?php echo $mode; ?>" class="regular-text" />
                </div>
            </div>
        </div>

        <!-- Step 3: Generate -->
        <div class="onpress-card" id="step-generate" style="display:none">
            <h2>3. Generate & Install</h2>

            <div class="onpress-actions">
                <button class="button button-primary button-hero onpress-btn" onclick="onpressGenerate('zip')">
                    Download ZIP
                </button>
                <button class="button button-secondary button-hero onpress-btn" onclick="onpressGenerate('install')">
                    Install Directly
                </button>
            </div>
        </div>

        <!-- Result -->
        <div class="onpress-card onpress-success" id="step-result" style="display:none">
            <h2 id="result-title">Done!</h2>
            <p id="result-message"></p>
            <a id="result-download" href="#" class="button button-primary" style="display:none" download>Download ZIP</a>
            <a id="result-activate" href="#" class="button button-secondary" style="display:none">Activate</a>
        </div>

        <!-- Progress -->
        <div id="onpress-progress" style="display:none">
            <div class="onpress-progress-bar"><div class="onpress-progress-fill" id="progress-fill"></div></div>
            <p class="onpress-progress-label" id="progress-label">Working...</p>
        </div>
    </div>
</div>

<style>
.onpress-wrap { max-width: 800px; }
.onpress-header { display:flex; align-items:center; gap:16px; margin-bottom:24px; padding:20px; background:#0A0E17; border-radius:12px; color:#fff; }
.onpress-header h1 { color:#fff; margin:0; font-size:20px; }
.onpress-header p { color:#888; margin:4px 0 0; }
.onpress-logo { width:42px; height:42px; background:linear-gradient(135deg,#7ed957,#5cb83a); border-radius:10px; display:flex; align-items:center; justify-content:center; font-weight:900; font-size:16px; color:#0A0E17; flex-shrink:0; }

.onpress-card { background:#fff; border:1px solid #ddd; border-radius:12px; padding:24px; margin-bottom:16px; }
.onpress-card h2 { font-size:16px; margin:0 0 8px; }
.onpress-card .desc { color:#888; font-size:13px; margin-bottom:16px; }

.onpress-input-row { display:flex; gap:12px; align-items:flex-end; }
.onpress-input { flex:1; padding:10px 14px !important; font-size:14px !important; border-radius:8px !important; }
.onpress-btn { padding:10px 24px !important; border-radius:8px !important; font-weight:600 !important; height:auto !important; }

.onpress-divider { text-align:center; color:#ccc; margin:20px 0; position:relative; }
.onpress-divider::before, .onpress-divider::after { content:''; position:absolute; top:50%; width:calc(50% - 20px); height:1px; background:#ddd; }
.onpress-divider::before { left:0; }
.onpress-divider::after { right:0; }
.onpress-divider span { background:#fff; padding:0 12px; position:relative; font-size:12px; }

.onpress-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:20px; }
.onpress-stats .stat { text-align:center; padding:16px; background:#f7f7f7; border-radius:8px; }
.onpress-stats .stat span { display:block; font-size:28px; font-weight:900; color:#7ed957; }
.onpress-stats .stat label { font-size:10px; text-transform:uppercase; letter-spacing:0.06em; color:#888; margin-top:4px; display:block; }

.onpress-preview-row { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px; }

.onpress-actions { display:flex; gap:16px; justify-content:center; }
.onpress-success { text-align:center; border-color:#7ed957; }
.onpress-success h2 { color:#7ed957; }

.onpress-progress-bar { height:6px; background:#eee; border-radius:3px; overflow:hidden; margin:16px 0 8px; }
.onpress-progress-fill { height:100%; background:linear-gradient(90deg,#7ed957,#5cb83a); border-radius:3px; transition:width 0.5s; width:0%; }
.onpress-progress-label { text-align:center; color:#888; font-size:12px; }
</style>

<script>
const MODE = '<?php echo esc_js($mode); ?>';
let designSystem = null;

function onpressExtract() {
    const url = document.getElementById('figma-url').value.trim();
    if (!url) { alert('Paste a Figma URL first.'); return; }

    showProgress(20, 'Connecting to Figma API...');

    fetch(onpress.rest_url + 'extract', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': onpress.nonce },
        body: JSON.stringify({ figma_url: url }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            designSystem = data.design_system;
            showPreview(data.stats);
            showProgress(100, 'Design extracted!');
            setTimeout(() => hideProgress(), 1000);
        } else {
            alert('Error: ' + (data.message || 'Could not extract design'));
            hideProgress();
        }
    })
    .catch(err => { alert('Error: ' + err.message); hideProgress(); });
}

function onpressUploadTokens(input) {
    const file = input.files[0];
    if (!file) return;

    showProgress(50, 'Reading tokens...');

    const reader = new FileReader();
    reader.onload = (e) => {
        try {
            const tokens = JSON.parse(e.target.result);

            fetch(onpress.rest_url + 'upload-tokens', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': onpress.nonce },
                body: JSON.stringify(tokens),
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    designSystem = tokens;
                    showPreview(data.stats);
                    showProgress(100, 'Tokens loaded!');
                    setTimeout(() => hideProgress(), 1000);
                }
            });
        } catch { alert('Invalid JSON file.'); hideProgress(); }
    };
    reader.readAsText(file);
}

function showPreview(stats) {
    document.getElementById('step-preview').style.display = 'block';
    document.getElementById('step-generate').style.display = 'block';
    document.getElementById('stat-colors').textContent = stats.colors || 0;
    document.getElementById('stat-fonts').textContent = stats.typography || 0;
    document.getElementById('stat-components').textContent = stats.components || 0;
    document.getElementById('stat-pages').textContent = stats.pages || 0;

    // Color swatches
    if (designSystem?.colors) {
        const el = document.getElementById('color-preview');
        el.innerHTML = designSystem.colors.slice(0, 16).map(c =>
            `<div style="width:32px;height:32px;border-radius:6px;background:${c.value.hex};border:1px solid #ddd" title="${c.name}: ${c.value.hex}"></div>`
        ).join('');
    }

    // Font list
    if (designSystem?.typography) {
        const el = document.getElementById('font-preview');
        const fonts = [...new Set(designSystem.typography.map(t => t.value.fontFamily))];
        el.innerHTML = fonts.map(f => `<span style="background:#f0f0f0;padding:4px 10px;border-radius:4px;font-size:12px;">${f}</span>`).join('');
    }

    // Auto-fill name from metadata
    if (designSystem?.metadata?.name) {
        document.getElementById('project-name').value = designSystem.metadata.name;
        document.getElementById('project-slug').value = designSystem.metadata.name.toLowerCase().replace(/[^a-z0-9]+/g, '-');
    }
}

function onpressGenerate(action) {
    const slug = document.getElementById('project-slug').value || 'onpress-output';
    const name = document.getElementById('project-name').value || 'OnPress Output';

    const endpoint = action === 'install'
        ? `install/${MODE}`
        : `generate/${MODE}`;

    showProgress(30, action === 'install' ? 'Installing...' : 'Generating ZIP...');

    fetch(onpress.rest_url + endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': onpress.nonce },
        body: JSON.stringify({ design_system: designSystem, slug, name }),
    })
    .then(r => r.json())
    .then(data => {
        showProgress(100, 'Done!');

        const result = document.getElementById('step-result');
        result.style.display = 'block';

        if (data.installed) {
            document.getElementById('result-title').textContent = 'Installed!';
            document.getElementById('result-message').textContent = data.message;
            const activateLink = document.getElementById('result-activate');
            activateLink.style.display = 'inline-block';
            activateLink.href = MODE === 'theme'
                ? '<?php echo admin_url('themes.php'); ?>'
                : '<?php echo admin_url('plugins.php'); ?>';
        } else if (data.download_url) {
            document.getElementById('result-title').textContent = 'ZIP Ready!';
            document.getElementById('result-message').textContent = `${data.file_count} files generated.`;
            const dl = document.getElementById('result-download');
            dl.style.display = 'inline-block';
            dl.href = data.download_url;
        }

        setTimeout(() => hideProgress(), 500);
    })
    .catch(err => { alert('Error: ' + err.message); hideProgress(); });
}

function showProgress(pct, label) {
    document.getElementById('onpress-progress').style.display = 'block';
    document.getElementById('progress-fill').style.width = pct + '%';
    document.getElementById('progress-label').textContent = label;
}

function hideProgress() {
    document.getElementById('onpress-progress').style.display = 'none';
}
</script>
