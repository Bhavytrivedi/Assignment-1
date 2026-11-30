/**
 * MementoWall — Visitor Memory Timeline & Lightbox Interactions
 */
(() => {
  'use strict';

  const cfg = window.MW_MEMORIES_CONFIG || {};
  const lightbox = document.getElementById('mw-lightbox');
  const lbImg = document.getElementById('mw-lb-img');
  const lbCaption = document.getElementById('mw-lb-caption');
  const lbMeta = document.getElementById('mw-lb-meta');
  const lbDownload = document.getElementById('mw-lb-download');
  const lbClose = document.getElementById('mw-lb-close');

  function openLightbox({ url, downloadUrl, caption, meta }) {
    if (!lightbox || !lbImg) return;
    lbImg.src = url;
    lbCaption.textContent = caption || 'Shared Memory';
    lbMeta.textContent = meta || '';
    if (lbDownload) {
      lbDownload.href = downloadUrl || url;
    }
    lightbox.classList.add('open');
  }

  function closeLightbox() {
    if (!lightbox) return;
    lightbox.classList.remove('open');
    if (lbImg) lbImg.src = '';
  }

  document.querySelectorAll('.js-open-lightbox').forEach((el) => {
    el.addEventListener('click', () => {
      openLightbox({
        url: el.dataset.url || '',
        downloadUrl: el.dataset.downloadUrl || el.dataset.url || '',
        caption: el.dataset.caption || '',
        meta: el.dataset.meta || '',
      });
    });
  });

  lbClose?.addEventListener('click', closeLightbox);
  lightbox?.addEventListener('click', (e) => {
    if (e.target === lightbox) closeLightbox();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeLightbox();
  });

  document.querySelectorAll('.js-delete-own-photo').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const uuid = btn.dataset.uuid || '';
      if (!uuid || !cfg.rawToken) return;

      const confirmed = await MementoWall.confirmAction({
        title: 'Remove this photo?',
        message: 'This will permanently delete the photo from MementoWall and remove it from the Live Wall.',
        confirmLabel: 'Remove Photo',
        danger: true,
      });
      if (!confirmed) return;

      try {
        const res = await MementoWall.apiJson(cfg.memoriesEndpoint || 'api/memories.php', {
          method: 'POST',
          body: JSON.stringify({
            action: 'delete_photo',
            photo_uuid: uuid,
            token: cfg.rawToken,
          }),
        });
        MementoWall.toast(res.message, 'success');
        const card = btn.closest('.story-card');
        card?.remove();
      } catch (err) {
        MementoWall.toast(err.message, 'error');
      }
    });
  });
})();
