import { apiFetch } from './api.js';
import { getProfile, guardCreatorRoute, renderNavigation } from './auth.js';
import {
  clearFieldErrors,
  escapeHtml,
  safeMediaUrl,
  setButtonLoading,
  showConfirmModal,
  showFieldErrors,
  showToast,
} from './ui.js';

let editingMediaId = null;
let studioItems = [];

const FORMAT_HINTS = {
  Film: { studio: 'Contoh: Christopher Nolan / Syncopy', format: 'Contoh: 169 Menit' },
  Anime: { studio: 'Contoh: MAPPA / Studio Ghibli', format: 'Contoh: 24 Episode, 1 Season' },
  Drama: { studio: 'Contoh: Kang Full / Disney+', format: 'Contoh: 16 Episode' },
  Manga: { studio: 'Contoh: Takehiko Inoue / Kodansha', format: 'Contoh: 37 Volume, 327 Chapter' },
  'Light Novel': { studio: 'Contoh: Kana Akatsuki / KA Esuma Bunko', format: 'Contoh: 4 Volume' },
};

function updateFormatHints(jenis) {
  const studioInput = document.querySelector('#studio_author');
  const formatInput = document.querySelector('#format_info');
  const hint = FORMAT_HINTS[jenis];
  if (studioInput) {
    studioInput.placeholder = hint?.studio || 'Contoh: Studio Ghibli / MAPPA';
  }
  if (formatInput) {
    formatInput.placeholder = hint?.format || 'Contoh: 169 Menit / 24 Episode';
  }
}

function showStudioAlert(message, type = 'danger') {
  const alertEl = document.querySelector('#studio-alert');
  if (!alertEl) return;
  if (!message) {
    alertEl.className = 'alert hidden';
    alertEl.textContent = '';
    return;
  }
  alertEl.className = `alert alert-${type}`;
  alertEl.textContent = message;
}

function resetFormMode() {
  editingMediaId = null;
  const form = document.querySelector('#media-form');
  const formTitle = document.querySelector('#form-panel-title');
  const submitBtn = document.querySelector('#submit-media-btn');
  const cancelBtn = document.querySelector('#cancel-edit-btn');
  const previewWrap = document.querySelector('#cover-preview-wrap');
  const previewImg = document.querySelector('#cover-preview-img');
  const fileLabel = document.querySelector('#upload-file-name');

  if (form) {
    form.reset();
    clearFieldErrors(form);
  }
  updateFormatHints('');
  if (formTitle) formTitle.textContent = 'Tambah konten';
  if (submitBtn) {
    submitBtn.dataset.originalHtml = 'Publikasikan konten';
    submitBtn.innerHTML = 'Publikasikan konten';
  }
  if (cancelBtn) cancelBtn.classList.add('hidden');
  if (previewWrap) previewWrap.classList.add('hidden');
  if (previewImg) previewImg.removeAttribute('src');
  if (fileLabel) fileLabel.textContent = 'Klik atau seret gambar poster ke sini';
}

function populateEditForm(item) {
  editingMediaId = item.id;
  const form = document.querySelector('#media-form');
  const formTitle = document.querySelector('#form-panel-title');
  const submitBtn = document.querySelector('#submit-media-btn');
  const cancelBtn = document.querySelector('#cancel-edit-btn');
  const previewWrap = document.querySelector('#cover-preview-wrap');
  const previewImg = document.querySelector('#cover-preview-img');
  const fileLabel = document.querySelector('#upload-file-name');

  clearFieldErrors(form);
  form.querySelector('[name="judul"]').value = item.judul || '';
  form.querySelector('[name="jenis"]').value = item.jenis || 'Film';
  form.querySelector('[name="genre"]').value = item.genre || '';
  form.querySelector('[name="tahun"]').value = item.tahun || '';
  form.querySelector('[name="rating"]').value = item.rating ?? '';
  form.querySelector('[name="status_rilis"]').value = item.status_rilis || 'Completed';
  form.querySelector('[name="studio_author"]').value = item.studio_author || '';
  form.querySelector('[name="format_info"]').value = item.format_info || '';
  form.querySelector('[name="deskripsi"]').value = item.deskripsi || '';
  form.querySelector('[name="cover"]').value = '';
  updateFormatHints(item.jenis || '');

  const coverUrl = safeMediaUrl(item.cover_url || item.file_url);
  if (coverUrl && previewWrap && previewImg) {
    previewImg.src = coverUrl;
    previewWrap.classList.remove('hidden');
    if (fileLabel) fileLabel.textContent = 'Poster aktif terpasang. Pilih file baru jika ingin mengganti.';
  } else if (previewWrap) {
    previewWrap.classList.add('hidden');
    if (fileLabel) fileLabel.textContent = 'Klik atau seret gambar poster baru (opsional saat edit)';
  }

  if (formTitle) formTitle.textContent = `Edit konten #${item.id}`;
  if (submitBtn) {
    submitBtn.dataset.originalHtml = 'Simpan perubahan';
    submitBtn.innerHTML = 'Simpan perubahan';
  }
  if (cancelBtn) cancelBtn.classList.remove('hidden');

  form.scrollIntoView({ behavior: 'smooth', block: 'start' });
  form.querySelector('[name="judul"]').focus();
}

