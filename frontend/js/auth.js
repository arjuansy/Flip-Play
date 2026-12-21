import { API_BASE_URL } from './config.js';
import { apiFetch } from './api.js';
import { escapeHtml, initTheme, toggleTheme } from './ui.js';

export function getAuthState() {
  const token = localStorage.getItem('token');
  const role = localStorage.getItem('userRole') || '';
  const name = localStorage.getItem('userName') || '';
  const email = localStorage.getItem('userEmail') || '';
  const isAuthenticated = Boolean(token);
  const isCreator = isAuthenticated && (role === 'creator' || role === 'admin');

  return { token, role, name, email, isAuthenticated, isCreator };
}

export function saveAuthSession(result) {
  if (result?.token) {
    localStorage.setItem('token', result.token);
  }
  if (result?.user) {
    localStorage.setItem('userRole', result.user.role || 'user');
    localStorage.setItem('userName', result.user.name || '');
    localStorage.setItem('userEmail', result.user.email || '');
  }
}

export function clearAuthSession() {
  localStorage.removeItem('token');
  localStorage.removeItem('userRole');
  localStorage.removeItem('userName');
  localStorage.removeItem('userEmail');
}

/**
 * Login memakai fetch langsung (sesuai Modul 6 Bab 2.1):
 * response auth mengembalikan properti flat: { message, user, token }.
 */
export async function login(email, password) {
  let response;
  try {
    response = await fetch(`${API_BASE_URL}/auth/login`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ email, password }),
    });
  } catch (networkErr) {
    const error = new Error(
      'Gagal terhubung ke server API. Pastikan backend Laravel berjalan.'
    );
    error.status = 0;
    error.cause = networkErr;
    throw error;
  }

  const result = await response.json().catch(() => ({}));
  if (!response.ok) {
    const error = new Error(result.message || 'Login gagal. Periksa email dan password.');
    error.status = response.status;
    error.body = result;
    throw error;
  }

  saveAuthSession(result);
  return result;
}

/**
 * Registrasi publik hanya mengirim name, email, dan password.
 * Role selalu ditetapkan di server sebagai 'user' (sesuai Modul 5 & Modul 6).
 */
export async function register({ name, email, password }) {
  let response;
  try {
    response = await fetch(`${API_BASE_URL}/auth/register`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ name, email, password }),
    });
  } catch (networkErr) {
    const error = new Error(
      'Gagal terhubung ke server API. Pastikan backend Laravel berjalan.'
    );
    error.status = 0;
    error.cause = networkErr;
    throw error;
  }

  const result = await response.json().catch(() => ({}));
  if (!response.ok) {
    const error = new Error(result.message || 'Registrasi gagal.');
    error.status = response.status;
    error.body = result;
    throw error;
  }

  saveAuthSession(result);
  return result;
}

export async function getProfile() {
  const result = await apiFetch('/auth/me');
  if (result?.user) {
    localStorage.setItem('userRole', result.user.role || 'user');
    localStorage.setItem('userName', result.user.name || '');
    localStorage.setItem('userEmail', result.user.email || '');
    if (typeof result.user.collection_count === 'number') {
      updateCollectionNavCount(result.user.collection_count);
    }
  }
  return result?.user || null;
}

/**
 * Logout dibungkus try...finally agar token tetap dihapus di client
 * meskipun request ke endpoint /auth/logout gagal (misalnya token sudah kedaluwarsa).
 */
export async function logout() {
  try {
    await apiFetch('/auth/logout', { method: 'POST', skipAuthRedirect: true });
  } catch {
    // Tetap bersihkan sesi client di blok finally
  } finally {
    clearAuthSession();
    sessionStorage.setItem('flipplay_auth_notice', 'Kamu telah berhasil logout dari FlipPlay.');
    sessionStorage.setItem('flipplay_auth_notice_type', 'success');
    window.location.href = 'login.html';
  }
}

/**
 * Route Guard untuk halaman khusus pengguna terautentikasi (misalnya Koleksi Saya):
 * - Belum login -> redirect ke login.html dengan pesan jelas
 */
export function guardAuthRoute(
  message = 'Silakan masuk terlebih dahulu untuk membuka koleksi pribadimu.'
) {
  const { isAuthenticated } = getAuthState();

  if (!isAuthenticated) {
    sessionStorage.setItem('flipplay_auth_notice', message);
    sessionStorage.setItem('flipplay_auth_notice_type', 'warning');
    window.location.replace('login.html?reason=unauthenticated');
    return false;
  }

  return true;
}

/**
 * Route Guard untuk halaman Creator Studio:
 * - Belum login -> redirect ke login.html dengan pesan jelas
 * - Role user -> redirect ke login.html dengan pesan akses terbatas creator/admin
 */
