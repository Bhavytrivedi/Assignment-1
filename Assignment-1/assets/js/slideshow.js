/**
 * MementoWall — Live Memory Wall Slideshow Controller
 * Supports 4 display modes, 8 themes, smooth transitions, local overrides,
 * 5-second non-blocking JSON polling, and Live Memory Arrival celebrations.
 */
(() => {
  'use strict';

  const cfg = window.MW_WALL_CONFIG || {};
  const stage = document.getElementById('mw-wall-content');
  const ambientBg = document.getElementById('mw-ambient-bg');
  const counterEl = document.getElementById('mw-wall-counter');
  const liveDot = document.getElementById('mw-live-dot');
  const liveLabel = document.getElementById('mw-live-label');
  const controlsDock = document.getElementById('mw-wall-controls');
  const arrivalBanner = document.getElementById('mw-arrival-banner');
  const confettiLayer = document.getElementById('mw-confetti-layer');
  const eventTitleEl = document.getElementById('mw-wall-event-title');

  // Controls
  const playPauseBtn = document.getElementById('mw-ctrl-play');
  const prevBtn = document.getElementById('mw-ctrl-prev');
  const nextBtn = document.getElementById('mw-ctrl-next');
  const fsBtn = document.getElementById('mw-ctrl-fullscreen');
  const hideDockBtn = document.getElementById('mw-ctrl-hide');
  const modeSel = document.getElementById('mw-ctrl-mode');
  const themeSel = document.getElementById('mw-ctrl-theme');
  const durSel = document.getElementById('mw-ctrl-duration');
  const transSel = document.getElementById('mw-ctrl-transition');
  const shuffleBtn = document.getElementById('mw-ctrl-shuffle');
  const loopBtn = document.getElementById('mw-ctrl-loop');
  const namesBtn = document.getElementById('mw-ctrl-names');
  const captionsBtn = document.getElementById('mw-ctrl-captions');
  const eventSel = document.getElementById('mw-ctrl-event');

  let photos = [];
  let order = [];
  let currentIdx = 0;
  let knownPhotoUuids = new Set();
  let hasInitialLoad = false;
  let lastSettingsVersion = null;
  let lastCommandSeq = null;
  let selectedEventUuid = '';
  let timerId = null;
  let dockIdleTimer = null;
  let dockPinnedHidden = false;

  const state = Object.assign({
    mode: 'cinematic',
    theme: 'midnight',
    photo_duration: 10,
    transition: 'fade',
    show_names: true,
    show_captions: true,
    shuffle: false,
    loop_on: true,
    celebrate_new: true,
    status: 'playing',
  }, cfg.initialSettings || {});

  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme || 'midnight');
    if (themeSel) themeSel.value = theme || 'midnight';
  }

  function syncControlUI() {
    applyTheme(state.theme);
    if (modeSel) modeSel.value = state.mode;
    if (durSel) durSel.value = String(state.photo_duration);
    if (transSel) transSel.value = state.transition;
    if (playPauseBtn) playPauseBtn.textContent = state.status === 'playing' ? 'Pause' : 'Play';
    shuffleBtn?.classList.toggle('active', !!state.shuffle);
    loopBtn?.classList.toggle('active', !!state.loop_on);
    namesBtn?.classList.toggle('active', !!state.show_names);
    captionsBtn?.classList.toggle('active', !!state.show_captions);
    updateLiveBadge();
  }

  function updateLiveBadge(offline = false) {
    if (offline) {
      liveDot.className = 'live-dot offline';
      liveLabel.textContent = 'Reconnecting...';
      return;
    }
    if (state.status === 'paused') {
      liveDot.className = 'live-dot paused';
      liveLabel.textContent = 'Paused';
    } else {
      liveDot.className = 'live-dot';
      liveLabel.textContent = `Live • ${photos.length} photo${photos.length === 1 ? '' : 's'}`;
    }
  }

  function buildOrder(preserveCurrentUuid = null) {
    const indices = photos.map((_, i) => i);
    if (state.shuffle && indices.length > 1) {
      for (let i = indices.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [indices[i], indices[j]] = [indices[j], indices[i]];
      }
    }
    order = indices;
    if (preserveCurrentUuid) {
      const foundPos = order.findIndex((idx) => photos[idx]?.photo_uuid === preserveCurrentUuid);
      currentIdx = foundPos >= 0 ? foundPos : 0;
    } else if (currentIdx >= order.length) {
      currentIdx = 0;
    }
  }

  function currentPhoto() {
    if (order.length === 0) return null;
    return photos[order[currentIdx]] || null;
  }

  function formatMetaLine(p) {
    const parts = [];
    if (p.event_name) parts.push(p.event_name);
    if (p.visitor_memory_count > 1) parts.push(`${p.visitor_memory_count} memories shared`);
    if (p.uploaded_at) {
      const dt = new Date(p.uploaded_at.replace(' ', 'T'));
      if (!Number.isNaN(dt.getTime())) {
        parts.push(dt.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }));
      }
    }
    return parts.join(' • ');
  }

  function buildStoryMetaHtml(p) {
    if (!state.show_names && !state.show_captions) return '';
    const nameHtml = state.show_names
      ? `<div class="story-visitor">${MementoWall.escapeHtml(p.visitor_name)}</div>`
      : '';
    const capHtml = (state.show_captions && p.caption)
      ? `<p class="story-caption">${MementoWall.escapeHtml(p.caption)}</p>`
      : '';
    const sub = formatMetaLine(p);
    const subHtml = sub ? `<div class="story-sub">${MementoWall.escapeHtml(sub)}</div>` : '';
    if (!nameHtml && !capHtml && !subHtml) return '';
    return `<div class="story-meta-card">${nameHtml}${capHtml}${subHtml}</div>`;
  }

  function render() {
    if (photos.length === 0) {
      ambientBg.style.backgroundImage = 'none';
      counterEl.textContent = '0 / 0';
      stage.innerHTML = `
        <div class="wall-empty">
          <h2 style="margin:0 0 8px;font-family:var(--font-display);font-size:1.8rem;">The Memory Wall is Ready</h2>
          <p style="margin:0 0 18px;color:var(--text-secondary);">
            Waiting for the first approved visitor photos to arrive. Share memories from your phone and they will appear here automatically.
          </p>
          <a class="btn btn-primary" href="${MementoWall.escapeHtml(cfg.uploadUrl || 'index.php')}">Open Visitor Upload Page</a>
        </div>
      `;
      updateLiveBadge(false);
      return;
    }

    const active = currentPhoto();
    if (!active) return;

    ambientBg.style.backgroundImage = `url("${active.url}")`;
    counterEl.textContent = `${currentIdx + 1} / ${order.length}`;
    updateLiveBadge(false);

    const animClass = `anim-${state.transition || 'fade'}`;

    if (state.mode === 'cinematic') {
      stage.innerHTML = `
        <div class="mode-cinematic ${animClass}">
          <div class="cinematic-frame">
            <img src="${MementoWall.escapeHtml(active.url)}" alt="${MementoWall.escapeHtml(active.caption || active.visitor_name)}">
          </div>
          <div class="cinematic-caption-bar">
            ${buildStoryMetaHtml(active)}
          </div>
        </div>
      `;
      return;
    }

    if (state.mode === 'collage') {
      const tiles = [];
      const count = Math.min(3, order.length);
      for (let i = 0; i < count; i++) {
        tiles.push(photos[order[(currentIdx + i) % order.length]]);
      }
      stage.innerHTML = `
        <div class="mode-collage ${animClass}">
          ${tiles.map((p, idx) => `
            <div class="collage-tile ${idx === 0 ? 'primary' : ''}">
              <img src="${MementoWall.escapeHtml(p.url)}" alt="${MementoWall.escapeHtml(p.visitor_name)}">
              ${(state.show_names || (state.show_captions && p.caption)) ? `
                <div class="tile-overlay">
                  ${state.show_names ? `<div style="font-weight:700;font-family:var(--font-display);">${MementoWall.escapeHtml(p.visitor_name)}</div>` : ''}
                  ${(state.show_captions && p.caption) ? `<div style="font-size:0.86rem;color:var(--text-secondary);">${MementoWall.escapeHtml(p.caption)}</div>` : ''}
                </div>` : ''}
            </div>
          `).join('')}
        </div>
      `;
      return;
    }

    if (state.mode === 'grid') {
      const count = Math.min(6, order.length);
      const items = [];
      for (let i = 0; i < count; i++) {
        items.push(photos[order[(currentIdx + i) % order.length]]);
      }
      stage.innerHTML = `
        <div class="mode-grid ${animClass}">
          ${items.map((p) => `
            <div class="collage-tile">
              <img src="${MementoWall.escapeHtml(p.url)}" alt="${MementoWall.escapeHtml(p.visitor_name)}">
              ${(state.show_names || (state.show_captions && p.caption)) ? `
                <div class="tile-overlay">
                  ${state.show_names ? `<div style="font-weight:700;font-size:0.95rem;">${MementoWall.escapeHtml(p.visitor_name)}</div>` : ''}
                  ${(state.show_captions && p.caption) ? `<div style="font-size:0.8rem;color:var(--text-secondary);">${MementoWall.escapeHtml(p.caption)}</div>` : ''}
                </div>` : ''}
            </div>
          `).join('')}
        </div>
      `;
      return;
    }

    // Spotlight Mode
    const railCount = Math.min(4, order.length);
    const railItems = [];
    for (let i = 0; i < railCount; i++) {
      const pos = (currentIdx + i) % order.length;
      railItems.push({ pos, photo: photos[order[pos]] });
    }
    stage.innerHTML = `
      <div class="mode-spotlight ${animClass}">
        <div class="spotlight-main">
          <img src="${MementoWall.escapeHtml(active.url)}" alt="${MementoWall.escapeHtml(active.visitor_name)}">
          <div style="position:absolute;left:18px;bottom:18px;right:18px;pointer-events:none;">
            ${buildStoryMetaHtml(active)}
          </div>
        </div>
        <div class="spotlight-rail">
          ${railItems.map((item) => `
            <div class="spotlight-thumb ${item.pos === currentIdx ? 'active' : ''}" data-pos="${item.pos}">
              <img src="${MementoWall.escapeHtml(item.photo.url)}" alt="${MementoWall.escapeHtml(item.photo.visitor_name)}">
            </div>
          `).join('')}
        </div>
      </div>
    `;
    stage.querySelectorAll('.spotlight-thumb').forEach((el) => {
      el.addEventListener('click', () => {
        currentIdx = Number(el.dataset.pos || 0);
        render();
        resetTimer();
      });
    });
  }

  function stepNext(manual = false) {
    if (order.length <= 1) return;
    if (currentIdx + 1 >= order.length) {
      if (!state.loop_on && !manual) {
        state.status = 'paused';
        syncControlUI();
        stopTimer();
        return;
      }
      currentIdx = 0;
    } else {
      currentIdx++;
    }
    render();
  }

  function stepPrev() {
    if (order.length <= 1) return;
    currentIdx = (currentIdx - 1 + order.length) % order.length;
    render();
  }

  function stopTimer() {
    if (timerId) {
      clearInterval(timerId);
      timerId = null;
    }
  }

  function resetTimer() {
    stopTimer();
    if (state.status === 'playing' && order.length > 1) {
      const ms = Math.max(3, Number(state.photo_duration) || 10) * 1000;
      timerId = setInterval(() => stepNext(false), ms);
    }
  }

  function triggerArrivalCelebration(visitorName = '') {
    if (!state.celebrate_new) return;
    const text = visitorName
      ? `A new memory from ${visitorName} has arrived!`
      : 'A new memory has arrived!';
    arrivalBanner.textContent = text;
    arrivalBanner.classList.add('visible');
    setTimeout(() => arrivalBanner.classList.remove('visible'), 4200);

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const colors = ['#60a5fa', '#8b5cf6', '#f59e0b', '#10b981', '#f472b6'];
    confettiLayer.innerHTML = '';
    for (let i = 0; i < 24; i++) {
      const piece = document.createElement('span');
      piece.className = 'confetti-piece';
      piece.style.left = `${Math.random() * 100}%`;
      piece.style.top = `${Math.random() * 10}%`;
      piece.style.background = colors[i % colors.length];
      piece.style.animationDelay = `${Math.random() * 0.45}s`;
      confettiLayer.appendChild(piece);
    }
    setTimeout(() => { confettiLayer.innerHTML = ''; }, 2800);
  }

  async function pollWall() {
    try {
      const url = selectedEventUuid
        ? `${cfg.photosEndpoint}?event=${encodeURIComponent(selectedEventUuid)}`
        : cfg.photosEndpoint;
      const res = await fetch(url, { cache: 'no-store' });
      const payload = await res.json();
      if (!res.ok || !payload.success) throw new Error('Poll failed');

      const incomingPhotos = payload.data.photos || [];
      const serverSettings = payload.data.settings || {};

      // Apply server settings whenever version changes
      if (lastSettingsVersion === null || serverSettings.version !== lastSettingsVersion) {
        const prevShuffle = state.shuffle;
        const prevDur = state.photo_duration;
        const prevStatus = state.status;
        Object.assign(state, serverSettings);
        lastSettingsVersion = serverSettings.version;
        syncControlUI();
        if (prevShuffle !== state.shuffle) {
          buildOrder(currentPhoto()?.photo_uuid);
        }
        if (prevDur !== state.photo_duration || prevStatus !== state.status) {
          resetTimer();
        }
      }

      // Execute remote admin commands (next/previous/celebrate)
      if (lastCommandSeq !== null && serverSettings.command_seq > lastCommandSeq) {
        const cmd = serverSettings.command_action;
        if (cmd === 'next') { stepNext(true); resetTimer(); }
        else if (cmd === 'previous') { stepPrev(); resetTimer(); }
        else if (cmd === 'celebrate') { triggerArrivalCelebration(); }
      }
      lastCommandSeq = serverSettings.command_seq ?? 0;

      // Detect new or removed photos without reloading the page
      const currentUuid = currentPhoto()?.photo_uuid || null;
      const incomingUuids = new Set(incomingPhotos.map((p) => p.photo_uuid));
      let newlyArrived = null;

      if (hasInitialLoad) {
        for (const p of incomingPhotos) {
          if (!knownPhotoUuids.has(p.photo_uuid)) {
            newlyArrived = p;
            break;
          }
        }
      }

      const listChanged = !hasInitialLoad
        || incomingPhotos.length !== photos.length
        || incomingPhotos.some((p, i) => photos[i]?.photo_uuid !== p.photo_uuid);

      photos = incomingPhotos;
      knownPhotoUuids = incomingUuids;

      if (listChanged) {
        buildOrder(newlyArrived ? newlyArrived.photo_uuid : currentUuid);
        render();
        resetTimer();
      } else {
        updateLiveBadge(false);
      }

      if (newlyArrived) {
        triggerArrivalCelebration(state.show_names ? newlyArrived.visitor_name : '');
      }

      hasInitialLoad = true;
    } catch (_) {
      updateLiveBadge(true);
    }
  }

  // Auto-hide controls after inactivity
  function showDockTemporarily() {
    if (dockPinnedHidden) return;
    controlsDock.classList.remove('hidden-dock');
    clearTimeout(dockIdleTimer);
    dockIdleTimer = setTimeout(() => {
      controlsDock.classList.add('hidden-dock');
    }, 4500);
  }

  document.addEventListener('mousemove', showDockTemporarily);
  document.addEventListener('touchstart', showDockTemporarily, { passive: true });
  document.addEventListener('keydown', (e) => {
    showDockTemporarily();
    if (e.key === 'ArrowRight') { stepNext(true); resetTimer(); }
    else if (e.key === 'ArrowLeft') { stepPrev(); resetTimer(); }
    else if (e.key === ' ') {
      e.preventDefault();
      state.status = state.status === 'playing' ? 'paused' : 'playing';
      syncControlUI();
      resetTimer();
    } else if (e.key.toLowerCase() === 'f') {
      fsBtn?.click();
    }
  });

  // Control Listeners
  playPauseBtn?.addEventListener('click', () => {
    state.status = state.status === 'playing' ? 'paused' : 'playing';
    syncControlUI();
    resetTimer();
  });

  prevBtn?.addEventListener('click', () => { stepPrev(); resetTimer(); });
  nextBtn?.addEventListener('click', () => { stepNext(true); resetTimer(); });

  fsBtn?.addEventListener('click', () => {
    if (!document.fullscreenElement) {
      document.documentElement.requestFullscreen?.().catch(() => {});
    } else {
      document.exitFullscreen?.().catch(() => {});
    }
  });

  hideDockBtn?.addEventListener('click', () => {
    dockPinnedHidden = true;
    controlsDock.classList.add('hidden-dock');
    MementoWall.toast('Controls hidden. Move mouse or press Space/Arrows anytime; reload or double-click to restore.', 'info');
  });

  document.addEventListener('dblclick', () => {
    dockPinnedHidden = false;
    showDockTemporarily();
  });

  modeSel?.addEventListener('change', () => { state.mode = modeSel.value; render(); });
  themeSel?.addEventListener('change', () => { state.theme = themeSel.value; applyTheme(state.theme); });
  durSel?.addEventListener('change', () => { state.photo_duration = Number(durSel.value); resetTimer(); });
  transSel?.addEventListener('change', () => { state.transition = transSel.value; render(); });

  shuffleBtn?.addEventListener('click', () => {
    state.shuffle = !state.shuffle;
    buildOrder(currentPhoto()?.photo_uuid);
    syncControlUI();
    render();
  });

  loopBtn?.addEventListener('click', () => { state.loop_on = !state.loop_on; syncControlUI(); });
  namesBtn?.addEventListener('click', () => { state.show_names = !state.show_names; syncControlUI(); render(); });
  captionsBtn?.addEventListener('click', () => { state.show_captions = !state.show_captions; syncControlUI(); render(); });

  eventSel?.addEventListener('change', () => {
    selectedEventUuid = eventSel.value;
    const selectedText = eventSel.options[eventSel.selectedIndex]?.text || 'Live Memory Wall';
    if (eventTitleEl) eventTitleEl.textContent = selectedEventUuid ? selectedText : 'All Approved Memories';
    hasInitialLoad = false;
    pollWall();
  });

  syncControlUI();
  showDockTemporarily();
  pollWall();
  setInterval(pollWall, 5000);
})();