function updateStats(items) {
  const total = items.length;
  const withCover = items.filter((i) => Boolean(i.cover_url || i.file_url)).length;
  const categories = new Set(items.map((i) => i.jenis).filter(Boolean)).size;

  const totalEl = document.querySelector('#stat-total');
  const coverEl = document.querySelector('#stat-with-cover');
  const categoriesEl = document.querySelector('#stat-categories');

  if (totalEl) totalEl.textContent = String(total);
  if (coverEl) coverEl.textContent = `${withCover}/${total}`;
  if (categoriesEl) categoriesEl.textContent = `${categories}/5`;
}

function renderStudioList(items) {
  const listEl = document.querySelector('#studio-list');
  if (!listEl) return;

  if (items.length === 0) {
    listEl.innerHTML = `
      <div class="state-card">
        <h3 class="state-title">Belum ada konten di katalog</h3>
        <p class="state-desc">Gunakan formulir di samping untuk mengunggah konten FlipPlay pertama lengkap dengan poster cover.</p>
      </div>
    `;
    return;
  }

  listEl.innerHTML = items
    .map((item) => {
      const coverUrl = safeMediaUrl(item.cover_url || item.file_url);
      const primaryMeta = [item.jenis || 'Media', item.genre || 'Umum', item.tahun || '-'];
      const extraMeta = [
        item.rating != null ? `★ ${Number(item.rating).toFixed(1)}` : null,
        item.status_rilis || null,
        item.format_info || null,
        item.studio_author || null,
      ].filter(Boolean);

      return `
        <article class="studio-item">
          <div class="studio-thumb">
            ${
              coverUrl
                ? `<img src="${escapeHtml(coverUrl)}" alt="Poster ${escapeHtml(item.judul)}" loading="lazy">`
                : `<div class="media-cover-fallback" style="font-size:0.7rem;">${escapeHtml(item.jenis || 'Media')}</div>`
            }
          </div>
          <div class="studio-item-info">
            <h3 class="studio-item-title">${escapeHtml(item.judul)}</h3>
            <div class="studio-item-meta">
              ${primaryMeta.map((bit) => `<span>${escapeHtml(bit)}</span>`).join('')}
            </div>
            ${
              extraMeta.length
                ? `<div class="studio-item-meta" style="margin-top:4px;">${extraMeta.map((bit) => `<span>${escapeHtml(bit)}</span>`).join('')}</div>`
                : ''
            }
            ${
              coverUrl
                ? `<a href="${escapeHtml(coverUrl)}" target="_blank" rel="noopener noreferrer" class="form-helper" style="color:var(--accent-primary);display:inline-block;margin-top:6px;">Buka URL cover</a>`
                : '<span class="form-helper" style="display:inline-block;margin-top:6px;">Tanpa file cover</span>'
            }
          </div>
          <div class="studio-item-actions">
            <button type="button" class="btn btn-secondary" data-edit-id="${item.id}">Edit</button>
            <button type="button" class="btn btn-danger" data-delete-id="${item.id}">Hapus</button>
          </div>
        </article>
      `;
    })
    .join('');

  listEl.querySelectorAll('[data-edit-id]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = Number(btn.dataset.editId);
      const item = studioItems.find((m) => m.id === id);
      if (item) populateEditForm(item);
    });
  });

  listEl.querySelectorAll('[data-delete-id]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = Number(btn.dataset.deleteId);
      const item = studioItems.find((m) => m.id === id);
      if (item) handleDelete(item);
    });
  });
}

async function loadStudioMedia() {
  const listEl = document.querySelector('#studio-list');
  if (listEl) {
    listEl.innerHTML = Array.from({ length: 3 })
      .map(() => '<div class="skeleton" style="height:104px;"></div>')
      .join('');
  }

  try {
    const result = await apiFetch('/media?per_page=50');
    studioItems = Array.isArray(result?.data) ? result.data : [];
    updateStats(studioItems);
    renderStudioList(studioItems);
  } catch (error) {
    showStudioAlert(error.message, 'danger');
    if (listEl) {
      listEl.innerHTML = `
        <div class="state-card" role="alert">
          <h3 class="state-title">Gagal memuat daftar konten</h3>
          <p class="state-desc">${escapeHtml(error.message)}</p>
        </div>
      `;
    }
  }
}

