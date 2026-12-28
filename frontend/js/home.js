import { apiFetch } from './api.js';
import { getAuthState, renderNavigation } from './auth.js';
import { escapeHtml, safeMediaUrl, setButtonLoading, showConfirmModal, showToast } from './ui.js';

let currentPage = 1;
let savedMediaIds = new Set();
let myRatingsMap = new Map();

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

function renderMyRatingBadge(mediaId) {
  const myRating = myRatingsMap.get(Number(mediaId));
  if (!myRating) return '';
  const score = Number(myRating.score);
  const label = myRating.score_label || getScoreLabel(score);
  return `<span class="rating-inline" aria-label="Rating saya ${score} dari 5 (${escapeHtml(label)})">★ ${score}/5</span>`;
}

async function syncSavedCollection() {
  const { isAuthenticated } = getAuthState();
  if (!isAuthenticated) {
    savedMediaIds = new Set();
    return;
  }
  try {
    const result = await apiFetch('/koleksi', { skipAuthRedirect: true });
    const items = Array.isArray(result?.data) ? result.data : [];
    savedMediaIds = new Set(items.map((item) => item.id));
  } catch {
    savedMediaIds = new Set();
  }
}

async function syncMyRatings() {
  const { isAuthenticated } = getAuthState();
  if (!isAuthenticated) {
    myRatingsMap = new Map();
    return;
  }
  try {
    const result = await apiFetch('/ratings', { skipAuthRedirect: true });
    const ratings = Array.isArray(result?.data) ? result.data : [];
    myRatingsMap = new Map(ratings.map((r) => [Number(r.media_id), r]));
  } catch {
    myRatingsMap = new Map();
  }
}

let currentSearch = '';
let currentJenis = 'Semua';
let currentAura = 'all';
let cachedItems = [];
let cachedMeta = null;
let searchTimer = null;

const AURA_LABELS = {
  'high-energy': 'High Energy',
  melancholy: 'Melancholy',
  'binge-mode': 'Binge Mode',
};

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

function formatRatingDate(isoString) {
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

function renderSkeletons(gridEl) {
  gridEl.innerHTML = Array.from({ length: 6 })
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

function renderHeroDeck(items) {
  const deckEl = document.querySelector('#hero-deck');
  const backdropEl = document.querySelector('#hero-backdrop');
  if (!deckEl) return;

  const featured = items.slice(0, 3);
  if (backdropEl && featured[0]) {
    const bgUrl = safeMediaUrl(featured[0].cover_url || featured[0].file_url);
    backdropEl.innerHTML = bgUrl ? `<img src="${escapeHtml(bgUrl)}" alt="">` : '';
  }

  if (featured.length === 0) {
    deckEl.innerHTML = `
      <div class="deck-card pos-center">
        <div class="media-cover-fallback">
          <svg width="36" height="36" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15l12-7.5-12-7.5z"/></svg>
          <span>FlipPlay</span>
        </div>
      </div>
    `;
    return;
  }

  const positions = featured.length === 1
    ? ['pos-center']
    : featured.length === 2
      ? ['pos-left', 'pos-center']
      : ['pos-left', 'pos-center', 'pos-right'];

  deckEl.innerHTML = featured
    .map((item, idx) => {
      const metaBits = [item.jenis || 'Media', item.tahun || ''].filter(Boolean);
      const ratingBit = renderMyRatingBadge(item.id);
      return `
        <button type="button" class="deck-card ${positions[idx]}" data-deck-index="${idx}" aria-label="Lihat detail ${escapeHtml(item.judul)}">
          ${renderCover(item)}
          <div class="deck-card-caption">
            <div class="deck-card-meta">
              ${metaBits.map((b) => `<span>${escapeHtml(b)}</span>`).join('')}
              ${ratingBit}
            </div>
            <h3 class="deck-card-title">${escapeHtml(item.judul)}</h3>
          </div>
        </button>
      `;
    })
    .join('');

  deckEl.querySelectorAll('[data-deck-index]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const idx = Number(btn.dataset.deckIndex);
      if (featured[idx]) openDetailModal(featured[idx]);
    });
  });
}

