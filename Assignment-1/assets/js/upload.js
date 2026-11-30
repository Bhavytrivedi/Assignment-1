/**
 * MementoWall — Visitor Photo Upload & Returning Identity Controller
 */
(() => {
  'use strict';

  const cfg = window.MW_UPLOAD_CONFIG || {};
  const maxFileBytes = cfg.maxFileBytes || 5242880;
  const maxFiles = cfg.maxFiles || 10;
  const allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

  const form = document.getElementById('mw-upload-form');
  const formPanel = document.getElementById('mw-form-panel');
  const successPanel = document.getElementById('mw-success-panel');
  const dropzone = document.getElementById('mw-dropzone');
  const fileInput = document.getElementById('mw-photo-input');
  const previewGrid = document.getElementById('mw-preview-grid');
  const selectedCounter = document.getElementById('mw-selected-counter');
  const submitBtn = document.getElementById('mw-submit-btn');
  const alertBox = document.getElementById('mw-form-alert');
  const alertMsg = document.getElementById('mw-form-alert-msg');
  const retryBtn = document.getElementById('mw-retry-btn');
  const progressWrap = document.getElementById('mw-progress-wrap');
  const progressFill = document.getElementById('mw-progress-fill');
  const progressPct = document.getElementById('mw-progress-pct');
  const progressText = document.getElementById('mw-progress-text');

  if (!form || !dropzone || !fileInput) return;

  let selectedItems = []; // { id, file, previewUrl, error }
  let isUploading = false;

  function showAlert(message, allowRetry = false) {
    alertMsg.textContent = message;
    retryBtn.style.display = allowRetry ? 'inline-flex' : 'none';
    alertBox.classList.add('visible');
  }

  function clearAlert() {
    alertBox.classList.remove('visible');
    alertMsg.textContent = '';
    retryBtn.style.display = 'none';
  }

  function validateClientFile(file) {
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    const validExt = ['jpg', 'jpeg', 'png', 'webp'].includes(ext);
    if (!allowedMimes.includes(file.type) && !validExt) {
      return 'Unsupported type (use JPG, PNG, or WEBP)';
    }
    if (file.size <= 0) {
      return 'File is empty';
    }
    if (file.size > maxFileBytes) {
      return `Too large (max ${MementoWall.formatBytes(maxFileBytes)})`;
    }
    return null;
  }

  function updateCounter() {
    const validCount = selectedItems.filter((i) => !i.error).length;
    selectedCounter.textContent = `${selectedItems.length} / ${maxFiles} selected (${validCount} ready)`;
  }

  function renderPreviews() {
    previewGrid.innerHTML = '';
    selectedItems.forEach((item) => {
      const card = document.createElement('div');
      card.className = `preview-card${item.error ? ' has-error' : ''}`;

      const img = document.createElement('img');
      img.className = 'preview-thumb';
      img.alt = item.file.name;
      if (item.previewUrl) {
        img.src = item.previewUrl;
      }

      const removeBtn = document.createElement('button');
      removeBtn.type = 'button';
      removeBtn.className = 'preview-remove';
      removeBtn.title = 'Remove photo';
      removeBtn.setAttribute('aria-label', `Remove ${item.file.name}`);
      removeBtn.innerHTML = '&times;';
      removeBtn.addEventListener('click', () => {
        if (isUploading) return;
        if (item.previewUrl) URL.revokeObjectURL(item.previewUrl);
        selectedItems = selectedItems.filter((x) => x.id !== item.id);
        renderPreviews();
      });

      const meta = document.createElement('div');
      meta.className = 'preview-meta';
      meta.innerHTML = `
        <div class="preview-name" title="${MementoWall.escapeHtml(item.file.name)}">${MementoWall.escapeHtml(item.file.name)}</div>
        <div class="preview-size">${MementoWall.formatBytes(item.file.size)}</div>
        <div class="preview-status ${item.error ? 'err' : 'ok'}">${MementoWall.escapeHtml(item.error || 'Ready')}</div>
      `;

      card.appendChild(img);
      card.appendChild(removeBtn);
      card.appendChild(meta);
      previewGrid.appendChild(card);
    });
    updateCounter();
  }

  function addFiles(fileList) {
    clearAlert();
    const files = Array.from(fileList || []);
    if (files.length === 0) return;

    for (const file of files) {
      if (selectedItems.length >= maxFiles) {
        MementoWall.toast(`Maximum ${maxFiles} photos allowed per upload.`, 'error');
        break;
      }
      const duplicate = selectedItems.some(
        (existing) => existing.file.name === file.name && existing.file.size === file.size
      );
      if (duplicate) continue;

      const err = validateClientFile(file);
      const previewUrl = err ? '' : URL.createObjectURL(file);
      selectedItems.push({
        id: `${Date.now()}-${Math.random().toString(16).slice(2)}`,
        file,
        previewUrl,
        error: err,
      });
    }

    fileInput.value = '';
    renderPreviews();
  }

  dropzone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropzone.classList.add('drag-over');
  });

  ['dragleave', 'dragend'].forEach((evt) => {
    dropzone.addEventListener(evt, () => dropzone.classList.remove('drag-over'));
  });

  dropzone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropzone.classList.remove('drag-over');
    addFiles(e.dataTransfer?.files);
  });

  fileInput.addEventListener('change', () => addFiles(fileInput.files));

  function performUpload() {
    if (isUploading) return;
    clearAlert();

    const nameInput = document.getElementById('mw-visitor-name');
    const captionInput = document.getElementById('mw-caption');
    const eventSelect = document.getElementById('mw-event-select');
    const consentInput = document.getElementById('mw-consent');
    const tokenInput = document.getElementById('mw-visitor-token');

    const name = (nameInput?.value || '').trim();
    if (name.length < 2) {
      showAlert('Please enter your name (at least 2 characters).');
      nameInput?.focus();
      return;
    }

    const validItems = selectedItems.filter((item) => !item.error);
    if (validItems.length === 0) {
      showAlert('Please add at least one valid JPG, PNG, or WEBP photo under 5 MB.');
      return;
    }

    if (!consentInput?.checked) {
      showAlert('Please confirm display consent before uploading your memories.');
      consentInput?.focus();
      return;
    }

    const formData = new FormData();
    formData.append('csrf_token', MementoWall.getCsrfToken());
    formData.append('visitor_name', name);
    formData.append('caption', (captionInput?.value || '').trim());
    formData.append('consent', '1');
    if (eventSelect && eventSelect.value) {
      formData.append('event_uuid', eventSelect.value);
    }
    if (tokenInput && tokenInput.value) {
      formData.append('visitor_token', tokenInput.value);
    }
    validItems.forEach((item) => {
      formData.append('photos[]', item.file, item.file.name);
    });

    isUploading = true;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Uploading memories...';
    progressWrap.classList.add('visible');
    progressFill.style.width = '0%';
    progressPct.textContent = '0%';
    progressText.textContent = `Uploading ${validItems.length} photo(s)...`;

    const xhr = new XMLHttpRequest();
    xhr.open('POST', cfg.uploadEndpoint || 'api/upload.php', true);
    xhr.withCredentials = true;

    xhr.upload.addEventListener('progress', (e) => {
      if (e.lengthComputable) {
        const pct = Math.min(99, Math.round((e.loaded / e.total) * 100));
        progressFill.style.width = `${pct}%`;
        progressPct.textContent = `${pct}%`;
      }
    });

    xhr.addEventListener('load', () => {
      isUploading = false;
      submitBtn.disabled = false;
      submitBtn.textContent = 'Upload Memories';

      let res = null;
      try {
        res = JSON.parse(xhr.responseText);
      } catch (_) {
        res = null;
      }

      if (xhr.status >= 200 && xhr.status < 300 && res && res.success) {
        progressFill.style.width = '100%';
        progressPct.textContent = '100%';
        progressText.textContent = 'Upload complete!';
        showSuccessScreen(res.data);
        MementoWall.toast(res.message || 'Memories uploaded!', 'success');
      } else {
        const msg = (res && res.message) || 'Upload failed. Please check your connection and retry.';
        showAlert(msg, true);
        MementoWall.toast(msg, 'error');
      }
    });

    xhr.addEventListener('error', () => {
      isUploading = false;
      submitBtn.disabled = false;
      submitBtn.textContent = 'Upload Memories';
      const msg = 'Network error while uploading. You can retry without reselecting your files.';
      showAlert(msg, true);
      MementoWall.toast(msg, 'error');
    });

    xhr.send(formData);
  }

  function showSuccessScreen(data) {
    const visitor = data.visitor || {};
    const tokenInput = document.getElementById('mw-visitor-token');
    if (tokenInput && visitor.token) {
      tokenInput.value = visitor.token;
    }

    const fullPassportUrl = new URL(visitor.passport_url || `visitor-pass.php?token=${visitor.token}`, window.location.href).href;
    const fullMemoriesUrl = new URL(visitor.memories_url || `memories.php?token=${visitor.token}`, window.location.href).href;

    document.getElementById('mw-success-name').textContent = visitor.name || 'Friend';
    document.getElementById('mw-success-count').textContent = String(data.uploaded_count || 0);
    document.getElementById('mw-success-status-note').textContent = data.requires_approval
      ? 'Your photos are safely queued for quick moderator approval before appearing on the Live Wall.'
      : 'Your photos are now approved and live on the Memory Wall!';

    document.getElementById('mw-pass-visitor-name').textContent = visitor.name || '';
    document.getElementById('mw-pass-total').textContent = String(visitor.total_photos || data.uploaded_count || 0);
    document.getElementById('mw-pass-approved').textContent = String(visitor.approved_photos || 0);
    document.getElementById('mw-pass-pending').textContent = String(visitor.pending_photos || 0);

    document.getElementById('mw-open-passport-btn').href = fullPassportUrl;
    document.getElementById('mw-open-memories-btn').href = fullMemoriesUrl;

    const qrBox = document.getElementById('mw-success-qr');
    if (qrBox && window.LocalQR) {
      window.LocalQR.renderInto(qrBox, fullPassportUrl, 124);
    }

    const copyBtn = document.getElementById('mw-copy-pass-link');
    if (copyBtn) {
      copyBtn.onclick = async () => {
        try {
          await navigator.clipboard.writeText(fullPassportUrl);
          MementoWall.toast('Memory Passport link copied!', 'success');
        } catch (_) {
          MementoWall.toast('Copy your link from the Memory Passport button.', 'info');
        }
      };
    }

    formPanel.style.display = 'none';
    successPanel.classList.add('visible');
    successPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  const uploadMoreBtn = document.getElementById('mw-upload-more-btn');
  if (uploadMoreBtn) {
    uploadMoreBtn.addEventListener('click', () => {
      selectedItems.forEach((i) => { if (i.previewUrl) URL.revokeObjectURL(i.previewUrl); });
      selectedItems = [];
      renderPreviews();
      progressWrap.classList.remove('visible');
      clearAlert();
      successPanel.classList.remove('visible');
      formPanel.style.display = 'block';
    });
  }

  const forgetBtn = document.getElementById('mw-forget-visitor-btn');
  if (forgetBtn) {
    forgetBtn.addEventListener('click', async () => {
      const tokenInput = document.getElementById('mw-visitor-token');
      try {
        await MementoWall.apiJson(cfg.visitorsEndpoint || 'api/visitors.php', {
          method: 'POST',
          body: JSON.stringify({
            action: 'forget_browser',
            token: tokenInput?.value || '',
          }),
        });
        window.location.href = 'index.php';
      } catch (err) {
        MementoWall.toast(err.message, 'error');
      }
    });
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    performUpload();
  });

  retryBtn.addEventListener('click', performUpload);
})();
