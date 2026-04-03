/**
 * OnPress AI Chat Widget
 * Vanilla JS — no dependencies. Self-contained chat bubble + window.
 */

(function () {
  'use strict';

  if (typeof window.onpressChat === 'undefined' || !window.onpressChat.enabled) return;

  var config = window.onpressChat;
  var SESSION_KEY = 'onpress_chat_session';
  var HISTORY_KEY = 'onpress_chat_history';

  /* ═══════════════════════════════════════
     OnPressChat Class
     ═══════════════════════════════════════ */

  function OnPressChat() {
    this.isOpen = false;
    this.isLoading = false;
    this.sessionId = this.getSessionId();
    this.conversation = this.getHistory();
    this.hasGreeted = this.conversation.length > 0;
    this.unread = 0;
    this.init();
  }

  OnPressChat.prototype.init = function () {
    this.injectStyles();
    this.createBubble();
    this.createWindow();
    this.bindEvents();

    // Pulse animation on first load
    if (!this.hasGreeted) {
      setTimeout(function () {
        this.bubble.classList.add('onpress-chat-pulse');
      }.bind(this), 2000);
    }
  };

  /* ── Session / History ── */

  OnPressChat.prototype.getSessionId = function () {
    var id = sessionStorage.getItem(SESSION_KEY);
    if (!id) {
      id = 'sess_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
      sessionStorage.setItem(SESSION_KEY, id);
    }
    return id;
  };

  OnPressChat.prototype.getHistory = function () {
    try {
      var raw = sessionStorage.getItem(HISTORY_KEY);
      return raw ? JSON.parse(raw) : [];
    } catch (e) {
      return [];
    }
  };

  OnPressChat.prototype.saveHistory = function () {
    try {
      sessionStorage.setItem(HISTORY_KEY, JSON.stringify(this.conversation));
    } catch (e) { /* sessionStorage full — ignore */ }
  };

  /* ── Inject CSS variables ── */

  OnPressChat.prototype.injectStyles = function () {
    var style = document.createElement('style');
    style.textContent = ':root{--onpress-chat-color:' + config.color + ';}';
    document.head.appendChild(style);
  };

  /* ── Create Bubble ── */

  OnPressChat.prototype.createBubble = function () {
    var bubble = document.createElement('div');
    bubble.className = 'onpress-chat-bubble';
    if (config.position === 'bottom-left') {
      bubble.classList.add('onpress-chat-left');
    }
    bubble.innerHTML =
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="28" height="28">' +
        '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>' +
      '</svg>' +
      '<span class="onpress-chat-badge" style="display:none">0</span>';
    document.body.appendChild(bubble);
    this.bubble = bubble;
    this.badge = bubble.querySelector('.onpress-chat-badge');
  };

  /* ── Create Window ── */

  OnPressChat.prototype.createWindow = function () {
    var win = document.createElement('div');
    win.className = 'onpress-chat-window';
    if (config.position === 'bottom-left') {
      win.classList.add('onpress-chat-left');
    }

    win.innerHTML =
      '<div class="onpress-chat-header">' +
        '<span class="onpress-chat-header-title">' + this.escapeHtml(config.chatName) + '</span>' +
        '<button class="onpress-chat-close" aria-label="Close chat">&times;</button>' +
      '</div>' +
      '<div class="onpress-chat-messages"></div>' +
      '<div class="onpress-chat-typing" style="display:none">' +
        '<span></span><span></span><span></span>' +
      '</div>' +
      '<div class="onpress-chat-input-area">' +
        '<textarea class="onpress-chat-input" placeholder="Type a message..." rows="1"></textarea>' +
        (this.hasCapability('vision')
          ? '<label class="onpress-chat-upload-btn" title="Upload image">' +
              '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">' +
                '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>' +
                '<circle cx="8.5" cy="8.5" r="1.5"/>' +
                '<polyline points="21 15 16 10 5 21"/>' +
              '</svg>' +
              '<input type="file" accept="image/jpeg,image/png" style="display:none">' +
            '</label>'
          : '') +
        '<button class="onpress-chat-send" aria-label="Send message">' +
          '<svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">' +
            '<path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>' +
          '</svg>' +
        '</button>' +
      '</div>';

    document.body.appendChild(win);
    this.window = win;
    this.messagesEl = win.querySelector('.onpress-chat-messages');
    this.inputEl = win.querySelector('.onpress-chat-input');
    this.typingEl = win.querySelector('.onpress-chat-typing');
    this.sendBtn = win.querySelector('.onpress-chat-send');
    this.closeBtn = win.querySelector('.onpress-chat-close');
    this.fileInput = win.querySelector('.onpress-chat-upload-btn input');
    this.pendingImage = null;

    // Render existing conversation
    for (var i = 0; i < this.conversation.length; i++) {
      this.renderMessage(this.conversation[i].role, this.conversation[i].content);
    }
  };

  /* ── Bind Events ── */

  OnPressChat.prototype.bindEvents = function () {
    var self = this;

    this.bubble.addEventListener('click', function () {
      self.toggle();
    });

    this.closeBtn.addEventListener('click', function () {
      self.close();
    });

    this.sendBtn.addEventListener('click', function () {
      self.send();
    });

    this.inputEl.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        self.send();
      }
    });

    // Auto-resize textarea
    this.inputEl.addEventListener('input', function () {
      this.style.height = 'auto';
      this.style.height = Math.min(this.scrollHeight, 100) + 'px';
    });

    // Image upload
    if (this.fileInput) {
      this.fileInput.addEventListener('change', function (e) {
        var file = e.target.files[0];
        if (file) self.handleImageUpload(file);
        e.target.value = '';
      });
    }
  };

  /* ── Toggle / Open / Close ── */

  OnPressChat.prototype.toggle = function () {
    if (this.isOpen) {
      this.close();
    } else {
      this.open();
    }
  };

  OnPressChat.prototype.open = function () {
    this.isOpen = true;
    this.window.classList.add('onpress-chat-open');
    this.bubble.classList.add('onpress-chat-bubble-hidden');
    this.bubble.classList.remove('onpress-chat-pulse');
    this.unread = 0;
    this.badge.style.display = 'none';

    // Send welcome on first open
    if (!this.hasGreeted) {
      this.hasGreeted = true;
      this.addMessage('assistant', config.welcome);
    }

    this.inputEl.focus();
    this.scrollToBottom();
  };

  OnPressChat.prototype.close = function () {
    this.isOpen = false;
    this.window.classList.remove('onpress-chat-open');
    this.bubble.classList.remove('onpress-chat-bubble-hidden');
  };

  /* ── Send Message ── */

  OnPressChat.prototype.send = function () {
    var text = this.inputEl.value.trim();
    if (!text || this.isLoading) return;

    this.inputEl.value = '';
    this.inputEl.style.height = 'auto';

    this.addMessage('user', text);

    var payload = {
      message: text,
      conversation: this.conversation.slice(0, -1), // Exclude current message
      session_id: this.sessionId,
    };

    // Attach pending image
    if (this.pendingImage) {
      payload.image = this.pendingImage;
      this.pendingImage = null;
      // Remove preview
      var preview = this.messagesEl.querySelector('.onpress-chat-img-preview');
      if (preview) preview.remove();
    }

    this.showTyping();
    this.isLoading = true;

    var self = this;

    fetch(config.restUrl + 'onpress/v1/chat', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': config.nonce,
      },
      body: JSON.stringify(payload),
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        self.hideTyping();
        self.isLoading = false;

        if (data.reply) {
          self.addMessage('assistant', data.reply);
        } else if (data.message) {
          self.addMessage('assistant', data.message);
        } else {
          self.addMessage('assistant', 'Sorry, I couldn\'t process that. Please try again.');
        }
      })
      .catch(function () {
        self.hideTyping();
        self.isLoading = false;
        self.addMessage('assistant', 'Connection error. Please try again.');
      });
  };

  /* ── Add Message ── */

  OnPressChat.prototype.addMessage = function (role, content) {
    this.conversation.push({ role: role, content: content });
    this.saveHistory();
    this.renderMessage(role, content);

    if (!this.isOpen && role === 'assistant') {
      this.unread++;
      this.badge.textContent = this.unread;
      this.badge.style.display = 'flex';
    }
  };

  OnPressChat.prototype.renderMessage = function (role, content) {
    var div = document.createElement('div');
    div.className = 'onpress-chat-msg onpress-chat-msg-' + role;
    div.innerHTML = this.renderMarkdown(content);
    this.messagesEl.appendChild(div);
    this.scrollToBottom();
  };

  /* ── Typing Indicator ── */

  OnPressChat.prototype.showTyping = function () {
    this.typingEl.style.display = 'flex';
    this.scrollToBottom();
  };

  OnPressChat.prototype.hideTyping = function () {
    this.typingEl.style.display = 'none';
  };

  /* ── Image Upload ── */

  OnPressChat.prototype.handleImageUpload = function (file) {
    if (file.size > 5 * 1024 * 1024) {
      this.addMessage('assistant', 'Image too large. Please use images under 5MB.');
      return;
    }

    var self = this;
    var reader = new FileReader();
    reader.onload = function (e) {
      // Compress via canvas
      var img = new Image();
      img.onload = function () {
        var canvas = document.createElement('canvas');
        var maxW = 800;
        var w = img.width;
        var h = img.height;
        if (w > maxW) {
          h = (h * maxW) / w;
          w = maxW;
        }
        canvas.width = w;
        canvas.height = h;
        var ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0, w, h);
        self.pendingImage = canvas.toDataURL('image/jpeg', 0.8);

        // Show preview
        var previewDiv = document.createElement('div');
        previewDiv.className = 'onpress-chat-img-preview';
        previewDiv.innerHTML =
          '<img src="' + self.pendingImage + '" alt="Upload preview">' +
          '<button class="onpress-chat-img-remove">&times;</button>';
        self.messagesEl.appendChild(previewDiv);

        previewDiv.querySelector('.onpress-chat-img-remove').addEventListener('click', function () {
          self.pendingImage = null;
          previewDiv.remove();
        });

        self.scrollToBottom();
        self.inputEl.focus();
      };
      img.src = e.target.result;
    };
    reader.readAsDataURL(file);
  };

  /* ── Simple Markdown Renderer ── */

  OnPressChat.prototype.renderMarkdown = function (text) {
    var html = this.escapeHtml(text);
    // Bold
    html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    // Italic
    html = html.replace(/\*(.+?)\*/g, '<em>$1</em>');
    // Links
    html = html.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
    // Bare URLs
    html = html.replace(/(^|[^"=])(https?:\/\/[^\s<]+)/g, '$1<a href="$2" target="_blank" rel="noopener">$2</a>');
    // Line breaks
    html = html.replace(/\n/g, '<br>');
    return html;
  };

  /* ── Helpers ── */

  OnPressChat.prototype.escapeHtml = function (text) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(text));
    return div.innerHTML;
  };

  OnPressChat.prototype.scrollToBottom = function () {
    var el = this.messagesEl;
    setTimeout(function () {
      el.scrollTop = el.scrollHeight;
    }, 50);
  };

  OnPressChat.prototype.hasCapability = function (cap) {
    return config.capabilities && config.capabilities.indexOf(cap) !== -1;
  };

  /* ── Initialize ── */

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { new OnPressChat(); });
  } else {
    new OnPressChat();
  }
})();
