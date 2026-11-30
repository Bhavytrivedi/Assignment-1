/**
 * MementoWall — Memory Passport Keepsake Interactions
 */
(() => {
  'use strict';

  const cfg = window.MW_PASSPORT_CONFIG || {};
  const qrContainer = document.getElementById('mw-passport-qr');

  if (qrContainer && cfg.passportUrl && window.LocalQR) {
    window.LocalQR.renderInto(qrContainer, cfg.passportUrl, 132);
  }

  const copyBtn = document.getElementById('mw-copy-passport-btn');
  if (copyBtn && cfg.passportUrl) {
    copyBtn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(cfg.passportUrl);
        MementoWall.toast('Return link copied to clipboard.', 'success');
      } catch (_) {
        MementoWall.toast('Could not copy automatically — copy the URL from your address bar.', 'info');
      }
    });
  }

  const printBtn = document.getElementById('mw-print-passport-btn');
  if (printBtn) {
    printBtn.addEventListener('click', () => window.print());
  }

  const downloadBtn = document.getElementById('mw-download-passport-btn');
  if (downloadBtn && cfg.passportUrl && window.LocalQR) {
    downloadBtn.addEventListener('click', () => {
      const canvas = document.createElement('canvas');
      canvas.width = 760;
      canvas.height = 420;
      const ctx = canvas.getContext('2d');
      if (!ctx) return;

      // Background card
      const grad = ctx.createLinearGradient(0, 0, 760, 420);
      grad.addColorStop(0, '#0f172a');
      grad.addColorStop(1, '#1e1b4b');
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, 760, 420);

      // Gold accent border
      ctx.strokeStyle = '#f59e0b';
      ctx.lineWidth = 4;
      ctx.strokeRect(18, 18, 724, 384);

      ctx.fillStyle = '#f59e0b';
      ctx.font = 'bold 16px sans-serif';
      ctx.fillText('MEMENTOWALL  •  MEMORY PASSPORT', 46, 62);

      ctx.fillStyle = '#f8fafc';
      ctx.font = 'bold 34px sans-serif';
      ctx.fillText(cfg.visitorName || 'Visitor', 46, 120);

      ctx.fillStyle = '#cbd5e1';
      ctx.font = '18px sans-serif';
      ctx.fillText(`Total Memories: ${cfg.totalPhotos ?? 0}`, 46, 168);
      ctx.fillText(`First Visit: ${cfg.firstVisit || ''}`, 46, 202);
      ctx.fillText(`Latest Visit: ${cfg.latestVisit || ''}`, 46, 236);

      ctx.fillStyle = '#94a3b8';
      ctx.font = '14px sans-serif';
      ctx.fillText('Scan QR code to view your timeline & share more memories.', 46, 354);

      // Draw QR code matrix on right side
      try {
        const { size, grid } = window.LocalQR.encodeMatrix(cfg.passportUrl);
        const qrSize = 220;
        const margin = 12;
        const qrX = 490;
        const qrY = 96;
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(qrX, qrY, qrSize, qrSize);
        const cell = (qrSize - margin * 2) / size;
        ctx.fillStyle = '#0f172a';
        for (let r = 0; r < size; r++) {
          for (let c = 0; c < size; c++) {
            if (grid[r][c] === 1) {
              ctx.fillRect(qrX + margin + c * cell, qrY + margin + r * cell, Math.ceil(cell), Math.ceil(cell));
            }
          }
        }
      } catch (_) {}

      const link = document.createElement('a');
      link.download = 'MementoWall-Passport.png';
      link.href = canvas.toDataURL('image/png');
      link.click();
      MementoWall.toast('Memory Passport PNG downloaded.', 'success');
    });
  }

  const regenBtn = document.getElementById('mw-regen-token-btn');
  if (regenBtn && cfg.rawToken) {
    regenBtn.addEventListener('click', async () => {
      const ok = await MementoWall.confirmAction({
        title: 'Regenerate Memory Passport Token?',
        message: 'Your old QR code and return link will stop working immediately, and a brand-new secure link will be issued.',
        confirmLabel: 'Regenerate Token',
        danger: false,
      });
      if (!ok) return;
      try {
        const res = await MementoWall.apiJson(cfg.visitorsEndpoint || 'api/visitors.php', {
          method: 'POST',
          body: JSON.stringify({ action: 'regenerate', token: cfg.rawToken }),
        });
        MementoWall.toast(res.message, 'success');
        window.location.href = res.data.passport_url;
      } catch (err) {
        MementoWall.toast(err.message, 'error');
      }
    });
  }

  const revokeBtn = document.getElementById('mw-revoke-token-btn');
  if (revokeBtn && cfg.rawToken) {
    revokeBtn.addEventListener('click', async () => {
      const ok = await MementoWall.confirmAction({
        title: 'Revoke Memory Passport?',
        message: 'This disables your passport link and removes your photos from public display. This cannot be undone by visitors.',
        confirmLabel: 'Revoke Passport',
        danger: true,
      });
      if (!ok) return;
      try {
        const res = await MementoWall.apiJson(cfg.visitorsEndpoint || 'api/visitors.php', {
          method: 'POST',
          body: JSON.stringify({ action: 'revoke', token: cfg.rawToken }),
        });
        MementoWall.toast(res.message, 'success');
        setTimeout(() => { window.location.href = 'index.php'; }, 800);
      } catch (err) {
        MementoWall.toast(err.message, 'error');
      }
    });
  }
})();
