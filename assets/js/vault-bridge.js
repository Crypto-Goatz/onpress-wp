/**
 * OnPress Vault Bridge — Client-Side Decryption
 *
 * Fetches encrypted vault entries from 0nMCP via OnPress REST API,
 * decrypts them in the browser using the user's vault passphrase,
 * then sends decrypted keys back to WordPress for server-side encrypted storage.
 *
 * Zero-knowledge: the vault passphrase never leaves the browser.
 */
(function() {
  'use strict';

  const VAULT = window.onpressVault || {};

  /**
   * Derive an AES-256 key from the vault passphrase + salt.
   * Matches 0nMCP vault encryption: PBKDF2 with SHA-256.
   */
  async function deriveKey(passphrase, saltHex) {
    const enc = new TextEncoder();
    const salt = hexToBytes(saltHex);

    const baseKey = await crypto.subtle.importKey(
      'raw',
      enc.encode(passphrase),
      { name: 'PBKDF2' },
      false,
      ['deriveKey']
    );

    return crypto.subtle.deriveKey(
      { name: 'PBKDF2', salt: salt, iterations: 100000, hash: 'SHA-256' },
      baseKey,
      { name: 'AES-CBC', length: 256 },
      false,
      ['decrypt']
    );
  }

  /**
   * Decrypt a single vault entry.
   * @param {string} encryptedKey - Base64-encoded ciphertext
   * @param {string} ivHex - Hex-encoded IV
   * @param {string} saltHex - Hex-encoded salt
   * @param {string} passphrase - User's vault passphrase
   * @returns {Promise<string>} Decrypted API key
   */
  async function decryptEntry(encryptedKey, ivHex, saltHex, passphrase) {
    const key = await deriveKey(passphrase, saltHex);
    const iv  = hexToBytes(ivHex);
    const data = base64ToBytes(encryptedKey);

    const decrypted = await crypto.subtle.decrypt(
      { name: 'AES-CBC', iv: iv },
      key,
      data
    );

    return new TextDecoder().decode(decrypted);
  }

  /**
   * Unlock vault entries: fetch encrypted data, decrypt, store to WP.
   * @param {string} passphrase - User's vault passphrase
   * @param {string[]} [services] - Optional: specific services to unlock
   * @returns {Promise<{success: boolean, stored: string[], errors: string[]}>}
   */
  async function unlockVault(passphrase, services) {
    if (!passphrase) {
      return { success: false, stored: [], errors: ['Passphrase is required'] };
    }

    // 1. Fetch encrypted entries from 0nMCP via WP REST API
    const fetchRes = await fetch(VAULT.restUrl + 'fetch', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': VAULT.nonce,
      },
      body: JSON.stringify({ services: services || null }),
    });

    if (!fetchRes.ok) {
      const err = await fetchRes.json().catch(() => ({}));
      return { success: false, stored: [], errors: [err.message || 'Failed to fetch vault entries'] };
    }

    const fetchData = await fetchRes.json();
    const entries = fetchData.entries || [];

    if (entries.length === 0) {
      return { success: false, stored: [], errors: ['No vault entries found'] };
    }

    // 2. Decrypt each entry client-side
    const decrypted = [];
    const errors = [];

    for (const entry of entries) {
      try {
        const key = await decryptEntry(
          entry.encrypted_key,
          entry.iv,
          entry.salt,
          passphrase
        );
        decrypted.push({ service_name: entry.service_name, key: key });
      } catch (e) {
        errors.push(entry.service_name + ': decryption failed (wrong passphrase?)');
      }
    }

    if (decrypted.length === 0) {
      return { success: false, stored: [], errors: errors.length ? errors : ['All decryptions failed — check your passphrase'] };
    }

    // 3. Send decrypted keys to WP backend for re-encryption with WP salts
    const storeRes = await fetch(VAULT.restUrl + 'store', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': VAULT.nonce,
      },
      body: JSON.stringify({ keys: decrypted }),
    });

    if (!storeRes.ok) {
      return { success: false, stored: [], errors: ['Failed to store keys in WordPress'] };
    }

    const storeData = await storeRes.json();

    return {
      success: true,
      stored: storeData.stored || [],
      errors: errors,
    };
  }

  /**
   * List available vault entries (without unlocking).
   */
  async function listVault() {
    const res = await fetch(VAULT.restUrl + 'list', {
      headers: { 'X-WP-Nonce': VAULT.nonce },
    });
    return res.json();
  }

  /**
   * Get locally stored (already unlocked) keys.
   */
  async function getStoredKeys() {
    const res = await fetch(VAULT.restUrl + 'keys', {
      headers: { 'X-WP-Nonce': VAULT.nonce },
    });
    return res.json();
  }

  /**
   * Clear all locally stored vault keys.
   */
  async function clearVault() {
    const res = await fetch(VAULT.restUrl + 'clear', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': VAULT.nonce,
      },
    });
    return res.json();
  }

  // ── Utility functions ──────────────────────────────────────────────────────

  function hexToBytes(hex) {
    const bytes = new Uint8Array(hex.length / 2);
    for (let i = 0; i < hex.length; i += 2) {
      bytes[i / 2] = parseInt(hex.substr(i, 2), 16);
    }
    return bytes;
  }

  function base64ToBytes(base64) {
    const binary = atob(base64);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) {
      bytes[i] = binary.charCodeAt(i);
    }
    return bytes;
  }

  // ── Expose API ─────────────────────────────────────────────────────────────
  window.OnPressVault = {
    unlock:     unlockVault,
    list:       listVault,
    getStored:  getStoredKeys,
    clear:      clearVault,
  };

})();
