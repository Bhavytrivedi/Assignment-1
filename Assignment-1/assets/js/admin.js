/**
 * MementoWall — Admin Control Room Controller
 */
window.MementoAdmin = (() => {
  'use strict';

  const API_BASE = '../api/admin/';

  function bindRemoteCommands() {
    document.querySelectorAll('.js-remote-cmd').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const cmd = btn.dataset.cmd;
        if (!cmd) return;
        try {
          const res = await MementoWall.apiJson(`${API_BASE}settings.php`, {
            method: 'POST',
            body: JSON.stringify({ command: cmd }),
          });
          MementoWall.toast(res.message, 'success');
          const statusEl = document.getElementById('kpi-slideshow-status');
          if (statusEl && res.data?.settings?.status) {
            statusEl.textContent = res.data.settings.status.toUpperCase();
          }
        } catch (err) {
          MementoWall.toast(err.message, 'error');
        }
      });
    });
  }

  async function initDashboard() {
    bindRemoteCommands();
    try {
      const res = await MementoWall.apiJson(`${API_BASE}stats.php`);
      const s = res.data.stats;
      document.getElementById('kpi-total-visitors').textContent = s.total_visitors;
      document.getElementById('kpi-returning-visitors').textContent = s.returning_visitors;
      document.getElementById('kpi-pending-photos').textContent = s.pending_photos;
      document.getElementById('kpi-approved-photos').textContent = s.approved_photos;
      document.getElementById('kpi-total-photos').textContent = s.total_photos;
      document.getElementById('kpi-today-uploads').textContent = s.today_uploads;
      document.getElementById('kpi-active-events').textContent = s.active_events;
      document.getElementById('kpi-slideshow-status').textContent = (res.data.slideshow.status || 'playing').toUpperCase();

      const recentWrap = document.getElementById('mw-dash-recent-photos');
      const photos = res.data.recent_photos || [];
      if (photos.length === 0) {
        recentWrap.innerHTML = '<p style="color:var(--text-muted);margin:0;">No photos uploaded yet.</p>';
      } else {
        recentWrap.innerHTML = photos.map((p) => `
          <div class="mod-card">
            <div class="mod-card-media">
              <img src="${MementoWall.escapeHtml(p.url)}" alt="${MementoWall.escapeHtml(p.visitor_name)}" loading="lazy">
              <span class="badge badge-${MementoWall.escapeHtml(p.status)}" style="position:absolute;top:8px;right:8px;">${MementoWall.escapeHtml(p.status)}</span>
            </div>
            <div class="mod-card-body">
              <strong>${MementoWall.escapeHtml(p.visitor_name)}</strong>
              <span style="font-size:0.8rem;color:var(--text-muted);">${MementoWall.escapeHtml(p.caption || p.original_filename)}</span>
            </div>
          </div>
        `).join('');
      }

      const logWrap = document.getElementById('mw-dash-activity');
      const logs = res.data.recent_logs || [];
      if (logs.length === 0) {
        logWrap.innerHTML = '<span style="color:var(--text-muted);">No activity logged yet.</span>';
      } else {
        logWrap.innerHTML = logs.map((l) => `
          <div style="padding:8px 10px;border-radius:8px;background:rgba(255,255,255,0.03);border:1px solid var(--border-subtle);">
            <strong>${MementoWall.escapeHtml(l.actor_label)}</strong>
            <span style="color:var(--text-secondary);"> — ${MementoWall.escapeHtml(l.action.replace(/_/g, ' '))}</span>
            ${l.details ? `<div style="font-size:0.78rem;color:var(--text-muted);">${MementoWall.escapeHtml(l.details)}</div>` : ''}
          </div>
        `).join('');
      }
    } catch (err) {
      MementoWall.toast(err.message, 'error');
    }
  }

  function initPhotos() {
    const statusSel = document.getElementById('mw-mod-status');
    const eventSel = document.getElementById('mw-mod-event');
    const searchInput = document.getElementById('mw-mod-search');
    const selectAllBox = document.getElementById('mw-mod-select-all');
    const grid = document.getElementById('mw-mod-grid');
    const modal = document.getElementById('mw-mod-preview-modal');

    let currentPhotos = [];

    async function loadPhotos() {
      const qs = new URLSearchParams({
        status: statusSel.value,
        event: eventSel.value,
        q: searchInput.value.trim(),
      });
      try {
        const res = await MementoWall.apiJson(`${API_BASE}photos.php?${qs.toString()}`);
        currentPhotos = res.data.photos || [];
        renderGrid();
      } catch (err) {
        MementoWall.toast(err.message, 'error');
      }
    }

    function selectedUuids() {
      return Array.from(grid.querySelectorAll('.mod-select-box:checked')).map((el) => el.value);
    }

    async function updateStatus(uuids, status) {
      if (uuids.length === 0) {
        MementoWall.toast('Select at least one photo first.', 'info');
        return;
      }
      try {
        const endpoint = status === 'approved' ? `${API_BASE}approve.php` : `${API_BASE}update-photo-status.php`;
        const res = await MementoWall.apiJson(endpoint, {
          method: 'POST',
          body: JSON.stringify({ photo_uuids: uuids, status }),
        });
        MementoWall.toast(res.message, 'success');
        selectAllBox.checked = false;
        loadPhotos();
      } catch (err) {
        MementoWall.toast(err.message, 'error');
      }
    }

    async function deletePhotos(uuids) {
      if (uuids.length === 0) {
        MementoWall.toast('Select at least one photo to delete.', 'info');
        return;
      }
      const ok = await MementoWall.confirmAction({
        title: 'Delete selected photo(s)?',
        message: `This permanently deletes ${uuids.length} photo(s) from the database and storage.`,
        confirmLabel: 'Delete Permanently',
        danger: true,
      });
      if (!ok) return;
      try {
        const res = await MementoWall.apiJson(`${API_BASE}delete.php`, {
          method: 'POST',
          body: JSON.stringify({ photo_uuids: uuids }),
        });
        MementoWall.toast(res.message, 'success');
        selectAllBox.checked = false;
        loadPhotos();
      } catch (err) {
        MementoWall.toast(err.message, 'error');
      }
    }

    function renderGrid() {
      if (currentPhotos.length === 0) {
        grid.innerHTML = '<div class="admin-panel" style="grid-column:1/-1;text-align:center;color:var(--text-muted);">No matching photos found.</div>';
        return;
      }
      grid.innerHTML = currentPhotos.map((p) => `
        <article class="mod-card">
          <div class="mod-card-media js-prev" data-uuid="${MementoWall.escapeHtml(p.photo_uuid)}">
            <img src="${MementoWall.escapeHtml(p.url)}" alt="${MementoWall.escapeHtml(p.visitor_name)}" loading="lazy">
            <input type="checkbox" class="mod-select-box" value="${MementoWall.escapeHtml(p.photo_uuid)}" onclick="event.stopPropagation()">
            <span class="badge badge-${MementoWall.escapeHtml(p.status)}" style="position:absolute;top:10px;right:10px;">${MementoWall.escapeHtml(p.status)}</span>
          </div>
          <div class="mod-card-body">
            <div style="display:flex;justify-content:space-between;gap:8px;">
              <strong>${MementoWall.escapeHtml(p.visitor_name)}</strong>
              <span style="font-size:0.76rem;color:var(--text-muted);">${MementoWall.escapeHtml(p.file_size_label)}</span>
            </div>
            <div style="font-size:0.84rem;color:var(--text-secondary);">${MementoWall.escapeHtml(p.caption || p.original_filename)}</div>
            <div style="font-size:0.76rem;color:var(--text-muted);">
              ${p.event_name ? `${MementoWall.escapeHtml(p.event_name)} • ` : ''}Consent: ${p.consent ? 'Granted' : 'Missing'}
            </div>
            <div class="mod-card-actions">
              <button type="button" class="btn btn-primary btn-sm js-act" data-act="approved" data-uuid="${MementoWall.escapeHtml(p.photo_uuid)}">Approve</button>
              <button type="button" class="btn btn-secondary btn-sm js-act" data-act="rejected" data-uuid="${MementoWall.escapeHtml(p.photo_uuid)}">Reject</button>
              <button type="button" class="btn btn-secondary btn-sm js-act" data-act="hidden" data-uuid="${MementoWall.escapeHtml(p.photo_uuid)}">Hide</button>
              <button type="button" class="btn btn-danger btn-sm js-del" data-uuid="${MementoWall.escapeHtml(p.photo_uuid)}">Delete</button>
            </div>
          </div>
        </article>
      `).join('');

      grid.querySelectorAll('.js-act').forEach((btn) => {
        btn.addEventListener('click', () => updateStatus([btn.dataset.uuid], btn.dataset.act));
      });
      grid.querySelectorAll('.js-del').forEach((btn) => {
        btn.addEventListener('click', () => deletePhotos([btn.dataset.uuid]));
      });
      grid.querySelectorAll('.js-prev').forEach((el) => {
        el.addEventListener('click', () => {
          const item = currentPhotos.find((x) => x.photo_uuid === el.dataset.uuid);
          if (!item) return;
          document.getElementById('mw-prev-visitor').textContent = `${item.visitor_name} — ${item.status}`;
          document.getElementById('mw-prev-img').src = item.url;
          document.getElementById('mw-prev-details').textContent =
            `File: ${item.original_filename} (${item.file_size_label}) • Consent at: ${item.consent_at || 'N/A'} • Uploaded: ${item.uploaded_at}`;
          modal.classList.add('open');
        });
      });
    }

    document.getElementById('mw-prev-close')?.addEventListener('click', () => modal.classList.remove('open'));
    modal?.addEventListener('click', (e) => { if (e.target === modal) modal.classList.remove('open'); });

    selectAllBox.addEventListener('change', () => {
      grid.querySelectorAll('.mod-select-box').forEach((cb) => { cb.checked = selectAllBox.checked; });
    });

    document.getElementById('mw-bulk-approve').addEventListener('click', () => updateStatus(selectedUuids(), 'approved'));
    document.getElementById('mw-bulk-reject').addEventListener('click', () => updateStatus(selectedUuids(), 'rejected'));
    document.getElementById('mw-bulk-delete').addEventListener('click', () => deletePhotos(selectedUuids()));

    statusSel.addEventListener('change', loadPhotos);
    eventSel.addEventListener('change', loadPhotos);
    searchInput.addEventListener('input', loadPhotos);

    loadPhotos();
  }

  function initVisitors() {
    const tbody = document.getElementById('mw-visitors-tbody');
    const searchInput = document.getElementById('mw-vis-search');
    const modal = document.getElementById('mw-visitor-modal');

    async function loadVisitors() {
      try {
        const qs = new URLSearchParams({ q: searchInput.value.trim() });
        const res = await MementoWall.apiJson(`${API_BASE}visitors.php?${qs.toString()}`);
        const list = res.data.visitors || [];
        if (list.length === 0) {
          tbody.innerHTML = '<tr><td colspan="6" style="color:var(--text-muted);text-align:center;">No visitors found.</td></tr>';
          return;
        }
        tbody.innerHTML = list.map((v) => `
          <tr>
            <td>
              <strong>${MementoWall.escapeHtml(v.name)}</strong>
              <div style="font-size:0.75rem;color:var(--text-muted);"><code>${MementoWall.escapeHtml(v.visitor_uuid)}</code></div>
            </td>
            <td><span class="badge badge-${MementoWall.escapeHtml(v.status)}">${MementoWall.escapeHtml(v.status)}</span></td>
            <td>${v.total_photos} total (${v.approved_photos} live, ${v.pending_photos} pending)</td>
            <td>${MementoWall.escapeHtml(v.created_at)}</td>
            <td>${MementoWall.escapeHtml(v.last_visit)}</td>
            <td style="display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="btn btn-secondary btn-sm js-vis-view" data-uuid="${MementoWall.escapeHtml(v.visitor_uuid)}">Photos</button>
              <button type="button" class="btn btn-secondary btn-sm js-vis-toggle" data-uuid="${MementoWall.escapeHtml(v.visitor_uuid)}" data-act="${v.status === 'active' ? 'revoke' : 'activate'}">
                ${v.status === 'active' ? 'Revoke' : 'Activate'}
              </button>
              <button type="button" class="btn btn-danger btn-sm js-vis-del" data-uuid="${MementoWall.escapeHtml(v.visitor_uuid)}" data-name="${MementoWall.escapeHtml(v.name)}">Delete</button>
            </td>
          </tr>
        `).join('');

        tbody.querySelectorAll('.js-vis-view').forEach((btn) => {
          btn.addEventListener('click', async () => {
            try {
              const detail = await MementoWall.apiJson(`${API_BASE}visitors.php?uuid=${encodeURIComponent(btn.dataset.uuid)}`);
              const vis = detail.data.visitor;
              const photos = detail.data.photos || [];
              document.getElementById('mw-vis-modal-title').textContent = `${vis.name} — Photos (${photos.length})`;
              document.getElementById('mw-vis-modal-meta').textContent = `Status: ${vis.status} • First visit: ${vis.created_at} • Last visit: ${vis.last_visit}`;
              const pGrid = document.getElementById('mw-vis-modal-photos');
              pGrid.innerHTML = photos.length === 0
                ? '<p style="color:var(--text-muted);">No photos uploaded.</p>'
                : photos.map((p) => `
                  <div class="mod-card">
                    <div class="mod-card-media"><img src="${MementoWall.escapeHtml(p.url)}" alt="${MementoWall.escapeHtml(p.original_filename)}"></div>
                    <div class="mod-card-body">
                      <span class="badge badge-${MementoWall.escapeHtml(p.status)}">${MementoWall.escapeHtml(p.status)}</span>
                      <div style="font-size:0.82rem;">${MementoWall.escapeHtml(p.caption || p.original_filename)}</div>
                    </div>
                  </div>
                `).join('');
              modal.classList.add('open');
            } catch (err) {
              MementoWall.toast(err.message, 'error');
            }
          });
        });

        tbody.querySelectorAll('.js-vis-toggle').forEach((btn) => {
          btn.addEventListener('click', async () => {
            try {
              const res2 = await MementoWall.apiJson(`${API_BASE}visitors.php`, {
                method: 'POST',
                body: JSON.stringify({ action: btn.dataset.act, visitor_uuid: btn.dataset.uuid }),
              });
              MementoWall.toast(res2.message, 'success');
              loadVisitors();
            } catch (err) {
              MementoWall.toast(err.message, 'error');
            }
          });
        });

        tbody.querySelectorAll('.js-vis-del').forEach((btn) => {
          btn.addEventListener('click', async () => {
            const ok = await MementoWall.confirmAction({
              title: `Delete visitor ${btn.dataset.name}?`,
              message: 'This permanently deletes the visitor passport and all photos uploaded by this visitor.',
              confirmLabel: 'Delete Visitor & Photos',
              danger: true,
            });
            if (!ok) return;
            try {
              const res2 = await MementoWall.apiJson(`${API_BASE}visitors.php`, {
                method: 'POST',
                body: JSON.stringify({ action: 'delete_visitor', visitor_uuid: btn.dataset.uuid }),
              });
              MementoWall.toast(res2.message, 'success');
              loadVisitors();
            } catch (err) {
              MementoWall.toast(err.message, 'error');
            }
          });
        });
      } catch (err) {
        MementoWall.toast(err.message, 'error');
      }
    }

    document.getElementById('mw-vis-modal-close')?.addEventListener('click', () => modal.classList.remove('open'));
    modal?.addEventListener('click', (e) => { if (e.target === modal) modal.classList.remove('open'); });
    searchInput.addEventListener('input', loadVisitors);
    loadVisitors();
  }

  function initEvents() {
    const form = document.getElementById('mw-event-form');
    const listWrap = document.getElementById('mw-events-list');
    const resetBtn = document.getElementById('mw-ev-reset');
    const formTitle = document.getElementById('mw-event-form-title');
    let eventsCache = [];

    function resetForm() {
      form.reset();
      document.getElementById('mw-ev-uuid').value = '';
      formTitle.textContent = 'Create New Event';
      resetBtn.style.display = 'none';
    }

    async function loadEvents() {
      try {
        const res = await MementoWall.apiJson(`${API_BASE}events.php`);
        eventsCache = res.data.events || [];
        if (eventsCache.length === 0) {
          listWrap.innerHTML = '<p style="color:var(--text-muted);">No events configured yet.</p>';
          return;
        }
        listWrap.innerHTML = eventsCache.map((ev) => `
          <div class="card" style="padding:14px 16px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
              <div>
                <strong>${MementoWall.escapeHtml(ev.name)}</strong>
                <div style="font-size:0.8rem;color:var(--text-muted);">
                  Theme: ${MementoWall.escapeHtml(ev.theme)} • ${ev.photo_count} photo(s)
                </div>
              </div>
              <span class="badge badge-${MementoWall.escapeHtml(ev.status)}">${MementoWall.escapeHtml(ev.status)}</span>
            </div>
            ${ev.description ? `<p style="margin:8px 0 0;font-size:0.84rem;color:var(--text-secondary);">${MementoWall.escapeHtml(ev.description)}</p>` : ''}
            <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;">
              <button type="button" class="btn btn-secondary btn-sm js-ev-edit" data-uuid="${MementoWall.escapeHtml(ev.event_uuid)}">Edit</button>
              <button type="button" class="btn btn-secondary btn-sm js-ev-toggle" data-uuid="${MementoWall.escapeHtml(ev.event_uuid)}">${ev.status === 'active' ? 'Deactivate' : 'Activate'}</button>
              <button type="button" class="btn btn-danger btn-sm js-ev-del" data-uuid="${MementoWall.escapeHtml(ev.event_uuid)}" data-name="${MementoWall.escapeHtml(ev.name)}">Delete</button>
            </div>
          </div>
        `).join('');

        listWrap.querySelectorAll('.js-ev-edit').forEach((btn) => {
          btn.addEventListener('click', () => {
            const ev = eventsCache.find((x) => x.event_uuid === btn.dataset.uuid);
            if (!ev) return;
            document.getElementById('mw-ev-uuid').value = ev.event_uuid;
            document.getElementById('mw-ev-name').value = ev.name;
            document.getElementById('mw-ev-theme').value = ev.theme;
            document.getElementById('mw-ev-desc').value = ev.description || '';
            document.getElementById('mw-ev-start').value = ev.start_date || '';
            document.getElementById('mw-ev-end').value = ev.end_date || '';
            document.getElementById('mw-ev-status').value = ev.status;
            formTitle.textContent = `Edit Event: ${ev.name}`;
            resetBtn.style.display = 'inline-flex';
          });
        });

        listWrap.querySelectorAll('.js-ev-toggle').forEach((btn) => {
          btn.addEventListener('click', async () => {
            try {
              const res2 = await MementoWall.apiJson(`${API_BASE}events.php`, {
                method: 'POST',
                body: JSON.stringify({ action: 'toggle', event_uuid: btn.dataset.uuid }),
              });
              MementoWall.toast(res2.message, 'success');
              loadEvents();
            } catch (err) {
              MementoWall.toast(err.message, 'error');
            }
          });
        });

        listWrap.querySelectorAll('.js-ev-del').forEach((btn) => {
          btn.addEventListener('click', async () => {
            const ok = await MementoWall.confirmAction({
              title: `Delete event "${btn.dataset.name}"?`,
              message: 'The event will be removed, while existing photos stay preserved without an event tag.',
              confirmLabel: 'Delete Event',
              danger: true,
            });
            if (!ok) return;
            try {
              const res2 = await MementoWall.apiJson(`${API_BASE}events.php`, {
                method: 'POST',
                body: JSON.stringify({ action: 'delete', event_uuid: btn.dataset.uuid }),
              });
              MementoWall.toast(res2.message, 'success');
              loadEvents();
            } catch (err) {
              MementoWall.toast(err.message, 'error');
            }
          });
        });
      } catch (err) {
        MementoWall.toast(err.message, 'error');
      }
    }

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const uuid = document.getElementById('mw-ev-uuid').value.trim();
      try {
        const res = await MementoWall.apiJson(`${API_BASE}events.php`, {
          method: 'POST',
          body: JSON.stringify({
            action: uuid ? 'update' : 'create',
            event_uuid: uuid,
            name: document.getElementById('mw-ev-name').value.trim(),
            theme: document.getElementById('mw-ev-theme').value,
            description: document.getElementById('mw-ev-desc').value.trim(),
            start_date: document.getElementById('mw-ev-start').value,
            end_date: document.getElementById('mw-ev-end').value,
            status: document.getElementById('mw-ev-status').value,
          }),
        });
        MementoWall.toast(res.message, 'success');
        resetForm();
        loadEvents();
      } catch (err) {
        MementoWall.toast(err.message, 'error');
      }
    });

    resetBtn.addEventListener('click', resetForm);
    loadEvents();
  }

  function initSettings() {
    bindRemoteCommands();
    const form = document.getElementById('mw-settings-form');
    form?.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const res = await MementoWall.apiJson(`${API_BASE}settings.php`, {
          method: 'POST',
          body: JSON.stringify({
            mode: document.getElementById('mw-set-mode').value,
            theme: document.getElementById('mw-set-theme').value,
            photo_duration: Number(document.getElementById('mw-set-duration').value),
            transition: document.getElementById('mw-set-transition').value,
            show_names: document.getElementById('mw-set-names').checked,
            show_captions: document.getElementById('mw-set-captions').checked,
            shuffle: document.getElementById('mw-set-shuffle').checked,
            loop_on: document.getElementById('mw-set-loop').checked,
            celebrate_new: document.getElementById('mw-set-celebrate').checked,
            events_enabled: document.getElementById('mw-set-events').checked,
          }),
        });
        document.documentElement.setAttribute('data-theme', res.data.settings.theme);
        MementoWall.toast(res.message, 'success');
      } catch (err) {
        MementoWall.toast(err.message, 'error');
      }
    });
  }

  return {
    initDashboard,
    initPhotos,
    initVisitors,
    initEvents,
    initSettings,
  };
})();
