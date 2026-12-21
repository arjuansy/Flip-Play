import { apiFetch } from './api.js';
import { getAuthState, renderNavigation, updateCollectionNavCount } from './auth.js';
import { escapeHtml, safeMediaUrl, showToast } from './ui.js';

let currentPage = 1;
let currentSearch = '';
let currentJenis = 'Semua';
let currentAura = 'all';
let cachedItems = [];
let cachedMeta = null;
let searchTimer = null;
let savedMediaIds = new Set();
const pendingSaveIds = new Set();

let deckItems = [];
let deckActiveIndex = 0;

const MEDIA_FORMATS = ['Film', 'Anime', 'Drama', 'Manga', 'Light Novel'];

const AURA_LABELS = {
  'high-energy': 'High Energy',
  melancholy: 'Melancholy',
  'binge-mode': 'Binge Mode',
};

const prefersReducedMotion = () =>
  typeof window !== 'undefined' &&
  window.matchMedia &&
  window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function getItemAura(item) {
  const haystack = `${item.genre || ''} ${item.jenis || ''} ${item.judul || ''} ${item.deskripsi || ''}`.toLowerCase();

  if (/(action|aksi|shonen|pertempuran|pertarungan|pedang|adventure|anime|manga)/.test(haystack) && !/(melancholy|emosi|cinta|slice of life)/.test(haystack)) {
    return 'high-energy';
  }
  if (/(fantasy|melancholy|light novel|slice of life|roh|keajaiban|emosi|cinta|surat)/.test(haystack)) {
    return 'melancholy';
  }
  return 'binge-mode';
}

function renderSkeletons(gridEl) {
  gridEl.innerHTML = Array.from({ length: 5 })
    .map(() => '<div class="skeleton skeleton-card" aria-hidden="true"></div>')
    .join('');
}

function renderCover(item) {
  const url = safeMediaUrl(item.cover_url || item.file_url);
  if (url) {
    return `<img src="${escapeHtml(url)}" alt="Poster ${escapeHtml(item.judul)}" loading="lazy">`;
  }
  return `
    <div class="media-cover-fallback">
      <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
        <polygon points="5 3 19 12 5 21 5 3"/>
      </svg>
      <span>${escapeHtml(item.jenis || 'Media')}</span>
    </div>
  `;
}

/**
 * Pilih hingga 5 konten sorotan yang sebisa mungkin mewakili kelima format media
 * (Film, Anime, Drama, Manga, Light Novel), lalu lengkapi hingga 5 item dari katalog.
 */
function selectFiveMediaHighlights(items) {
  const chosen = [];
  const usedIds = new Set();

  for (const format of MEDIA_FORMATS) {
    const match = items.find(
      (item) => (item.jenis || '').toLowerCase() === format.toLowerCase() && !usedIds.has(item.id)
    );
    if (match) {
      chosen.push(match);
      usedIds.add(match.id);
    }
  }

  for (const item of items) {
    if (chosen.length >= 5) break;
    if (!usedIds.has(item.id)) {
      chosen.push(item);
      usedIds.add(item.id);
    }
  }

  return chosen.slice(0, 5);
}

function updateHeroBackdropAndControls() {
  const backdropEl = document.querySelector('#hero-backdrop');
  const titleEl = document.querySelector('#deck-active-title');
  const indicatorEl = document.querySelector('#deck-indicator');
  const controlsEl = document.querySelector('#hero-deck-controls');

  if (deckItems.length === 0) {
    if (controlsEl) controlsEl.classList.add('hidden');
    return;
  }

  if (controlsEl) controlsEl.classList.toggle('hidden', deckItems.length <= 1);

  const activeItem = deckItems[deckActiveIndex] || deckItems[0];
  if (backdropEl && activeItem) {
    const bgUrl = safeMediaUrl(activeItem.cover_url || activeItem.file_url);
    backdropEl.innerHTML = bgUrl ? `<img src="${escapeHtml(bgUrl)}" alt="">` : '';
  }

  if (titleEl && activeItem) {
    titleEl.textContent = activeItem.judul || 'Pilihan FlipPlay';
  }
  if (indicatorEl) {
    indicatorEl.textContent = `${deckActiveIndex + 1} / ${deckItems.length}`;
  }
}

