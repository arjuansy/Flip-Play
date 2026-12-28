import { apiFetch } from './api.js';
import { getProfile, guardAuthRoute, renderNavigation } from './auth.js';
import { escapeHtml, safeMediaUrl, setButtonLoading, showConfirmModal, showToast } from './ui.js';

let collectionItems = [];
let myRatings = [];
let activeJenis = 'Semua';
let activeTab = 'collections';

const RATING_SCALE = [
  { value: 1, label: 'Sangat Buruk' },
  { value: 2, label: 'Buruk' },
  { value: 3, label: 'Cukup' },
  { value: 4, label: 'Baik' },
  { value: 5, label: 'Sangat Baik' },
];

function getScoreLabel(score) {
  const found = RATING_SCALE.find((entry) => entry.value === Number(score));
  return found ? found.label : '';
}

function getMyRatingForMedia(mediaId) {
  return myRatings.find((entry) => Number(entry.media_id) === Number(mediaId)) || null;
}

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

function formatDate(isoString) {
  if (!isoString) return '';
  try {
    return new Intl.DateTimeFormat('id-ID', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    }).format(new Date(isoString));
  } catch {
    return '';
  }
}

function renderCover(item) {
  const url = safeMediaUrl(item?.cover_url || item?.file_url);
  if (url) {
    return `<img src="${escapeHtml(url)}" alt="Poster ${escapeHtml(item?.judul || 'Media')}" loading="lazy">`;
  }
  return `
    <div class="media-cover-fallback">
      <div class="fallback-type">${escapeHtml(item?.jenis || 'Media')}</div>
      <div class="fallback-title">${escapeHtml(item?.judul || 'FlipPlay')}</div>
    </div>
  `;
}

function updateStats() {
  const totalEl = document.querySelector('#col-stat-total');
  const catEl = document.querySelector('#col-stat-categories');
  const categories = new Set(collectionItems.map((i) => i.jenis).filter(Boolean)).size;

  if (totalEl) totalEl.textContent = String(collectionItems.length);
  if (catEl) catEl.textContent = `${categories}/5`;
}

function switchTab(tabName) {
  activeTab = tabName;
  const colPanel = document.querySelector('#panel-collections');
  const ratPanel = document.querySelector('#panel-ratings');

  document.querySelectorAll('[data-view-tab]').forEach((btn) => {
    const isActive = btn.dataset.viewTab === tabName;
    btn.classList.toggle('active', isActive);
    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
  });

  if (colPanel) colPanel.classList.toggle('hidden', tabName !== 'collections');
  if (ratPanel) ratPanel.classList.toggle('hidden', tabName !== 'ratings');
}

