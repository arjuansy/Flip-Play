import { apiFetch } from './api.js';
import { getProfile, guardAuthRoute, renderNavigation } from './auth.js';
import { escapeHtml, safeMediaUrl, setButtonLoading, showToast } from './ui.js';

let collectionItems = [];
let activeJenis = 'Semua';

function showAlert(message, type = 'danger') {
  const alertEl = document.querySelector('#collection-alert');
  if (!alertEl) return;
  if (!message) {
    alertEl.className = 'alert hidden';
    alertEl.textContent = '';
    return;
  }
  alertEl.className = `alert alert-${type}`;
  alertEl.textContent = message;
}

function renderCover(item) {
  const url = safeMediaUrl(item.cover_url || item.file_url);
  if (url) {
    return `<img src="${escapeHtml(url)}" alt="Poster ${escapeHtml(item.judul)}" loading="lazy">`;
  }
  return `
    <div class="media-cover-fallback">
      <div class="fallback-type">${escapeHtml(item.jenis || 'Media')}</div>
      <div class="fallback-title">${escapeHtml(item.judul)}</div>
    </div>
  `;
}

function updateStats(items) {
  const totalEl = document.querySelector('#col-stat-total');
  const catEl = document.querySelector('#col-stat-categories');
  const categories = new Set(items.map((i) => i.jenis).filter(Boolean)).size;
  if (totalEl) totalEl.textContent = String(items.length);
  if (catEl) catEl.textContent = `${categories}/5`;
}

async function removeFromCollection(item, buttonEl = null, onRemoved = null) {
  if (buttonEl) setButtonLoading(buttonEl, true, 'Menghapus...');
  try {
    await apiFetch(`/koleksi/${item.id}`, { method: 'DELETE' });
    collectionItems = collectionItems.filter((entry) => entry.id !== item.id);
    updateStats(collectionItems);
    renderCollection();
    showToast(`"${item.judul}" dihapus dari koleksi.`, 'success');
    if (onRemoved) onRemoved();
  } catch (error) {
    if (error.status !== 401) {
      showAlert(error.message || 'Gagal menghapus dari koleksi.', 'danger');
      showToast(error.message || 'Gagal menghapus dari koleksi.', 'error');
    }
  } finally {
    if (buttonEl) setButtonLoading(buttonEl, false);
  }
}

