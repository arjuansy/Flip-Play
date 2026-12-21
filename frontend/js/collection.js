import { apiFetch } from './api.js';
import { getProfile, guardAuthRoute, renderNavigation, updateCollectionNavCount } from './auth.js';
import { escapeHtml, safeMediaUrl, showToast } from './ui.js';

let allSavedItems = [];
let visibleItems = [];
let currentJenis = 'Semua';
let currentSearch = '';
let searchTimer = null;
const pendingRemoveIds = new Set();

const SCREEN_FORMATS = new Set(['film', 'anime', 'drama']);
const PRINT_FORMATS = new Set(['manga', 'light novel']);

function formatSavedDate(isoString) {
  if (!isoString) return '';
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return '';
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  }).format(date);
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

function bookmarkFilledSvg() {
  return '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>';
}

function renderSkeletons(gridEl) {
  gridEl.innerHTML = Array.from({ length: 5 })
    .map(() => '<div class="skeleton skeleton-card" aria-hidden="true"></div>')
    .join('');
}

function updateStats(items) {
  const totalEl = document.querySelector('#stat-saved-total');
  const screenEl = document.querySelector('#stat-saved-screen');
  const printEl = document.querySelector('#stat-saved-print');

  const total = items.length;
  const screenCount = items.filter((item) => SCREEN_FORMATS.has((item.jenis || '').toLowerCase())).length;
  const printCount = items.filter((item) => PRINT_FORMATS.has((item.jenis || '').toLowerCase())).length;

  if (totalEl) totalEl.textContent = String(total);
  if (screenEl) screenEl.textContent = String(screenCount);
  if (printEl) printEl.textContent = String(printCount);
  updateCollectionNavCount(total);
}

async function removeFromCollection(item, onRemoved = null) {
  const mediaId = Number(item.id);
  if (pendingRemoveIds.has(mediaId)) return;

  pendingRemoveIds.add(mediaId);
  const buttons = Array.from(document.querySelectorAll(`[data-remove-media-id="${mediaId}"]`));
  buttons.forEach((btn) => {
    btn.disabled = true;
  });

  try {
    await apiFetch(`/collections/${mediaId}`, { method: 'DELETE' });
    allSavedItems = allSavedItems.filter((entry) => Number(entry.id) !== mediaId);
    visibleItems = visibleItems.filter((entry) => Number(entry.id) !== mediaId);
    updateStats(allSavedItems);
    renderCollectionGrid();
    showToast(`"${item.judul}" dihapus dari koleksi.`, 'info');
    if (typeof onRemoved === 'function') onRemoved();
  } catch (error) {
    showToast(error.message || 'Gagal menghapus media dari koleksi.', 'error');
  } finally {
    pendingRemoveIds.delete(mediaId);
    buttons.forEach((btn) => {
      btn.disabled = false;
    });
  }
}