async function handleSubmit(event) {
  event.preventDefault();
  const form = event.target;
  const submitBtn = form.querySelector('#submit-media-btn');

  clearFieldErrors(form);
  showStudioAlert('');
  setButtonLoading(
    submitBtn,
    true,
    editingMediaId ? 'Menyimpan perubahan...' : 'Mengunggah konten...'
  );

  try {
    const formData = new FormData(form);
    const fileInput = form.querySelector('[name="cover"]');
    if (!fileInput?.files?.length) {
      formData.delete('cover');
    }

    if (editingMediaId) {
      formData.append('_method', 'PATCH');
      await apiFetch(`/media/${editingMediaId}`, {
        method: 'POST',
        body: formData,
      });
      showToast('Konten berhasil diperbarui.', 'success');
    } else {
      await apiFetch('/media', {
        method: 'POST',
        body: formData,
      });
      showToast('Konten baru berhasil dipublikasikan ke FlipPlay.', 'success');
    }

    resetFormMode();
    await loadStudioMedia();
  } catch (error) {
    if (error.status === 422) {
      showFieldErrors(form, error.body?.errors);
      showStudioAlert(error.message || 'Terdapat kesalahan validasi pada form.', 'danger');
    } else if (error.status === 403) {
      showStudioAlert(
        error.message || 'Akses ditolak (403): akun kamu tidak memiliki izin Creator.',
        'danger'
      );
      showToast('Akses ditolak (403).', 'error');
    } else if (error.status !== 401) {
      showStudioAlert(error.message, 'danger');
      showToast(error.message, 'error');
    }
  } finally {
    setButtonLoading(submitBtn, false);
  }
}

async function handleDelete(item) {
  const confirmed = await showConfirmModal({
    title: 'Hapus konten ini?',
    message: `Konten "${item.judul}" beserta file cover-nya akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`,
    confirmLabel: 'Hapus konten',
    danger: true,
  });
  if (!confirmed) return;

  showStudioAlert('');
  try {
    await apiFetch(`/media/${item.id}`, { method: 'DELETE' });
    showToast(`Konten "${item.judul}" berhasil dihapus.`, 'success');
    if (editingMediaId === item.id) {
      resetFormMode();
    }
    await loadStudioMedia();
  } catch (error) {
    if (error.status === 403) {
      showStudioAlert('Akses ditolak (403): kamu tidak berhak menghapus konten ini.', 'danger');
    } else if (error.status === 404) {
      showToast('Konten tidak ditemukan, mungkin sudah terhapus sebelumnya.', 'warning');
      await loadStudioMedia();
    } else if (error.status === 409) {
      showStudioAlert(error.message, 'warning');
      showToast(error.message, 'warning');
    } else if (error.status !== 401) {
      showStudioAlert(error.message, 'danger');
    }
  }
}

function setupCoverPreview() {
  const fileInput = document.querySelector('#cover-input');
  const dropZone = document.querySelector('#upload-dropzone');
  const previewWrap = document.querySelector('#cover-preview-wrap');
  const previewImg = document.querySelector('#cover-preview-img');
  const fileLabel = document.querySelector('#upload-file-name');

  const updatePreview = (file) => {
    if (!file) return;
    if (fileLabel) fileLabel.textContent = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
    const reader = new FileReader();
    reader.onload = () => {
      if (previewImg && previewWrap) {
        previewImg.src = String(reader.result || '');
        previewWrap.classList.remove('hidden');
      }
    };
    reader.readAsDataURL(file);
  };

  fileInput?.addEventListener('change', (e) => {
    const file = e.target.files?.[0];
    if (file) updatePreview(file);
  });

  if (dropZone) {
    ['dragenter', 'dragover'].forEach((evt) => {
      dropZone.addEventListener(evt, (e) => {
        e.preventDefault();
        dropZone.classList.add('dragover');
      });
    });
    ['dragleave', 'drop'].forEach((evt) => {
      dropZone.addEventListener(evt, () => {
        dropZone.classList.remove('dragover');
      });
    });
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  if (!guardCreatorRoute()) return;

  renderNavigation('studio');
  setupCoverPreview();

  document.querySelector('#jenis')?.addEventListener('change', (e) => {
    updateFormatHints(e.target.value);
  });

  document.querySelector('#media-form')?.addEventListener('submit', handleSubmit);
  document.querySelector('#cancel-edit-btn')?.addEventListener('click', resetFormMode);

  try {
    const user = await getProfile();
    if (user && user.role !== 'creator' && user.role !== 'admin') {
      guardCreatorRoute();
      return;
    }
    const creatorLabel = document.querySelector('#studio-creator-name');
    if (creatorLabel && user) {
      creatorLabel.textContent = `${user.name} (${user.role})`;
    }
    await loadStudioMedia();
  } catch {
    // 401 ditangani otomatis oleh apiFetch -> handleExpiredSession()
  }
});