function applyDeckPositions() {
  const deckEl = document.querySelector('#hero-deck');
  if (!deckEl || deckItems.length === 0) return;

  const cards = Array.from(deckEl.querySelectorAll('.deck-card[data-deck-index]'));
  const total = cards.length;

  cards.forEach((card) => {
    const idx = Number(card.dataset.deckIndex);
    card.classList.remove('pos-left', 'pos-center', 'pos-right');
    card.style.removeProperty('--tilt-x');
    card.style.removeProperty('--tilt-y');

    if (total === 1) {
      card.classList.add('pos-center');
    } else if (total === 2) {
      card.classList.add(idx === deckActiveIndex ? 'pos-center' : 'pos-left');
    } else {
      const rel = (idx - deckActiveIndex + total) % total;
      if (rel === 0) card.classList.add('pos-center');
      else if (rel === 1) card.classList.add('pos-right');
      else card.classList.add('pos-left');
    }
  });

  updateHeroBackdropAndControls();
}

function renderHeroDeck(items) {
  const deckEl = document.querySelector('#hero-deck');
  if (!deckEl) return;

  deckItems = items.slice(0, 3);
  deckActiveIndex = deckItems.length >= 2 ? 1 : 0;

  if (deckItems.length === 0) {
    deckEl.innerHTML = `
      <div class="deck-card pos-center">
        <div class="media-cover-fallback">
          <svg width="36" height="36" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15l12-7.5-12-7.5z"/></svg>
          <span>FlipPlay</span>
        </div>
      </div>
    `;
    updateHeroBackdropAndControls();
    return;
  }

  deckEl.innerHTML = deckItems
    .map((item, idx) => {
      const metaBits = [item.jenis || 'Media', item.tahun || ''].filter(Boolean);
      const ratingBit = item.rating != null ? `<span class="rating-inline">★ ${Number(item.rating).toFixed(1)}</span>` : '';
      return `
        <button type="button" class="deck-card" data-deck-index="${idx}" aria-label="Lihat detail ${escapeHtml(item.judul)}">
          ${renderCover(item)}
          <div class="deck-card-caption">
            <div class="deck-card-meta">
              <span>${escapeHtml(metaBits.join(' '))}</span>
              ${ratingBit}
            </div>
            <h3 class="deck-card-title">${escapeHtml(item.judul)}</h3>
          </div>
        </button>
      `;
    })
    .join('');

  applyDeckPositions();

  deckEl.querySelectorAll('[data-deck-index]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const idx = Number(btn.dataset.deckIndex);
      if (deckItems[idx]) openDetailModal(deckItems[idx]);
    });

    btn.addEventListener('pointermove', (event) => {
      if (prefersReducedMotion() || !btn.classList.contains('pos-center')) return;
      const rect = btn.getBoundingClientRect();
      const x = (event.clientX - rect.left) / rect.width - 0.5;
      const y = (event.clientY - rect.top) / rect.height - 0.5;
      btn.style.setProperty('--tilt-x', `${(-y * 9).toFixed(2)}deg`);
      btn.style.setProperty('--tilt-y', `${(x * 11).toFixed(2)}deg`);
    });

    btn.addEventListener('pointerleave', () => {
      btn.style.removeProperty('--tilt-x');
      btn.style.removeProperty('--tilt-y');
    });
  });
}

function stepHeroDeck(delta) {
  if (deckItems.length <= 1) return;
  deckActiveIndex = (deckActiveIndex + delta + deckItems.length) % deckItems.length;
  applyDeckPositions();
}

