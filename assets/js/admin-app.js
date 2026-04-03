/**
 * OnPress 2.0 — Admin Application
 * ES6 class managing cloud/local mode, design system extraction,
 * generation, toasts, and UI state.
 */

(function () {
    'use strict';

    class OnPressApp {

        constructor() {
            this.mode = onpress.mode || 'connected';
            this.isConnected = onpress.is_connected || false;
            this.designSystem = null;
            this.generating = false;
            this.progress = 0;
            this.pollTimer = null;

            this.init();
        }

        init() {
            this.createToastContainer();
            this.bindEvents();

            if (this.isConnected) {
                this.checkConnection();
            }

            this.updateModeUI();
        }

        /* ────────────────────────────────────
           Events
           ──────────────────────────────────── */

        bindEvents() {
            // Mode tabs
            document.querySelectorAll('[data-mode-tab]').forEach(tab => {
                tab.addEventListener('click', () => this.switchMode(tab.dataset.modeTab));
            });

            // Auto-slugify
            const nameInput = document.getElementById('project-name');
            const slugInput = document.getElementById('project-slug');
            if (nameInput && slugInput) {
                nameInput.addEventListener('input', () => {
                    slugInput.value = nameInput.value
                        .toLowerCase()
                        .replace(/[^a-z0-9]+/g, '-')
                        .replace(/^-|-$/g, '');
                });
            }

            // Extract button
            const extractBtn = document.getElementById('btn-extract');
            if (extractBtn) {
                extractBtn.addEventListener('click', () => this.extractDesign());
            }

            // Upload tokens
            const tokenUpload = document.getElementById('token-upload');
            if (tokenUpload) {
                tokenUpload.addEventListener('change', (e) => this.uploadTokens(e.target));
            }

            // Generate buttons
            document.querySelectorAll('[data-generate]').forEach(btn => {
                btn.addEventListener('click', () => this.generate(btn.dataset.generate));
            });

            // Connect button
            const connectBtn = document.getElementById('btn-connect');
            if (connectBtn) {
                connectBtn.addEventListener('click', () => {
                    window.location.href = onpress.oauth_url;
                });
            }

            // Disconnect button
            const disconnectBtn = document.getElementById('btn-disconnect');
            if (disconnectBtn) {
                disconnectBtn.addEventListener('click', () => this.disconnect());
            }
        }

        /* ────────────────────────────────────
           Connection
           ──────────────────────────────────── */

        async checkConnection() {
            try {
                const data = await this.api('GET', 'connection/status');
                this.isConnected = data.connected;
                this.updateConnectionBadge();
            } catch (e) {
                this.isConnected = false;
                this.updateConnectionBadge();
            }
        }

        updateConnectionBadge() {
            const badge = document.getElementById('connection-badge');
            if (!badge) return;

            if (this.isConnected) {
                badge.className = 'onpress-badge onpress-badge--connected';
                badge.innerHTML = '<span class="onpress-badge__dot"></span> Connected';
            } else {
                badge.className = 'onpress-badge onpress-badge--disconnected';
                badge.innerHTML = '<span class="onpress-badge__dot"></span> Disconnected';
            }
        }

        async disconnect() {
            if (!confirm('Disconnect from 0nMCP? You can reconnect anytime.')) return;

            try {
                await this.api('POST', 'connection/disconnect');
                this.isConnected = false;
                this.updateConnectionBadge();
                this.toast('Disconnected from 0nMCP', 'info');
                setTimeout(() => window.location.reload(), 1000);
            } catch (e) {
                this.toast('Could not disconnect: ' + e.message, 'error');
            }
        }

        /* ────────────────────────────────────
           Mode Switching
           ──────────────────────────────────── */

        switchMode(mode) {
            this.mode = mode;

            // Update tabs
            document.querySelectorAll('[data-mode-tab]').forEach(tab => {
                tab.classList.toggle('onpress-tab--active', tab.dataset.modeTab === mode);
            });

            this.updateModeUI();
            this.api('POST', 'settings/mode', { mode }).catch(() => {});
        }

        updateModeUI() {
            const cloudSections = document.querySelectorAll('[data-mode-content="connected"]');
            const localSections = document.querySelectorAll('[data-mode-content="local"]');

            cloudSections.forEach(el => {
                el.style.display = this.mode === 'connected' ? '' : 'none';
            });

            localSections.forEach(el => {
                el.style.display = this.mode === 'local' ? '' : 'none';
            });
        }

        /* ────────────────────────────────────
           Extract Design
           ──────────────────────────────────── */

        async extractDesign() {
            const urlInput = document.getElementById('figma-url');
            const url = urlInput ? urlInput.value.trim() : '';

            if (!url) {
                this.toast('Paste a Figma URL first.', 'error');
                return;
            }

            const btn = document.getElementById('btn-extract');
            if (btn) btn.disabled = true;

            this.showProgress(15, 'Connecting to Figma...');

            try {
                const endpoint = this.mode === 'connected' ? 'extract/cloud' : 'extract';

                this.showProgress(40, 'Extracting design tokens...');
                const data = await this.api('POST', endpoint, { figma_url: url });

                if (data.success) {
                    this.designSystem = data.design_system;
                    this.showProgress(100, 'Design extracted!');
                    this.renderPreview(data.stats);
                    this.toast('Design system extracted successfully!', 'success');

                    setTimeout(() => this.hideProgress(), 1200);
                } else {
                    throw new Error(data.message || 'Extraction failed');
                }
            } catch (e) {
                this.toast(e.message || 'Could not extract design', 'error');
                this.hideProgress();
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        async uploadTokens(input) {
            const file = input.files[0];
            if (!file) return;

            this.showProgress(40, 'Reading tokens...');

            try {
                const text = await file.text();
                const tokens = JSON.parse(text);

                const data = await this.api('POST', 'upload-tokens', tokens);

                if (data.success) {
                    this.designSystem = tokens;
                    this.showProgress(100, 'Tokens loaded!');
                    this.renderPreview(data.stats);
                    this.toast('Design tokens uploaded!', 'success');
                    setTimeout(() => this.hideProgress(), 1200);
                }
            } catch (e) {
                this.toast('Invalid JSON file or upload failed.', 'error');
                this.hideProgress();
            }
        }

        /* ────────────────────────────────────
           Generate
           ──────────────────────────────────── */

        async generate(action) {
            if (this.generating) return;

            const slug = (document.getElementById('project-slug')?.value || 'onpress-output').trim();
            const name = (document.getElementById('project-name')?.value || 'OnPress Output').trim();
            const type = onpress.generator_type || 'theme';

            this.generating = true;
            this.disableGenerateButtons(true);

            if (this.mode === 'connected' && action !== 'install-local') {
                await this.generateCloud(action, type, slug, name);
            } else {
                await this.generateLocal(action, type, slug, name);
            }

            this.generating = false;
            this.disableGenerateButtons(false);
        }

        async generateCloud(action, type, slug, name) {
            this.showProgress(10, 'Starting cloud generation...');

            try {
                const data = await this.api('POST', 'generate/cloud/' + type, {
                    design_system: this.designSystem,
                    slug, name,
                });

                if (!data.generation_id) {
                    throw new Error(data.message || 'No generation ID returned');
                }

                // Poll for completion
                await this.pollGeneration(data.generation_id, action, type, slug);
            } catch (e) {
                this.toast(e.message || 'Cloud generation failed', 'error');
                this.hideProgress();
            }
        }

        async pollGeneration(generationId, action, type, slug) {
            let attempts = 0;
            const maxAttempts = 60; // 2 minutes

            const poll = async () => {
                attempts++;
                if (attempts > maxAttempts) {
                    this.toast('Generation timed out. Check My Generations.', 'error');
                    this.hideProgress();
                    return;
                }

                try {
                    const data = await this.api('GET', 'generation/' + generationId);

                    if (data.status === 'completed') {
                        this.showProgress(90, 'Downloading...');

                        if (action === 'install') {
                            const result = await this.api('POST', 'download/' + generationId + '/install', { type });
                            this.showResult({
                                installed: true,
                                message: result.message || `${type} installed! Activate it from your dashboard.`,
                                slug,
                                type,
                            });
                        } else {
                            const result = await this.api('GET', 'download/' + generationId);
                            this.showResult({
                                download_url: result.download_url,
                                file_count: result.file_count || 0,
                                type,
                            });
                        }

                        this.showProgress(100, 'Done!');
                        setTimeout(() => this.hideProgress(), 1000);
                        return;
                    }

                    if (data.status === 'failed') {
                        this.toast('Generation failed: ' + (data.error || 'Unknown error'), 'error');
                        this.hideProgress();
                        return;
                    }

                    // Still processing
                    const pct = Math.min(85, 10 + attempts * 2);
                    this.showProgress(pct, data.message || 'Generating...');
                    this.pollTimer = setTimeout(poll, 2000);
                } catch (e) {
                    this.toast(e.message || 'Polling failed', 'error');
                    this.hideProgress();
                }
            };

            await poll();
        }

        async generateLocal(action, type, slug, name) {
            const endpoint = action === 'install'
                ? `install/${type}`
                : `generate/${type}`;

            this.showProgress(30, action === 'install' ? 'Installing...' : 'Generating ZIP...');

            try {
                const data = await this.api('POST', endpoint, {
                    design_system: this.designSystem,
                    slug, name,
                });

                this.showProgress(100, 'Done!');
                this.showResult(data);
                setTimeout(() => this.hideProgress(), 500);
            } catch (e) {
                this.toast(e.message || 'Generation failed', 'error');
                this.hideProgress();
            }
        }

        disableGenerateButtons(disabled) {
            document.querySelectorAll('[data-generate]').forEach(btn => {
                btn.disabled = disabled;
            });
        }

        /* ────────────────────────────────────
           Preview Rendering
           ──────────────────────────────────── */

        renderPreview(stats) {
            const preview = document.getElementById('step-preview');
            const generate = document.getElementById('step-generate');
            if (preview) preview.style.display = '';
            if (generate) generate.style.display = '';

            // Stats
            this.setText('stat-colors', stats.colors || 0);
            this.setText('stat-fonts', stats.typography || 0);
            this.setText('stat-components', stats.components || 0);
            this.setText('stat-pages', stats.pages || 0);

            this.renderSwatches();
            this.renderFonts();

            // Auto-fill name from metadata
            if (this.designSystem?.metadata?.name) {
                const nameInput = document.getElementById('project-name');
                const slugInput = document.getElementById('project-slug');
                if (nameInput && !nameInput.value) {
                    nameInput.value = this.designSystem.metadata.name;
                }
                if (slugInput && !slugInput.value) {
                    slugInput.value = this.designSystem.metadata.name
                        .toLowerCase()
                        .replace(/[^a-z0-9]+/g, '-')
                        .replace(/^-|-$/g, '');
                }
            }
        }

        renderSwatches() {
            const container = document.getElementById('color-preview');
            if (!container || !this.designSystem?.colors) return;

            container.innerHTML = this.designSystem.colors.slice(0, 20).map(c => {
                const hex = c.value?.hex || c.hex || c.value || '';
                const name = c.name || hex;
                return `<div class="onpress-swatch" style="background:${this.escapeHtml(hex)}" title="${this.escapeHtml(name)}: ${this.escapeHtml(hex)}"></div>`;
            }).join('');
        }

        renderFonts() {
            const container = document.getElementById('font-preview');
            if (!container || !this.designSystem?.typography) return;

            const fonts = [...new Set(
                this.designSystem.typography.map(t => t.value?.fontFamily || t.fontFamily || '')
            )].filter(Boolean);

            container.innerHTML = fonts.map(f =>
                `<span class="onpress-font-tag">${this.escapeHtml(f)}</span>`
            ).join('');
        }

        /* ────────────────────────────────────
           Result Display
           ──────────────────────────────────── */

        showResult(data) {
            const result = document.getElementById('step-result');
            if (!result) return;

            result.style.display = '';

            const title = document.getElementById('result-title');
            const message = document.getElementById('result-message');
            const download = document.getElementById('result-download');
            const activate = document.getElementById('result-activate');

            if (data.installed) {
                if (title) title.textContent = 'Installed!';
                if (message) message.textContent = data.message || 'Ready to activate.';
                if (download) download.style.display = 'none';
                if (activate) {
                    activate.style.display = 'inline-flex';
                    activate.href = data.type === 'theme'
                        ? onpress.themes_url
                        : onpress.plugins_url;
                }
                this.toast('Installed successfully!', 'success');
            } else if (data.download_url) {
                if (title) title.textContent = 'ZIP Ready!';
                if (message) message.textContent = `${data.file_count || ''} files generated.`;
                if (activate) activate.style.display = 'none';
                if (download) {
                    download.style.display = 'inline-flex';
                    download.href = data.download_url;
                }
                this.toast('ZIP ready for download!', 'success');
            }
        }

        /* ────────────────────────────────────
           Progress
           ──────────────────────────────────── */

        showProgress(pct, label) {
            const wrap = document.getElementById('onpress-progress');
            const fill = document.getElementById('progress-fill');
            const text = document.getElementById('progress-label');

            if (wrap) {
                wrap.style.display = 'block';
                wrap.classList.add('active');
            }
            if (fill) {
                fill.style.width = pct + '%';
                fill.classList.remove('onpress-progress__fill--indeterminate');
            }
            if (text) text.textContent = label || '';
            this.progress = pct;
        }

        hideProgress() {
            const wrap = document.getElementById('onpress-progress');
            if (wrap) {
                wrap.style.display = 'none';
                wrap.classList.remove('active');
            }
            if (this.pollTimer) {
                clearTimeout(this.pollTimer);
                this.pollTimer = null;
            }
        }

        /* ────────────────────────────────────
           Toasts
           ──────────────────────────────────── */

        createToastContainer() {
            if (document.getElementById('onpress-toasts')) return;
            const container = document.createElement('div');
            container.id = 'onpress-toasts';
            container.className = 'onpress-toast-container';
            document.body.appendChild(container);
        }

        toast(message, type = 'info') {
            const container = document.getElementById('onpress-toasts');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = `onpress-toast onpress-toast--${type}`;
            toast.textContent = message;
            container.appendChild(toast);

            setTimeout(() => {
                toast.classList.add('onpress-toast--exit');
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }

        /* ────────────────────────────────────
           API Helper
           ──────────────────────────────────── */

        async api(method, endpoint, body = null) {
            const url = onpress.rest_url + endpoint;
            const options = {
                method,
                headers: {
                    'X-WP-Nonce': onpress.nonce,
                },
            };

            if (body !== null && method !== 'GET') {
                options.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(body);
            }

            const response = await fetch(url, options);
            const data = await response.json();

            if (!response.ok) {
                const msg = data.message || data.error || `Request failed (${response.status})`;
                throw new Error(msg);
            }

            return data;
        }

        /* ────────────────────────────────────
           Utilities
           ──────────────────────────────────── */

        setText(id, text) {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        }

        escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
    }

    // Boot when DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => new OnPressApp());
    } else {
        new OnPressApp();
    }

})();