function openDetailModal(item) {
  const coverUrl = safeMediaUrl(item.cover_url || item.file_url);
  const backdrop = document.createElement('div');
  backdrop.className = 'modal-backdrop';
  backdrop.setAttribute('role', 'dialog');
  backdrop.setAttribute('aria-modal', 'true');
  backdrop.setAttribute('aria-labelledby', 'col-detail-title');

  backdrop.innerHTML = `
    <div class="modal-card modal-card-wide">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:var(--space-4);margin-bottom:var(--space-4);">
        <h2 id="col-detail-title" class="modal-title" style="margin:0;">${escapeHtml(item.judul)}</h2>
        <button type="button" class="btn btn-ghost btn-icon" data-close aria-label="Tutup detail">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
          </svg>
        </button>
      </div>
      <div class="modal-poster-layout">
        <div class="media-cover modal-poster-frame">
          ${renderCover(item)}
        </div>
        <div>
          <div class="detail-spec-grid">
            <div class="detail-spec-item">
              <span class="detail-spec-label">Kategori</span>
              <strong class="detail-spec-value">${escapeHtml(item.jenis || '-')}</strong>
            </div>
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
          </div>
          <p style="margin:0 0 var(--space-4);color:var(--text-secondary);">
            ${escapeHtml(item.deskripsi || 'Belum ada deskripsi untuk konten ini.')}
          </p>
        </div>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-danger" id="modal-remove-col-btn">Hapus dari koleksi</button>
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
  const removeBtn = backdrop.querySelector('#modal-remove-col-btn');
  removeBtn?.addEventListener('click', () => removeFromCollection(item, removeBtn, close));

  document.addEventListener('keydown', onKey);
  document.body.appendChild(backdrop);
}

function renderCollection() {
  const gridEl = document.querySelector('#collection-grid');
  const statusEl = document.querySelector('#collection-status');
  if (!gridEl) return;

  const filtered = activeJenis === 'Semua'
    ? collectionItems
    : collectionItems.filter((item) => item.jenis === activeJenis);

  if (statusEl) {
    statusEl.textContent = filtered.length
      ? `Menampilkan ${filtered.length} konten tersimpan${activeJenis !== 'Semua' ? ` (${activeJenis})` : ''}.`
      : 'Belum ada konten tersimpan.';
  }

  if (filtered.length === 0) {
    gridEl.innerHTML = `
      <div class="state-card" style="grid-column:1 / -1;">
        <h3>${activeJenis === 'Semua' ? 'Koleksi masih kosong' : `Belum ada ${escapeHtml(activeJenis)} di koleksimu`}</h3>
        <p>Buka detail judul apa pun di katalog utama lalu klik <strong>Simpan ke koleksi</strong>.</p>
        <a href="index.html" class="btn btn-primary">Jelajahi katalog</a>
      </div>
    `;
    return;
  }

  gridEl.innerHTML = filtered
    .map((item, idx) => {
      const ratingInline = item.rating != null
        ? `<span class="rating-inline" aria-label="Rating ${Number(item.rating).toFixed(1)}">★ ${Number(item.rating).toFixed(1)}</span>`
        : '';

      return `
        <article class="poster-card" data-col-index="${idx}" tabindex="0" role="button" aria-label="Lihat detail ${escapeHtml(item.judul)}">
          <div class="media-cover">
            ${renderCover(item)}
            <div class="poster-overlay">
              <div class="poster-overlay-row">
                <span>${escapeHtml(item.format_info || item.jenis || 'Media')}</span>
                <span>${escapeHtml(item.status_rilis || 'Completed')}</span>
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
                <span>${escapeHtml(item.jenis || 'Media')}</span>
                <span>${escapeHtml(item.tahun || '-')}</span>
                <span>${escapeHtml(item.genre || 'Umum')}</span>
              </span>
            </div>
            <div class="poster-sub-line">
              <span class="poster-studio">${escapeHtml(item.studio_author || item.creator?.name || 'FlipPlay Official')}</span>
            </div>
          </div>
        </article>
      `;
    })
    .join('');

  gridEl.querySelectorAll('[data-col-index]').forEach((card) => {
    const open = () => {
      const item = filtered[Number(card.dataset.colIndex)];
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
  showAlert('');

  if (gridEl) {
    gridEl.innerHTML = Array.from({ length: 4 })
      .map(() => '<div class="skeleton skeleton-card" aria-hidden="true"></div>')
      .join('');
  }
  if (statusEl) statusEl.textContent = 'Memuat koleksi...';

  try {
    const result = await apiFetch('/koleksi');
    collectionItems = Array.isArray(result?.data) ? result.data : [];
    updateStats(collectionItems);
    renderCollection();
  } catch (error) {
    if (error.status !== 401) {
      showAlert(error.message || 'Gagal memuat koleksi.', 'danger');
      if (gridEl) {
        gridEl.innerHTML = `
          <div class="state-card" style="grid-column:1 / -1;">
            <h3>Gagal memuat koleksi</h3>
            <p>${escapeHtml(error.message)}</p>
            <button type="button" id="retry-col-btn" class="btn btn-primary">Coba lagi</button>
          </div>
        `;
        gridEl.querySelector('#retry-col-btn')?.addEventListener('click', loadCollection);
      }
    }
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  if (!guardAuthRoute()) return;

  renderNavigation('collection');

  document.querySelectorAll('[data-col-jenis]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activeJenis = btn.dataset.colJenis || 'Semua';
      document.querySelectorAll('[data-col-jenis]').forEach((b) => {
        b.classList.toggle('active', b === btn);
      });
      renderCollection();
    });
  });

  try {
    const user = await getProfile();
    const ownerEl = document.querySelector('#collection-owner-name');
    if (ownerEl && user) {
      ownerEl.textContent = `${user.name} (${user.role})`;
    }
    await loadCollection();
  } catch {
    // 401 ditangani otomatis oleh apiFetch -> handleExpiredSession()
  }
});