function openDetailModal(item) {
  const coverUrl = safeMediaUrl(item.cover_url || item.file_url);
  const mediaId = Number(item.id);
  const savedDate = formatSavedDate(item.saved_at);
  const metaBits = [item.jenis || 'Media', item.genre || 'Umum', item.tahun || '-'];

  const backdrop = document.createElement('div');
  backdrop.className = 'modal-backdrop';
  backdrop.setAttribute('role', 'dialog');
  backdrop.setAttribute('aria-modal', 'true');
  backdrop.setAttribute('aria-labelledby', 'collection-detail-title');

  backdrop.innerHTML = `
    <div class="modal-card modal-card-wide">
      <div class="modal-header">
        <h2 id="collection-detail-title" class="panel-title">${escapeHtml(item.judul)}</h2>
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
            Kurator: ${escapeHtml(item.creator?.name || 'FlipPlay Official')}${savedDate ? ` • Disimpan ${escapeHtml(savedDate)}` : ''}
          </p>
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary btn-bookmark is-saved" data-remove-media-id="${mediaId}">
          ${bookmarkFilledSvg()}
          <span>Hapus dari koleksi</span>
        </button>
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
  backdrop.querySelector(`[data-remove-media-id="${mediaId}"]`)?.addEventListener('click', () => {
    removeFromCollection(item, close);
  });
  document.addEventListener('keydown', onKey);
  document.body.appendChild(backdrop);
}

function renderCollectionGrid() {
  const gridEl = document.querySelector('#collection-grid');
  const statusEl = document.querySelector('#collection-status');
  if (!gridEl) return;

  const isFiltering = currentJenis !== 'Semua' || currentSearch.trim() !== '';

  if (statusEl) {
    if (allSavedItems.length === 0) {
      statusEl.textContent = 'Belum ada judul yang disimpan ke koleksimu.';
    } else if (isFiltering) {
      statusEl.textContent = `Menampilkan ${visibleItems.length} dari ${allSavedItems.length} judul tersimpan`;
    } else {
      statusEl.textContent = `${allSavedItems.length} judul tersimpan di koleksimu`;
    }
  }

  if (visibleItems.length === 0) {
    if (allSavedItems.length === 0) {
      gridEl.innerHTML = `
        <div class="state-card">
          <h2 class="state-title">Koleksimu masih kosong</h2>
          <p class="state-desc">Tekan ikon simpan pada poster film, anime, drama, manga, atau light novel di katalog untuk menambahkannya ke sini.</p>
          <a href="index.html#catalog-section" class="btn btn-primary">Jelajahi katalog</a>
        </div>
      `;
    } else {
      gridEl.innerHTML = `
        <div class="state-card">
          <h2 class="state-title">Judul tidak ditemukan di koleksi</h2>
          <p class="state-desc">Ubah kata kunci pencarian atau pilih kategori media lain untuk melihat judul tersimpanmu.</p>
          <button type="button" id="reset-collection-filter-btn" class="btn btn-secondary">Reset filter</button>
        </div>
      `;
      gridEl.querySelector('#reset-collection-filter-btn')?.addEventListener('click', () => {
        currentJenis = 'Semua';
        currentSearch = '';
        const input = document.querySelector('#collection-search');
        if (input) input.value = '';
        document.querySelectorAll('.filter-pill').forEach((pill) => {
          pill.classList.toggle('active', pill.dataset.jenis === 'Semua');
        });
        loadCollection();
      });
    }
    return;
  }

  gridEl.innerHTML = visibleItems
    .map((item, index) => {
      const mediaId = Number(item.id);
      const ratingInline = item.rating != null
        ? `<span class="rating-inline" aria-label="Rating ${Number(item.rating).toFixed(1)}">★ ${Number(item.rating).toFixed(1)}</span>`
        : '';
      const statusText = item.is_available ? 'Tersedia' : 'Dipinjam';
      const savedDate = formatSavedDate(item.saved_at);

      return `
        <article class="poster-card" data-collection-index="${index}" tabindex="0" role="button" aria-label="Lihat detail ${escapeHtml(item.judul)}">
          <div class="media-cover">
            ${renderCover(item)}
            <button
              type="button"
              class="poster-save-btn is-saved"
              data-remove-media-id="${mediaId}"
              aria-pressed="true"
              aria-label="Hapus ${escapeHtml(item.judul)} dari koleksi"
              title="Hapus dari koleksi"
            >
              ${bookmarkFilledSvg()}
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
              ${savedDate ? `<span class="poster-saved-date">${escapeHtml(savedDate)}</span>` : ''}
            </div>
          </div>
        </article>
      `;
    })
    .join('');

  gridEl.querySelectorAll('[data-collection-index]').forEach((card) => {
    const idx = Number(card.dataset.collectionIndex);
    const item = visibleItems[idx];

    const removeBtn = card.querySelector('.poster-save-btn');
    removeBtn?.addEventListener('click', (e) => {
      e.stopPropagation();
      if (item) removeFromCollection(item);
    });
    removeBtn?.addEventListener('keydown', (e) => {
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
}

async function loadCollection() {
  const gridEl = document.querySelector('#collection-grid');
  const statusEl = document.querySelector('#collection-status');
  if (!gridEl) return;

  renderSkeletons(gridEl);
  if (statusEl) statusEl.textContent = 'Memuat koleksi pribadimu...';

  const params = new URLSearchParams();
  if (currentSearch.trim()) params.set('search', currentSearch.trim());
  if (currentJenis && currentJenis !== 'Semua') params.set('jenis', currentJenis);
  const query = params.toString() ? `?${params.toString()}` : '';

  try {
    const result = await apiFetch(`/collections${query}`);
    const items = Array.isArray(result?.data) ? result.data : [];
    visibleItems = items;

    if (!currentSearch.trim() && currentJenis === 'Semua') {
      allSavedItems = items;
      updateStats(allSavedItems);
    }

    renderCollectionGrid();
  } catch (error) {
    if (statusEl) statusEl.textContent = 'Koleksi tidak dapat dimuat.';
    gridEl.innerHTML = `
      <div class="state-card" role="alert">
        <h2 class="state-title">Koleksi tidak dapat dimuat</h2>
        <p class="state-desc">${escapeHtml(error.message)}</p>
        <button type="button" id="retry-collection-btn" class="btn btn-primary">Muat ulang koleksi</button>
      </div>
    `;
    gridEl.querySelector('#retry-collection-btn')?.addEventListener('click', loadCollection);
    showToast(error.message, 'error');
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  if (!guardAuthRoute()) return;

  renderNavigation('collection');

  const ownerNameEl = document.querySelector('#collection-owner-name');
  try {
    const user = await getProfile();
    if (ownerNameEl && user) {
      ownerNameEl.textContent = `${user.name} (${user.email})`;
    }
  } catch {
    return;
  }

  const searchInput = document.querySelector('#collection-search');
  searchInput?.addEventListener('input', (e) => {
    currentSearch = e.target.value;
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => loadCollection(), 260);
  });

  document.querySelectorAll('.filter-pill').forEach((pill) => {
    pill.addEventListener('click', () => {
      currentJenis = pill.dataset.jenis || 'Semua';
      document.querySelectorAll('.filter-pill').forEach((p) => p.classList.remove('active'));
      pill.classList.add('active');
      loadCollection();
    });
  });

  loadCollection();
});