function renderPerspectiveStrip(items) {
  const stripEl = document.querySelector('#perspective-strip');
  if (!stripEl) return;

  const showcase = selectFiveMediaHighlights(items);
  if (showcase.length === 0) {
    stripEl.innerHTML = '';
    return;
  }

  stripEl.innerHTML = showcase
    .map((item, idx) => {
      const ratingBit = item.rating != null ? `<span class="rating-inline">★ ${Number(item.rating).toFixed(1)}</span>` : '';
      return `
        <button type="button" class="stage-tile" data-stage-index="${idx}" aria-label="Sorotan ${escapeHtml(item.judul)}">
          <span class="stage-tile-format">${escapeHtml(item.jenis || 'Media')}</span>
          ${renderCover(item)}
          <div class="stage-tile-overlay">
            <div class="stage-tile-meta">
              <span>${escapeHtml(item.tahun || '-')}</span>
              ${ratingBit}
            </div>
            <p class="stage-tile-title">${escapeHtml(item.judul)}</p>
          </div>
        </button>
      `;
    })
    .join('');

  stripEl.querySelectorAll('[data-stage-index]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const idx = Number(btn.dataset.stageIndex);
      if (showcase[idx]) openDetailModal(showcase[idx]);
    });
  });
}

function bookmarkIconSvg(saved) {
  return saved
    ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>'
    : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>';
}

function syncBookmarkButtonsForMedia(mediaId) {
  const isSaved = savedMediaIds.has(mediaId);

  document.querySelectorAll(`[data-save-media-id="${mediaId}"]`).forEach((btn) => {
    const title = btn.dataset.mediaTitle || 'media';
    btn.classList.toggle('is-saved', isSaved);
    btn.setAttribute('aria-pressed', isSaved ? 'true' : 'false');

    if (btn.classList.contains('poster-save-btn')) {
      btn.setAttribute(
        'aria-label',
        isSaved ? `Hapus ${title} dari koleksi` : `Simpan ${title} ke koleksi`
      );
      btn.setAttribute(
        'title',
        isSaved ? 'Tersimpan di koleksi (klik untuk hapus)' : 'Simpan ke koleksi'
      );
      btn.innerHTML = bookmarkIconSvg(isSaved);
    } else if (btn.classList.contains('btn-bookmark')) {
      btn.innerHTML = `${bookmarkIconSvg(isSaved)}<span>${isSaved ? 'Tersimpan di koleksi' : 'Simpan ke koleksi'}</span>`;
    }
  });
}

async function loadUserCollectionIds() {
  const { isAuthenticated } = getAuthState();
  if (!isAuthenticated) {
    savedMediaIds = new Set();
    updateCollectionNavCount(0);
    return;
  }

  try {
    const result = await apiFetch('/collections', { skipAuthRedirect: true });
    const items = Array.isArray(result?.data) ? result.data : [];
    savedMediaIds = new Set(items.map((item) => Number(item.id)));
    updateCollectionNavCount(savedMediaIds.size);
    cachedItems.forEach((item) => syncBookmarkButtonsForMedia(Number(item.id)));
  } catch {
    // Jika gagal memuat koleksi (misalnya token kedaluwarsa saat melihat halaman publik), biarkan katalog tetap tampil
  }
}

async function toggleCollectionMedia(item) {
  const { isAuthenticated } = getAuthState();
  if (!isAuthenticated) {
    showToast('Masuk terlebih dahulu untuk menyimpan media ke koleksi pribadimu.', 'warning');
    return;
  }

  const mediaId = Number(item.id);
  if (pendingSaveIds.has(mediaId)) return;

  pendingSaveIds.add(mediaId);
  const buttons = Array.from(document.querySelectorAll(`[data-save-media-id="${mediaId}"]`));
  buttons.forEach((btn) => {
    btn.disabled = true;
  });

  const currentlySaved = savedMediaIds.has(mediaId);

  try {
    if (currentlySaved) {
      await apiFetch(`/collections/${mediaId}`, { method: 'DELETE' });
      savedMediaIds.delete(mediaId);
      if (typeof item.collection_count === 'number' && item.collection_count > 0) {
        item.collection_count -= 1;
      }
      showToast(`"${item.judul}" dihapus dari koleksi.`, 'info');
    } else {
      const response = await apiFetch('/collections', {
        method: 'POST',
        body: JSON.stringify({ media_id: mediaId }),
      });
      savedMediaIds.add(mediaId);
      if (typeof response?.data?.collection_count === 'number') {
        item.collection_count = response.data.collection_count;
      } else if (typeof item.collection_count === 'number') {
        item.collection_count += 1;
      }
      showToast(`"${item.judul}" ditambahkan ke koleksi.`, 'success');
    }

    updateCollectionNavCount(savedMediaIds.size);
    syncBookmarkButtonsForMedia(mediaId);

    const countEl = document.querySelector(`[data-modal-collector-count="${mediaId}"]`);
    if (countEl && typeof item.collection_count === 'number') {
      countEl.textContent =
        item.collection_count > 0
          ? ` • Disimpan oleh ${item.collection_count} pengguna`
          : '';
    }
  } catch (error) {
    if (error.status === 409) {
      savedMediaIds.add(mediaId);
      updateCollectionNavCount(savedMediaIds.size);
      syncBookmarkButtonsForMedia(mediaId);
      showToast(error.message || 'Media sudah ada di koleksi.', 'info');
    } else if (error.status === 404 && currentlySaved) {
      savedMediaIds.delete(mediaId);
      updateCollectionNavCount(savedMediaIds.size);
      syncBookmarkButtonsForMedia(mediaId);
      showToast(error.message || 'Media sudah tidak ada di koleksi.', 'info');
    } else {
      showToast(error.message || 'Gagal memperbarui koleksi.', 'error');
    }
  } finally {
    pendingSaveIds.delete(mediaId);
    buttons.forEach((btn) => {
      btn.disabled = false;
    });
  }
}