function renderPerspectiveStrip(items) {
  const stripEl = document.querySelector('#perspective-strip');
  if (!stripEl) return;

  const showcase = items.slice(0, 5);
  if (showcase.length === 0) {
    stripEl.innerHTML = '';
    return;
  }

  stripEl.innerHTML = showcase
    .map((item, idx) => {
      const ratingBit = renderMyRatingBadge(item.id);
      return `
        <button type="button" class="stage-tile" data-stage-index="${idx}" aria-label="Sorotan ${escapeHtml(item.judul)}">
          ${renderCover(item)}
          <div class="stage-tile-overlay">
            <div class="stage-tile-meta">
              <span>${escapeHtml(item.jenis || 'Media')}</span>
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

function renderScorePickerButtons(selectedScore = 0) {
  return RATING_SCALE.map(({ value, label }) => {
    const isActive = value === Number(selectedScore);
    return `
      <button type="button" class="rating-score-btn${isActive ? ' active' : ''}" data-score-value="${value}" aria-pressed="${isActive ? 'true' : 'false'}">
        <span class="rating-score-num">${value}</span>
        <span class="rating-score-text">${escapeHtml(label)}</span>
      </button>
    `;
  }).join('');
}

function initModalRatingSection(backdrop, item) {
  const container = backdrop.querySelector('#modal-rating-section');
  const specRatingEl = backdrop.querySelector('#detail-spec-my-rating');
  if (!container) return;

  const { isAuthenticated } = getAuthState();

  const updateSpecRating = (ratingObj) => {
    if (!specRatingEl) return;
    if (!isAuthenticated) {
      specRatingEl.textContent = 'Masuk untuk menilai';
      return;
    }
    if (!ratingObj) {
      specRatingEl.textContent = 'Belum dinilai';
      return;
    }
    const label = ratingObj.score_label || getScoreLabel(ratingObj.score);
    specRatingEl.textContent = `★ ${Number(ratingObj.score)} / 5 (${label})`;
  };

  if (!isAuthenticated) {
    updateSpecRating(null);
    container.innerHTML = `
      <div class="rating-section-head">
        <h3 class="rating-section-title">Rating saya</h3>
      </div>
      <div class="role-notice-box rating-guest-box">
        <span>Masuk terlebih dahulu untuk memberi, melihat, mengubah, atau menghapus rating milikmu (skala 1–5).</span>
        <a href="login.html">Masuk sekarang</a>
      </div>
    `;
    return;
  }

  let myRating = null;
  let selectedScore = 0;

  const refreshVisibleCards = () => {
    if (currentPage === 1 && !currentSearch.trim() && currentJenis === 'Semua') {
      renderHeroDeck(cachedItems);
      renderPerspectiveStrip(cachedItems);
    }
    renderCatalogGrid();
  };

  const renderSection = () => {
    updateSpecRating(myRating);
    const selectedText = selectedScore
      ? `★ ${selectedScore} / 5 (${getScoreLabel(selectedScore)})`
      : 'Pilih nilai 1–5';

    const existingCard = myRating
      ? `
        <div class="rating-card is-mine">
          <div class="rating-card-head">
            <div class="rating-card-author">
              <strong>Rating tersimpan milikmu</strong>
              <span class="rating-mine-tag">${escapeHtml(myRating.score_label || getScoreLabel(myRating.score))}</span>
            </div>
            <span class="rating-inline">★ ${Number(myRating.score)} / 5</span>
          </div>
          ${myRating.review ? `<p class="rating-card-review">${escapeHtml(myRating.review)}</p>` : ''}
          ${myRating.updated_at ? `<span class="rating-card-date">Diperbarui ${escapeHtml(formatRatingDate(myRating.updated_at))}</span>` : ''}
        </div>
      `
      : '<p class="form-helper" style="margin:0;">Kamu belum memberikan rating untuk media ini.</p>';

    container.innerHTML = `
      <div class="rating-section-head">
        <h3 class="rating-section-title">Rating saya</h3>
        <a href="koleksi.html#ratings" class="form-helper" style="text-decoration:underline;color:var(--text-secondary);">Lihat semua rating saya</a>
      </div>
      ${existingCard}
      <form id="media-rating-form" class="rating-form">
        <div class="rating-form-header">
          <span class="form-label">${myRating ? 'Ubah rating milikmu' : 'Berikan rating (1–5)'}</span>
          <span id="rating-selected-label" class="rating-selected-label">${escapeHtml(selectedText)}</span>
        </div>
        <div class="rating-picker" role="group" aria-label="Pilih nilai rating 1 sampai 5">
          ${renderScorePickerButtons(selectedScore)}
        </div>
        <div class="form-field">
          <label class="form-label" for="rating-review-input">Ulasan singkat (opsional)</label>
          <textarea id="rating-review-input" class="form-textarea rating-review-input" maxlength="500" rows="2" placeholder="Tulis kesan singkatmu tentang judul ini...">${escapeHtml(myRating?.review || '')}</textarea>
        </div>
        <div class="rating-form-actions">
          <button type="submit" id="rating-submit-btn" class="btn btn-primary">
            ${myRating ? 'Perbarui rating' : 'Kirim rating'}
          </button>
          ${
            myRating
              ? '<button type="button" id="rating-delete-btn" class="btn btn-danger">Hapus rating</button>'
              : ''
          }
        </div>
      </form>
    `;

    container.querySelectorAll('[data-score-value]').forEach((btn) => {
      btn.addEventListener('click', () => {
        selectedScore = Number(btn.dataset.scoreValue);
        container.querySelectorAll('[data-score-value]').forEach((other) => {
          const isMatch = Number(other.dataset.scoreValue) === selectedScore;
          other.classList.toggle('active', isMatch);
          other.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });
        const label = container.querySelector('#rating-selected-label');
        if (label) label.textContent = `★ ${selectedScore} / 5 (${getScoreLabel(selectedScore)})`;
      });
    });

    const form = container.querySelector('#media-rating-form');
    form?.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (!Number.isInteger(selectedScore) || selectedScore < 1 || selectedScore > 5) {
        showToast('Pilih nilai rating bilangan bulat dari 1 (Sangat Buruk) sampai 5 (Sangat Baik).', 'warning');
        return;
      }

      const submitBtn = container.querySelector('#rating-submit-btn');
      const reviewInput = container.querySelector('#rating-review-input');
      const reviewVal = reviewInput ? reviewInput.value.trim() : '';
      const isEdit = Boolean(myRating);

      setButtonLoading(submitBtn, true, isEdit ? 'Memperbarui...' : 'Menyimpan...');
      try {
        const res = await apiFetch(`/media/${item.id}/ratings`, {
          method: isEdit ? 'PATCH' : 'POST',
          body: JSON.stringify({ score: selectedScore, review: reviewVal || null }),
        });
        if (res?.data) {
          myRatingsMap.set(Number(item.id), res.data);
        }
        showToast(
          isEdit ? `Rating untuk "${item.judul}" berhasil diperbarui.` : `Rating untuk "${item.judul}" berhasil disimpan.`,
          'success'
        );
        await fetchMyMediaRating();
        refreshVisibleCards();
      } catch (error) {
        if (error.status !== 401) {
          showToast(error.message || 'Gagal menyimpan rating.', 'error');
        }
      } finally {
        setButtonLoading(submitBtn, false);
      }
    });

    const deleteBtn = container.querySelector('#rating-delete-btn');
    deleteBtn?.addEventListener('click', async () => {
      const confirmed = await showConfirmModal({
        title: 'Hapus rating?',
        message: `Rating milikmu untuk "${item.judul}" akan dihapus secara permanen.`,
        confirmText: 'Ya, hapus rating',
        danger: true,
      });
      if (!confirmed) return;

      setButtonLoading(deleteBtn, true, 'Menghapus...');
      try {
        await apiFetch(`/media/${item.id}/ratings`, { method: 'DELETE' });
        myRatingsMap.delete(Number(item.id));
        showToast(`Rating untuk "${item.judul}" berhasil dihapus.`, 'success');
        selectedScore = 0;
        await fetchMyMediaRating();
        refreshVisibleCards();
      } catch (error) {
        if (error.status !== 401) {
          showToast(error.message || 'Gagal menghapus rating.', 'error');
        }
      } finally {
        setButtonLoading(deleteBtn, false);
      }
    });
  };

  const fetchMyMediaRating = async () => {
    try {
      const res = await apiFetch(`/media/${item.id}/ratings`);
      myRating = res?.my_rating || (Array.isArray(res?.data) ? res.data[0] || null : null);
      if (myRating) {
        myRatingsMap.set(Number(item.id), myRating);
      } else {
        myRatingsMap.delete(Number(item.id));
      }
      selectedScore = myRating ? Number(myRating.score) : 0;
      renderSection();
    } catch (error) {
      if (error.status !== 401) {
        container.innerHTML = `
          <div class="rating-section-head">
            <h3 class="rating-section-title">Rating saya</h3>
          </div>
          <p class="form-helper" style="margin:0;">Gagal memuat rating: ${escapeHtml(error.message)}</p>
        `;
      }
    }
  };

  fetchMyMediaRating();
}

function openDetailModal(item) {
  const coverUrl = safeMediaUrl(item.cover_url || item.file_url);
  const auraKey = getItemAura(item);
  const auraLabel = AURA_LABELS[auraKey] || 'Binge Mode';

  const backdrop = document.createElement('div');
  backdrop.className = 'modal-backdrop';
  backdrop.setAttribute('role', 'dialog');
  backdrop.setAttribute('aria-modal', 'true');
  backdrop.setAttribute('aria-labelledby', 'detail-modal-title');

  const metaBits = [item.jenis || 'Media', item.genre || 'Umum', item.tahun || '-'];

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
          </div>
          <div class="detail-spec-grid">
            <div class="detail-spec-item">
              <span class="detail-spec-label">Rating saya</span>
              <strong id="detail-spec-my-rating" class="detail-spec-value">Memuat...</strong>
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
            Kurator: ${escapeHtml(item.creator?.name || 'FlipPlay Official')}
          </p>
        </div>
      </div>

      <section id="modal-rating-section" class="rating-section" aria-label="Rating pribadi untuk media ini">
        <p class="form-helper" style="margin:0;">Memuat rating pribadimu...</p>
      </section>

      <div class="modal-actions">
        <button type="button" id="modal-toggle-collection-btn" class="btn ${savedMediaIds.has(item.id) ? 'btn-danger' : 'btn-secondary'}">
          ${savedMediaIds.has(item.id) ? 'Hapus dari koleksi' : 'Simpan ke koleksi'}
        </button>
        ${
          coverUrl
            ? `<a href="${escapeHtml(coverUrl)}" target="_blank" rel="noopener noreferrer" class="btn btn-ghost">Buka URL cover</a>`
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

  const toggleColBtn = backdrop.querySelector('#modal-toggle-collection-btn');
  toggleColBtn?.addEventListener('click', async () => {
    const { isAuthenticated } = getAuthState();
    if (!isAuthenticated) {
      showToast('Silakan login terlebih dahulu untuk menyimpan ke koleksi.', 'info');
      window.location.href = 'login.html';
      return;
    }

    const isSaved = savedMediaIds.has(item.id);
    setButtonLoading(toggleColBtn, true, isSaved ? 'Menghapus...' : 'Menyimpan...');
    try {
      if (isSaved) {
        await apiFetch(`/koleksi/${item.id}`, { method: 'DELETE' });
        savedMediaIds.delete(item.id);
        toggleColBtn.className = 'btn btn-secondary';
        toggleColBtn.dataset.originalHtml = 'Simpan ke koleksi';
        toggleColBtn.textContent = 'Simpan ke koleksi';
        showToast(`"${item.judul}" dihapus dari koleksi.`, 'success');
      } else {
        await apiFetch(`/koleksi/${item.id}`, { method: 'POST' });
        savedMediaIds.add(item.id);
        toggleColBtn.className = 'btn btn-danger';
        toggleColBtn.dataset.originalHtml = 'Hapus dari koleksi';
        toggleColBtn.textContent = 'Hapus dari koleksi';
        showToast(`"${item.judul}" disimpan ke koleksi pribadimu.`, 'success');
      }
    } catch (error) {
      if (error.status !== 401) {
        showToast(error.message || 'Gagal memperbarui koleksi.', 'error');
      }
    } finally {
      setButtonLoading(toggleColBtn, false);
    }
  });

  document.addEventListener('keydown', onKey);
  document.body.appendChild(backdrop);

  initModalRatingSection(backdrop, item);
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
    const auraText = currentAura === 'all' ? '' : ` — ${AURA_LABELS[currentAura]}`;
    statusEl.textContent = `Menampilkan ${filteredItems.length} dari ${total} judul${auraText}`;
  }

  if (filteredItems.length === 0) {
    gridEl.innerHTML = `
      <div class="state-card">
        <h3 class="state-title">Judul tidak ditemukan</h3>
        <p class="state-desc">Ubah kata kunci pencarian, kategori, atau suasana untuk melihat koleksi lainnya.</p>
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
      syncSavedCollection();
      syncMyRatings();
      loadCatalog(1);
    });
    renderPagination(null);
    return;
  }

  gridEl.innerHTML = filteredItems
    .map((item, index) => {
      const auraKey = getItemAura(item);
      const auraLabel = AURA_LABELS[auraKey] || 'Binge Mode';
      const ratingInline = renderMyRatingBadge(item.id);
      return `
        <article class="poster-card" data-detail-index="${index}" tabindex="0" role="button" aria-label="Lihat detail ${escapeHtml(item.judul)}">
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
              <span class="aura-tag">${escapeHtml(auraLabel)}</span>
            </div>
          </div>
        </article>
      `;
    })
    .join('');

  gridEl.querySelectorAll('[data-detail-index]').forEach((card) => {
    const open = () => {
      const idx = Number(card.dataset.detailIndex);
      if (filteredItems[idx]) openDetailModal(filteredItems[idx]);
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
    if (statusEl) statusEl.textContent = '';
    gridEl.innerHTML = `
      <div class="state-card" role="alert">
        <h3 class="state-title">Gagal memuat katalog</h3>
        <p class="state-desc">${escapeHtml(error.message)}</p>
        <button type="button" id="retry-load-btn" class="btn btn-primary">Coba lagi</button>
      </div>
    `;
    gridEl.querySelector('#retry-load-btn')?.addEventListener('click', () => loadCatalog(currentPage));
    showToast(error.message, 'error');
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  renderNavigation('home');

  const { isCreator, isAuthenticated } = getAuthState();
  const heroStudioBtn = document.querySelector('#hero-studio-btn');
  const heroAuthBtn = document.querySelector('#hero-auth-btn');
  if (heroStudioBtn) heroStudioBtn.classList.toggle('hidden', !isCreator);
  if (heroAuthBtn) heroAuthBtn.classList.toggle('hidden', isAuthenticated);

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
    showToast(`Terima kasih, ${name}. Usulan karya berhasil dikirim ke kurator FlipPlay.`, 'success');
  });

  await Promise.all([syncSavedCollection(), syncMyRatings()]);
  loadCatalog(1);
});