async function removeFromCollection(item, buttonEl = null, onRemoved = null) {
  if (buttonEl) setButtonLoading(buttonEl, true, 'Menghapus...');
  try {
    await apiFetch(`/koleksi/${item.id}`, { method: 'DELETE' });
    collectionItems = collectionItems.filter((entry) => entry.id !== item.id);
    updateStats();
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

function openEditRatingModal(ratingEntry) {
  const mediaTitle = ratingEntry.media?.judul || `Media #${ratingEntry.media_id}`;
  let selectedScore = Number(ratingEntry.score) || 1;

  const backdrop = document.createElement('div');
  backdrop.className = 'modal-backdrop';
  backdrop.setAttribute('role', 'dialog');
  backdrop.setAttribute('aria-modal', 'true');
  backdrop.setAttribute('aria-labelledby', 'edit-rating-title');

  const scoreButtonsHtml = RATING_SCALE.map(({ value, label }) => {
    const isActive = value === selectedScore;
    return `
      <button type="button" class="rating-score-btn${isActive ? ' active' : ''}" data-edit-score="${value}" aria-pressed="${isActive ? 'true' : 'false'}">
        <span class="rating-score-num">${value}</span>
        <span class="rating-score-text">${escapeHtml(label)}</span>
      </button>
    `;
  }).join('');

  backdrop.innerHTML = `
    <div class="modal-card modal-card-wide">
      <div class="modal-header">
        <h2 id="edit-rating-title" class="panel-title">Ubah rating</h2>
        <button type="button" class="btn btn-ghost btn-icon" data-close aria-label="Tutup modal">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M18 6 6 18M6 6l12 12"/>
          </svg>
        </button>
      </div>
      <p class="form-helper" style="margin:0 0 var(--space-4);">
        Media: <strong style="color:var(--text-primary);">${escapeHtml(mediaTitle)}</strong>
      </p>
      <form id="edit-rating-form" class="form-stack">
        <div>
          <div class="rating-form-header">
            <span class="form-label">Nilai rating (1–5)</span>
            <span id="edit-score-label" class="rating-selected-label">★ ${selectedScore} / 5 (${escapeHtml(getScoreLabel(selectedScore))})</span>
          </div>
          <div class="rating-picker" role="group" aria-label="Pilih nilai rating baru">
            ${scoreButtonsHtml}
          </div>
        </div>
        <div class="form-field">
          <label class="form-label" for="edit-rating-review">Ulasan singkat (opsional)</label>
          <textarea id="edit-rating-review" class="form-textarea rating-review-input" maxlength="500" rows="3" placeholder="Tulis ulasan singkatmu...">${escapeHtml(ratingEntry.review || '')}</textarea>
        </div>
        <div class="modal-actions" style="margin-top:var(--space-2);">
          <button type="button" class="btn btn-secondary" data-close>Batal</button>
          <button type="submit" id="save-edit-rating-btn" class="btn btn-primary">Simpan perubahan</button>
        </div>
      </form>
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

  backdrop.querySelectorAll('[data-edit-score]').forEach((btn) => {
    btn.addEventListener('click', () => {
      selectedScore = Number(btn.dataset.editScore);
      backdrop.querySelectorAll('[data-edit-score]').forEach((other) => {
        const isMatch = Number(other.dataset.editScore) === selectedScore;
        other.classList.toggle('active', isMatch);
        other.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
      });
      const label = backdrop.querySelector('#edit-score-label');
      if (label) label.textContent = `★ ${selectedScore} / 5 (${getScoreLabel(selectedScore)})`;
    });
  });

  const form = backdrop.querySelector('#edit-rating-form');
  form?.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!Number.isInteger(selectedScore) || selectedScore < 1 || selectedScore > 5) {
      showToast('Nilai rating harus berupa bilangan bulat 1 sampai 5.', 'warning');
      return;
    }

    const saveBtn = backdrop.querySelector('#save-edit-rating-btn');
    const reviewVal = backdrop.querySelector('#edit-rating-review')?.value.trim() || '';

    setButtonLoading(saveBtn, true, 'Menyimpan...');
    try {
      const res = await apiFetch(`/ratings/${ratingEntry.id}`, {
        method: 'PATCH',
        body: JSON.stringify({ score: selectedScore, review: reviewVal || null }),
      });
      const updated = res?.data;
      if (updated) {
        myRatings = myRatings.map((r) => (r.id === ratingEntry.id ? updated : r));
      } else {
        await loadMyRatings();
      }
      renderMyRatings();
      renderCollection();
      showToast(`Rating untuk "${mediaTitle}" berhasil diperbarui.`, 'success');
      close();
    } catch (error) {
      if (error.status !== 401) {
        showToast(error.message || 'Gagal memperbarui rating.', 'error');
      }
    } finally {
      setButtonLoading(saveBtn, false);
    }
  });

  document.addEventListener('keydown', onKey);
  document.body.appendChild(backdrop);
}

async function deleteRatingEntry(ratingEntry, buttonEl = null) {
  const mediaTitle = ratingEntry.media?.judul || `Media #${ratingEntry.media_id}`;
  const scoreLabel = ratingEntry.score_label || getScoreLabel(ratingEntry.score);
  const confirmed = await showConfirmModal({
    title: 'Hapus rating?',
    message: `Rating milikmu (★ ${ratingEntry.score}/5 — ${scoreLabel}) untuk "${mediaTitle}" akan dihapus secara permanen.`,
    confirmText: 'Ya, hapus rating',
    danger: true,
  });
  if (!confirmed) return;

  if (buttonEl) setButtonLoading(buttonEl, true, 'Menghapus...');
  try {
    await apiFetch(`/ratings/${ratingEntry.id}`, { method: 'DELETE' });
    myRatings = myRatings.filter((entry) => entry.id !== ratingEntry.id);
    renderMyRatings();
    renderCollection();
    showToast(`Rating untuk "${mediaTitle}" berhasil dihapus.`, 'success');
  } catch (error) {
    if (error.status !== 401) {
      showAlert(error.message || 'Gagal menghapus rating.', 'danger');
      showToast(error.message || 'Gagal menghapus rating.', 'error');
    }
  } finally {
    if (buttonEl) setButtonLoading(buttonEl, false);
  }
}

function renderMyRatings() {
  const listEl = document.querySelector('#my-ratings-list');
  const statusEl = document.querySelector('#ratings-status');
  if (!listEl) return;

  if (statusEl) {
    statusEl.textContent = myRatings.length
      ? 'Daftar rating yang pernah kamu berikan pada media.'
      : 'Kamu belum memberikan rating pada media mana pun.';
  }

  if (myRatings.length === 0) {
    listEl.innerHTML = `
      <div class="state-card">
        <h3 class="state-title">Belum ada rating</h3>
        <p class="state-desc">Pilih media apa saja di katalog utama lalu berikan nilai rating dari 1 (Sangat Buruk) sampai 5 (Sangat Baik).</p>
        <a href="index.html" class="btn btn-primary">Jelajahi katalog</a>
      </div>
    `;
    return;
  }

  listEl.innerHTML = myRatings
    .map((entry, idx) => {
      const media = entry.media || {};
      const metaBits = [media.jenis || 'Media', media.tahun || '-', media.genre || 'Umum'];
      const updatedText = formatDate(entry.updated_at || entry.created_at);
      const scoreLabel = entry.score_label || getScoreLabel(entry.score);

      return `
        <article class="studio-item rating-history-card">
          <div class="studio-thumb">
            ${renderCover(media)}
          </div>
          <div class="studio-item-info">
            <div class="rating-history-head">
              <h3 class="studio-item-title">${escapeHtml(media.judul || `Media #${entry.media_id}`)}</h3>
              <span class="rating-inline">★ ${Number(entry.score)} / 5 · ${escapeHtml(scoreLabel)}</span>
            </div>
            <div class="studio-item-meta">
              ${metaBits.map((b) => `<span>${escapeHtml(b)}</span>`).join('')}
              ${updatedText ? `<span>Diperbarui ${escapeHtml(updatedText)}</span>` : ''}
            </div>
            ${entry.review ? `<p class="rating-card-review" style="margin-top:var(--space-2);">${escapeHtml(entry.review)}</p>` : ''}
          </div>
          <div class="studio-item-actions">
            <button type="button" class="btn btn-secondary" data-edit-rating-idx="${idx}">Ubah rating</button>
            <button type="button" class="btn btn-danger" data-delete-rating-idx="${idx}">Hapus</button>
          </div>
        </article>
      `;
    })
    .join('');

  listEl.querySelectorAll('[data-edit-rating-idx]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const entry = myRatings[Number(btn.dataset.editRatingIdx)];
      if (entry) openEditRatingModal(entry);
    });
  });

  listEl.querySelectorAll('[data-delete-rating-idx]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const entry = myRatings[Number(btn.dataset.deleteRatingIdx)];
      if (entry) deleteRatingEntry(entry, btn);
    });
  });
}

function openDetailModal(item) {
  const myRating = getMyRatingForMedia(item.id);
  const myRatingText = myRating
    ? `★ ${Number(myRating.score)} / 5 (${myRating.score_label || getScoreLabel(myRating.score)})`
    : 'Belum dinilai';

  const backdrop = document.createElement('div');
  backdrop.className = 'modal-backdrop';
  backdrop.setAttribute('role', 'dialog');
  backdrop.setAttribute('aria-modal', 'true');
  backdrop.setAttribute('aria-labelledby', 'col-detail-title');

  backdrop.innerHTML = `
    <div class="modal-card modal-card-wide">
      <div class="modal-header">
        <h2 id="col-detail-title" class="panel-title">${escapeHtml(item.judul)}</h2>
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
              <span class="detail-spec-label">Rating saya</span>
              <strong class="detail-spec-value">${escapeHtml(myRatingText)}</strong>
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
        <h3 class="state-title">${activeJenis === 'Semua' ? 'Koleksi masih kosong' : `Belum ada ${escapeHtml(activeJenis)} di koleksimu`}</h3>
        <p class="state-desc">Buka detail judul apa pun di katalog utama lalu klik <strong>Simpan ke koleksi</strong>.</p>
        <a href="index.html" class="btn btn-primary">Jelajahi katalog</a>
      </div>
    `;
    return;
  }

  gridEl.innerHTML = filtered
    .map((item, idx) => {
      const myRating = getMyRatingForMedia(item.id);
      const ratingInline = myRating
        ? `<span class="rating-inline" aria-label="Rating saya ${Number(myRating.score)} dari 5">★ ${Number(myRating.score)}/5</span>`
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
    updateStats();
    renderCollection();
  } catch (error) {
    if (error.status !== 401) {
      showAlert(error.message || 'Gagal memuat koleksi.', 'danger');
      if (gridEl) {
        gridEl.innerHTML = `
          <div class="state-card" style="grid-column:1 / -1;">
            <h3 class="state-title">Gagal memuat koleksi</h3>
            <p class="state-desc">${escapeHtml(error.message)}</p>
            <button type="button" id="retry-col-btn" class="btn btn-primary">Coba lagi</button>
          </div>
        `;
        gridEl.querySelector('#retry-col-btn')?.addEventListener('click', loadCollection);
      }
    }
  }
}

async function loadMyRatings() {
  const listEl = document.querySelector('#my-ratings-list');
  const statusEl = document.querySelector('#ratings-status');
  if (statusEl) statusEl.textContent = 'Memuat daftar rating...';

  try {
    const result = await apiFetch('/ratings');
    myRatings = Array.isArray(result?.data) ? result.data : [];
    renderMyRatings();
    renderCollection();
  } catch (error) {
    if (error.status !== 401) {
      showAlert(error.message || 'Gagal memuat daftar rating.', 'danger');
      if (listEl) {
        listEl.innerHTML = `
          <div class="state-card">
            <h3 class="state-title">Gagal memuat daftar rating</h3>
            <p class="state-desc">${escapeHtml(error.message)}</p>
            <button type="button" id="retry-ratings-btn" class="btn btn-primary">Coba lagi</button>
          </div>
        `;
        listEl.querySelector('#retry-ratings-btn')?.addEventListener('click', loadMyRatings);
      }
    }
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  if (!guardAuthRoute()) return;

  renderNavigation('collection');

  document.querySelectorAll('[data-view-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      switchTab(btn.dataset.viewTab || 'collections');
    });
  });

  document.querySelectorAll('[data-col-jenis]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activeJenis = btn.dataset.colJenis || 'Semua';
      document.querySelectorAll('[data-col-jenis]').forEach((b) => {
        b.classList.toggle('active', b === btn);
      });
      renderCollection();
    });
  });

  if (window.location.hash === '#ratings') {
    switchTab('ratings');
  }

  try {
    const user = await getProfile();
    const ownerEl = document.querySelector('#collection-owner-name');
    if (ownerEl && user) {
      ownerEl.textContent = `${user.name} (${user.role})`;
    }
    await Promise.all([loadCollection(), loadMyRatings()]);
  } catch {
    // 401 ditangani otomatis oleh apiFetch -> handleExpiredSession()
  }
});