function openDetailModal(item) {
  const coverUrl = safeMediaUrl(item.cover_url || item.file_url);
  const auraKey = getItemAura(item);
  const auraLabel = AURA_LABELS[auraKey] || 'Binge Mode';
  const { isAuthenticated } = getAuthState();
  const mediaId = Number(item.id);
  const isSaved = savedMediaIds.has(mediaId);
  const collectorCount =
    typeof item.collection_count === 'number'
      ? item.collection_count
      : Array.isArray(item.users)
        ? item.users.length
        : 0;

  const backdrop = document.createElement('div');
  backdrop.className = 'modal-backdrop';
  backdrop.setAttribute('role', 'dialog');
  backdrop.setAttribute('aria-modal', 'true');
  backdrop.setAttribute('aria-labelledby', 'detail-modal-title');

  const metaBits = [item.jenis || 'Media', item.genre || 'Umum', item.tahun || '-'];
  const collectorText = collectorCount > 0 ? ` • Disimpan oleh ${collectorCount} pengguna` : '';

  const saveActionHtml = isAuthenticated
    ? `<button type="button" class="btn btn-secondary btn-bookmark ${isSaved ? 'is-saved' : ''}" data-save-media-id="${mediaId}" data-media-title="${escapeHtml(item.judul)}" aria-pressed="${isSaved ? 'true' : 'false'}">
        ${bookmarkIconSvg(isSaved)}
        <span>${isSaved ? 'Tersimpan di koleksi' : 'Simpan ke koleksi'}</span>
      </button>`
    : `<a href="login.html" class="btn btn-secondary btn-bookmark">
        ${bookmarkIconSvg(false)}
        <span>Masuk untuk simpan</span>
      </a>`;

  backdrop.innerHTML = `
    <div class="modal-card modal-card-wide">
      <div class="modal-header">
        <h2 id="detail-modal-title" class="panel-title">${escapeHtml(item.judul)}</h2>
        <button type="button" class="btn btn-ghost btn-icon" data-close aria-label="Tutup detail">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M18 6 6 18M6 6l12 12"/>
          </svg>
        </button>
      </div>
      <div class="modal-poster-layout">
        <div class="media-cover modal-poster-frame">
          ${renderCover(item)}
        </div>
        <div>
          <div class="studio-item-meta" style="margin-bottom:var(--space-2);">
            ${metaBits.map((bit) => `<span>${escapeHtml(bit)}</span>`).join('')}
            <span class="aura-tag">${escapeHtml(auraLabel)}</span>
            <span style="display:inline-flex;align-items:center;gap:6px;">
              <span class="status-dot ${item.is_available ? '' : 'borrowed'}" aria-hidden="true"></span>
              ${item.is_available ? 'Tersedia' : 'Dipinjam'}
            </span>
          </div>
          <div class="detail-spec-grid">
            <div class="detail-spec-item">
              <span class="detail-spec-label">Rating</span>
              <strong class="detail-spec-value">${item.rating != null ? `★ ${Number(item.rating).toFixed(1)} / 10` : 'Belum dinilai'}</strong>
            </div>
            <div class="detail-spec-item">
              <span class="detail-spec-label">Status rilis</span>
              <strong class="detail-spec-value">${escapeHtml(item.status_rilis || 'Completed')}</strong>
            </div>
            <div class="detail-spec-item">
              <span class="detail-spec-label">Format / durasi</span>
              <strong class="detail-spec-value">${escapeHtml(item.format_info || '-')}</strong>
            </div>
            <div class="detail-spec-item">
              <span class="detail-spec-label">Studio / penulis</span>
              <strong class="detail-spec-value">${escapeHtml(item.studio_author || '-')}</strong>
            </div>
          </div>
          <p style="margin:0 0 var(--space-4);color:var(--text-secondary);">
            ${escapeHtml(item.deskripsi || 'Belum ada deskripsi untuk konten ini.')}
          </p>
          <p class="form-helper" style="margin:0;">
            Kurator: ${escapeHtml(item.creator?.name || 'FlipPlay Official')}<span data-modal-collector-count="${mediaId}">${escapeHtml(collectorText)}</span>
          </p>
        </div>
      </div>
      <div class="modal-actions">
        ${saveActionHtml}
        ${
          coverUrl
            ? `<a href="${escapeHtml(coverUrl)}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">Buka poster asli</a>`
            : ''
        }
        <button type="button" class="btn btn-primary" data-close>Tutup</button>
      </div>
    </div>
  `;

  const close = () => {
    document.removeEventListener('keydown', onKey);
    backdrop.remove();
  };
  const onKey = (e) => {
    if (e.key === 'Escape') close();
  };

  backdrop.addEventListener('click', (e) => {
    if (e.target === backdrop) close();
  });
  backdrop.querySelectorAll('[data-close]').forEach((btn) => btn.addEventListener('click', close));
  backdrop.querySelector(`button[data-save-media-id="${mediaId}"]`)?.addEventListener('click', () => {
    toggleCollectionMedia(item);
  });
  document.addEventListener('keydown', onKey);
  document.body.appendChild(backdrop);
}

