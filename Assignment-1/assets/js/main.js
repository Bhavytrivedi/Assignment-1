/**
 * MementoWall — Shared Frontend Utilities (Toast, Confirm Modal, Nav, API Fetch)
 */
window.MementoWall = (() => {
  'use strict';

  function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
  }

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  function formatBytes(bytes) {
    if (!Number.isFinite(bytes) || bytes < 1024) return `${bytes || 0} B`;
    if (bytes < 1048576) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / 1048576).toFixed(2)} MB`;
  }

  function toast(message, type = 'info', timeoutMs = 4200) {
    let container = document.getElementById('mw-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'mw-toast-container';
      container.className = 'toast-container';
      container.setAttribute('aria-live', 'polite');
      document.body.appendChild(container);
    }

    const item = document.createElement('div');
    item.className = `toast toast-${type}`;
    item.textContent = message;
    container.appendChild(item);

    setTimeout(() => {
      item.style.opacity = '0';
      item.style.transform = 'translateY(6px)';
      item.style.transition = 'opacity 180ms ease, transform 180ms ease';
      setTimeout(() => item.remove(), 200);
    }, timeoutMs);
  }

  function confirmAction({ title = 'Confirm action', message = 'Are you sure?', confirmLabel = 'Confirm', danger = false } = {}) {
    return new Promise((resolve) => {
      let backdrop = document.getElementById('mw-confirm-modal');
      if (!backdrop) {
        backdrop = document.createElement('div');
        backdrop.id = 'mw-confirm-modal';
        backdrop.className = 'modal-backdrop';
        backdrop.innerHTML = `
          <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="mw-confirm-title">
            <div class="modal-header">
              <h3 class="modal-title" id="mw-confirm-title"></h3>
            </div>
            <p id="mw-confirm-msg" style="color:var(--text-secondary);margin:0;"></p>
            <div class="modal-actions">
              <button type="button" class="btn btn-secondary btn-sm" id="mw-confirm-cancel">Cancel</button>
              <button type="button" class="btn btn-sm" id="mw-confirm-ok">Confirm</button>
            </div>
          </div>
        `;
        document.body.appendChild(backdrop);
      }

      const titleEl = backdrop.querySelector('#mw-confirm-title');
      const msgEl = backdrop.querySelector('#mw-confirm-msg');
      const cancelBtn = backdrop.querySelector('#mw-confirm-cancel');
      const okBtn = backdrop.querySelector('#mw-confirm-ok');

      titleEl.textContent = title;
      msgEl.textContent = message;
      okBtn.textContent = confirmLabel;
      okBtn.className = `btn btn-sm ${danger ? 'btn-danger' : 'btn-primary'}`;

      const cleanup = (result) => {
        backdrop.classList.remove('open');
        cancelBtn.removeEventListener('click', onCancel);
        okBtn.removeEventListener('click', onOk);
        backdrop.removeEventListener('click', onBackdrop);
        resolve(result);
      };

      const onCancel = () => cleanup(false);
      const onOk = () => cleanup(true);
      const onBackdrop = (e) => { if (e.target === backdrop) cleanup(false); };

      cancelBtn.addEventListener('click', onCancel);
      okBtn.addEventListener('click', onOk);
      backdrop.addEventListener('click', onBackdrop);
      backdrop.classList.add('open');
    });
  }

  async function apiJson(url, options = {}) {
    const method = (options.method || 'GET').toUpperCase();
    const headers = Object.assign({}, options.headers || {});
    if (method !== 'GET' && method !== 'HEAD') {
      headers['Content-Type'] = headers['Content-Type'] || 'application/json';
      const csrf = getCsrfToken();
      if (csrf) headers['X-CSRF-Token'] = csrf;
    }
    const resp = await fetch(url, Object.assign({}, options, { headers, credentials: 'same-origin' }));
    const data = await resp.json().catch(() => ({ success: false, message: 'Unexpected server response.' }));
    if (!resp.ok || !data.success) {
      const err = new Error(data.message || `Request failed (${resp.status})`);
      err.status = resp.status;
      err.payload = data;
      throw err;
    }
    return data;
  }

  function initNavToggle() {
    const toggle = document.getElementById('mw-nav-toggle');
    const links = document.getElementById('mw-nav-links');
    if (!toggle || !links) return;
    toggle.addEventListener('click', () => {
      const expanded = links.classList.toggle('open');
      toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    });
  }

  document.addEventListener('DOMContentLoaded', initNavToggle);

  return {
    getCsrfToken,
    escapeHtml,
    formatBytes,
    toast,
    confirmAction,
    apiJson,
  };
})();
