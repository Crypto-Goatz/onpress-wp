/**
 * OnPress AI Chat — Admin Settings JS
 * Handles color picker sync, context refresh, API key test.
 */

(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var colorPicker  = document.getElementById('onpress-chat-color-picker');
    var colorHex     = document.getElementById('onpress-chat-color-hex');
    var colorPreview = document.getElementById('onpress-chat-color-preview');
    var previewBubble = document.getElementById('onpress-chat-preview-bubble');

    // ── Color Picker Sync ──

    if (colorPicker && colorHex) {
      colorPicker.addEventListener('input', function () {
        colorHex.value = colorPicker.value;
        updateColorPreview(colorPicker.value);
      });

      colorHex.addEventListener('input', function () {
        var val = colorHex.value;
        if (/^#[0-9a-fA-F]{6}$/.test(val)) {
          colorPicker.value = val;
          updateColorPreview(val);
        }
      });
    }

    function updateColorPreview(color) {
      if (colorPreview) colorPreview.style.background = color;
      if (previewBubble) previewBubble.style.background = color;
    }

    // ── Refresh Site Context ──

    var refreshBtn = document.getElementById('onpress-chat-refresh-context');
    var contextEl  = document.getElementById('onpress-chat-context');

    if (refreshBtn && contextEl) {
      refreshBtn.addEventListener('click', function () {
        refreshBtn.disabled = true;
        refreshBtn.textContent = 'Refreshing...';

        fetch(onpress.rest_url + 'chat/context/refresh', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': onpress.nonce,
          },
        })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            if (data.site_context) {
              contextEl.innerHTML = '<pre>' + escapeHtml(JSON.stringify(data.site_context, null, 2)) + '</pre>';
            }
            refreshBtn.textContent = 'Refreshed!';
            setTimeout(function () {
              refreshBtn.textContent = 'Refresh Context';
              refreshBtn.disabled = false;
            }, 2000);
          })
          .catch(function () {
            refreshBtn.textContent = 'Error — try again';
            refreshBtn.disabled = false;
          });
      });
    }

    // ── Test Anthropic Key ──

    var testBtn   = document.getElementById('onpress-chat-test-key');
    var statusEl  = document.getElementById('onpress-chat-key-status');

    if (testBtn && statusEl) {
      testBtn.addEventListener('click', function () {
        testBtn.disabled = true;
        statusEl.textContent = 'Testing...';
        statusEl.style.color = '';

        fetch(onpress.rest_url + 'chat', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': onpress.nonce,
          },
          body: JSON.stringify({
            message: 'Hello, respond with OK.',
            conversation: [],
            session_id: 'admin_test',
          }),
        })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            if (data.success || data.reply) {
              statusEl.textContent = 'Key works!';
              statusEl.style.color = '#6EE05A';
            } else {
              statusEl.textContent = data.message || 'Key test failed.';
              statusEl.style.color = '#F87171';
            }
            testBtn.disabled = false;
          })
          .catch(function () {
            statusEl.textContent = 'Connection error.';
            statusEl.style.color = '#F87171';
            testBtn.disabled = false;
          });
      });
    }

    // ── Toggle sync ──

    var toggle = document.querySelector('input[name="onpress_chat_enabled"]');
    if (toggle) {
      toggle.addEventListener('change', function () {
        // Visual feedback — card highlight
        var card = toggle.closest('.onpress-card');
        if (card) {
          card.classList.toggle('onpress-card--highlight', toggle.checked);
        }
      });
    }

    // ── Helpers ──

    function escapeHtml(text) {
      var div = document.createElement('div');
      div.appendChild(document.createTextNode(text));
      return div.innerHTML;
    }
  });
})();