function renderPagination(meta) {
  const paginationEl = document.querySelector('#pagination');
  if (!paginationEl) return;
  paginationEl.innerHTML = '';

  if (!meta || meta.last_page <= 1) return;

  const prevBtn = document.createElement('button');
  prevBtn.type = 'button';
  prevBtn.className = 'btn btn-secondary';
  prevBtn.textContent = 'Sebelumnya';
  prevBtn.disabled = meta.current_page <= 1;
  prevBtn.addEventListener('click', () => loadCatalog(meta.current_page - 1));

  const status = document.createElement('span');
  status.className = 'pagination-status';
  status.setAttribute('aria-label', `Halaman ${meta.current_page} dari ${meta.last_page}`);
  status.textContent = `Halaman ${meta.current_page} / ${meta.last_page}`;

  const nextBtn = document.createElement('button');
  nextBtn.type = 'button';
  nextBtn.className = 'btn btn-secondary';
  nextBtn.textContent = 'Berikutnya';
  nextBtn.disabled = meta.current_page >= meta.last_page;
  nextBtn.addEventListener('click', () => loadCatalog(meta.current_page + 1));

  paginationEl.append(prevBtn, status, nextBtn);
}

function renderCatalogGrid() {
  const gridEl = document.querySelector('#media-grid');
  const statusEl = document.querySelector('#catalog-status');
  if (!gridEl) return;

  const filteredItems = currentAura === 'all'
    ? cachedItems
    : cachedItems.filter((item) => getItemAura(item) === currentAura);

  if (statusEl) {
    const total = cachedMeta?.total ?? cachedItems.length;
    const auraText = currentAura === 'all' ? '' : ` untuk suasana ${AURA_LABELS[currentAura]}`;
    statusEl.textContent = `Menampilkan ${filteredItems.length} dari ${total} judul${auraText}`;
  }

  if (filteredItems.length === 0) {
    gridEl.innerHTML = `
      <div class="state-card">
        <h3 class="state-title">Judul tidak ditemukan</h3>
        <p class="state-desc">Ubah kata kunci pencarian, kategori media, atau suasana untuk melihat koleksi lainnya.</p>
        <button type="button" id="reset-filter-btn" class="btn btn-secondary">Reset filter</button>
      </div>
    `;
    gridEl.querySelector('#reset-filter-btn')?.addEventListener('click', () => {
      currentSearch = '';
      currentJenis = 'Semua';
      currentAura = 'all';
      const input = document.querySelector('#search-input');
      if (input) input.value = '';
      document.querySelectorAll('.filter-pill').forEach((pill) => {
        pill.classList.toggle('active', pill.dataset.jenis === 'Semua');
      });
      document.querySelectorAll('.aura-pill').forEach((pill) => {
        pill.classList.toggle('active', pill.dataset.aura === 'all');
      });
      loadCatalog(1);
    });
    renderPagination(null);
    return;
  }

  gridEl.innerHTML = filteredItems
    .map((item, index) => {
      const auraKey = getItemAura(item);
      const auraLabel = AURA_LABELS[auraKey] || 'Binge Mode';
      const ratingInline = item.rating != null
        ? `<span class="rating-inline" aria-label="Rating ${Number(item.rating).toFixed(1)}">★ ${Number(item.rating).toFixed(1)}</span>`
        : '';
      const statusText = item.is_available ? 'Tersedia' : 'Dipinjam';
      const mediaId = Number(item.id);
      const isSaved = savedMediaIds.has(mediaId);

      return `
        <article class="poster-card" data-detail-index="${index}" tabindex="0" role="button" aria-label="Lihat detail ${escapeHtml(item.judul)}">
          <div class="media-cover">
            ${renderCover(item)}
            <button
              type="button"
              class="poster-save-btn ${isSaved ? 'is-saved' : ''}"
              data-save-media-id="${mediaId}"
              data-media-title="${escapeHtml(item.judul)}"
              aria-pressed="${isSaved ? 'true' : 'false'}"
              aria-label="${isSaved ? `Hapus ${escapeHtml(item.judul)} dari koleksi` : `Simpan ${escapeHtml(item.judul)} ke koleksi`}"
              title="${isSaved ? 'Tersimpan di koleksi (klik untuk hapus)' : 'Simpan ke koleksi'}"
            >
              ${bookmarkIconSvg(isSaved)}
            </button>
            <div class="poster-overlay">
              <div class="poster-overlay-row">
                <span>${escapeHtml(item.format_info || item.jenis || 'Media')}</span>
                <span>${escapeHtml(statusText)}</span>
              </div>
            </div>
          </div>
          <div class="poster-body">
            <div class="poster-title-row">
              <h3 class="media-title" title="${escapeHtml(item.judul)}">${escapeHtml(item.judul)}</h3>
              ${ratingInline}
            </div>
            <div class="poster-meta-line">
              <span class="poster-meta-left">
                <span class="status-dot ${item.is_available ? '' : 'borrowed'}" title="${escapeHtml(statusText)}" aria-label="${escapeHtml(statusText)}"></span>
                <span>${escapeHtml(item.jenis || 'Media')}</span>
                <span>${escapeHtml(item.tahun || '-')}</span>
                <span>${escapeHtml(item.genre || 'Umum')}</span>
              </span>
            </div>
            <div class="poster-sub-line">
              <span class="poster-studio">${escapeHtml(item.studio_author || item.creator?.name || 'FlipPlay Official')}</span>
              <span class="aura-tag">${escapeHtml(auraLabel)}</span>
            </div>
          </div>
        </article>
      `;
    })
    .join('');

  gridEl.querySelectorAll('[data-detail-index]').forEach((card) => {
    const idx = Number(card.dataset.detailIndex);
    const item = filteredItems[idx];

    const saveBtn = card.querySelector('.poster-save-btn');
    saveBtn?.addEventListener('click', (e) => {
      e.stopPropagation();
      if (item) toggleCollectionMedia(item);
    });
    saveBtn?.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.stopPropagation();
      }
    });

    const open = () => {
      if (item) openDetailModal(item);
    };
    card.addEventListener('click', open);
    card.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        open();
      }
    });
  });

  renderPagination(cachedMeta);
}