export function guardCreatorRoute() {
  const { isAuthenticated, isCreator, role } = getAuthState();

  if (!isAuthenticated) {
    sessionStorage.setItem(
      'flipplay_auth_notice',
      'Silakan login dengan akun Creator untuk mengakses Creator Studio.'
    );
    sessionStorage.setItem('flipplay_auth_notice_type', 'warning');
    window.location.replace('login.html?reason=unauthenticated');
    return false;
  }

  if (!isCreator) {
    sessionStorage.setItem(
      'flipplay_auth_notice',
      `Akses ditolak: akun dengan role "${role}" tidak dapat membuka Creator Studio. Login menggunakan akun Creator.`
    );
    sessionStorage.setItem('flipplay_auth_notice_type', 'danger');
    window.location.replace('login.html?reason=forbidden');
    return false;
  }

  return true;
}

/**
 * Menyesuaikan elemen navigasi (desktop & mobile) berdasarkan role pengguna yang login.
 * Menu Creator Studio TIDAK ditampilkan sama sekali kepada guest maupun role user.
 */
export function renderNavigation(activePage = 'home') {
  initTheme();
  const { isAuthenticated, isCreator, name, role } = getAuthState();

  const collectionMenuEl = document.querySelector('#collection-menu');
  const mobileCollectionEl = document.querySelector('#mobile-collection-menu');
  const creatorMenuEl = document.querySelector('#creator-studio-menu');
  const mobileCreatorEl = document.querySelector('#mobile-creator-menu');

  if (collectionMenuEl) {
    collectionMenuEl.classList.toggle('hidden', !isAuthenticated);
    collectionMenuEl.classList.toggle('active', activePage === 'collection');
    if (activePage === 'collection') {
      collectionMenuEl.setAttribute('aria-current', 'page');
    }
  }
  if (mobileCollectionEl) {
    mobileCollectionEl.classList.toggle('hidden', !isAuthenticated);
    mobileCollectionEl.classList.toggle('active', activePage === 'collection');
    if (activePage === 'collection') {
      mobileCollectionEl.setAttribute('aria-current', 'page');
    }
  }

  if (creatorMenuEl) {
    creatorMenuEl.classList.toggle('hidden', !isCreator);
    creatorMenuEl.classList.toggle('active', activePage === 'studio');
  }
  if (mobileCreatorEl) {
    mobileCreatorEl.classList.toggle('hidden', !isCreator);
    mobileCreatorEl.classList.toggle('active', activePage === 'studio');
  }

  const navActionsEl = document.querySelector('#nav-auth-actions');
  if (navActionsEl) {
    if (isAuthenticated) {
      const safeName = escapeHtml(name || 'Pengguna');
      const safeRole = escapeHtml(role || 'user');
      navActionsEl.innerHTML = `
        <div class="user-pill" title="${safeName}">
          <span>${safeName}</span>
          <span class="role-badge ${safeRole}">${safeRole}</span>
        </div>
        <button type="button" id="logout-btn" class="btn btn-secondary">Keluar</button>
      `;
      navActionsEl.querySelector('#logout-btn')?.addEventListener('click', () => logout());
    } else {
      navActionsEl.innerHTML = `
        <a href="login.html" class="btn btn-ghost">Masuk</a>
        <a href="register.html" class="btn btn-primary">Daftar</a>
      `;
    }
  }

  const mobileAuthEl = document.querySelector('#mobile-auth-link');
  if (mobileAuthEl) {
    if (isAuthenticated) {
      mobileAuthEl.innerHTML = `
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
        <span>Keluar</span>
      `;
      mobileAuthEl.addEventListener('click', (e) => {
        e.preventDefault();
        logout();
      });
    } else {
      mobileAuthEl.setAttribute('href', 'login.html');
    }
  }

  document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    btn.addEventListener('click', toggleTheme);
  });
}

export function updateCollectionNavCount(count) {
  const badgeEl = document.querySelector('#collection-nav-count');
  if (!badgeEl) return;
  const numericCount = Number(count) || 0;
  if (numericCount > 0) {
    badgeEl.textContent = String(numericCount);
    badgeEl.classList.remove('hidden');
  } else {
    badgeEl.textContent = '';
    badgeEl.classList.add('hidden');
  }
}

export function consumeAuthNotice() {
  const message = sessionStorage.getItem('flipplay_auth_notice');
  const type = sessionStorage.getItem('flipplay_auth_notice_type') || 'warning';
  if (message) {
    sessionStorage.removeItem('flipplay_auth_notice');
    sessionStorage.removeItem('flipplay_auth_notice_type');
    return { message, type };
  }
  return null;
}