export async function loadCatalog(page = 1) {
  currentPage = page;
  const gridEl = document.querySelector('#media-grid');
  const statusEl = document.querySelector('#catalog-status');
  if (!gridEl) return;

  renderSkeletons(gridEl);
  if (statusEl) statusEl.textContent = 'Memuat katalog...';

  const params = new URLSearchParams({ page: String(page), per_page: '10' });
  if (currentSearch.trim()) params.set('search', currentSearch.trim());
  if (currentJenis && currentJenis !== 'Semua') params.set('jenis', currentJenis);

  try {
    const result = await apiFetch(`/media?${params.toString()}`, { skipAuthRedirect: true });
    cachedItems = Array.isArray(result?.data) ? result.data : [];
    cachedMeta = result?.meta || null;

    if (page === 1 && !currentSearch.trim() && currentJenis === 'Semua') {
      renderHeroDeck(cachedItems);
      renderPerspectiveStrip(cachedItems);
    }

    renderCatalogGrid();
  } catch (error) {
    if (statusEl) statusEl.textContent = 'Katalog tidak dapat dimuat.';
    gridEl.innerHTML = `
      <div class="state-card" role="alert">
        <h3 class="state-title">Katalog tidak dapat dimuat</h3>
        <p class="state-desc">${escapeHtml(error.message)}</p>
        <button type="button" id="retry-load-btn" class="btn btn-primary">Muat ulang katalog</button>
      </div>
    `;
    gridEl.querySelector('#retry-load-btn')?.addEventListener('click', () => loadCatalog(currentPage));
    showToast(error.message, 'error');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  renderNavigation('home');

  const { isCreator, isAuthenticated } = getAuthState();
  const heroCollectionBtn = document.querySelector('#hero-collection-btn');
  const heroStudioBtn = document.querySelector('#hero-studio-btn');
  const heroAuthBtn = document.querySelector('#hero-auth-btn');
  if (heroCollectionBtn) heroCollectionBtn.classList.toggle('hidden', !isAuthenticated || isCreator);
  if (heroStudioBtn) heroStudioBtn.classList.toggle('hidden', !isCreator);
  if (heroAuthBtn) heroAuthBtn.classList.toggle('hidden', isAuthenticated);

  document.querySelector('#deck-prev')?.addEventListener('click', () => stepHeroDeck(-1));
  document.querySelector('#deck-next')?.addEventListener('click', () => stepHeroDeck(1));

  const searchInput = document.querySelector('#search-input');
  searchInput?.addEventListener('input', (e) => {
    currentSearch = e.target.value;
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => loadCatalog(1), 280);
  });

  document.querySelectorAll('.filter-pill').forEach((pill) => {
    pill.addEventListener('click', () => {
      currentJenis = pill.dataset.jenis || 'Semua';
      document.querySelectorAll('.filter-pill').forEach((p) => p.classList.remove('active'));
      pill.classList.add('active');
      loadCatalog(1);
    });
  });

  document.querySelectorAll('.aura-pill').forEach((pill) => {
    pill.addEventListener('click', () => {
      currentAura = pill.dataset.aura || 'all';
      document.querySelectorAll('.aura-pill').forEach((p) => p.classList.remove('active'));
      pill.classList.add('active');
      renderCatalogGrid();
    });
  });

  const contactForm = document.querySelector('#contact-form');
  contactForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    const name = contactForm.name.value.trim();
    const email = contactForm.email.value.trim();
    const message = contactForm.message.value.trim();

    if (!name || !email || !message) {
      showToast('Lengkapi nama, email, dan pesan usulan terlebih dahulu.', 'warning');
      return;
    }

    contactForm.reset();
    showToast(`Usulan dari ${name} berhasil dikirim ke kurator FlipPlay.`, 'success');
  });

  loadUserCollectionIds();
  loadCatalog(1);
});
