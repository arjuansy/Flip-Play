import { API_BASE_URL } from './config.js';

/**
 * Penanganan global saat token kedaluwarsa atau tidak valid (401 Unauthorized).
 * Membersihkan seluruh sesi lokal dan mengalihkan pengguna ke halaman login dengan pesan jelas.
 */
export function handleExpiredSession(
  message = 'Sesi kamu telah berakhir atau token tidak valid. Silakan login kembali.'
) {
  localStorage.removeItem('token');
  localStorage.removeItem('userRole');
  localStorage.removeItem('userName');
  localStorage.removeItem('userEmail');

  sessionStorage.setItem('flipplay_auth_notice', message);
  sessionStorage.setItem('flipplay_auth_notice_type', 'warning');

  const isLoginPage = window.location.pathname.endsWith('login.html');
  if (!isLoginPage) {
    window.location.href = 'login.html?reason=expired';
  }
}

/**
 * Pembungkus terpusat (apiFetch) untuk seluruh request ke Laravel REST API.
 * - Otomatis menyusun URL dari API_BASE_URL
 * - Otomatis melampirkan header Authorization: Bearer <token>
 * - Otomatis mengelola Content-Type (tidak menimpa header saat body adalah FormData)
 * - Otomatis menangani 401 (sesi berakhir), 403, 422, 204, dan error jaringan
 */
export async function apiFetch(endpoint, options = {}) {
  const token = localStorage.getItem('token');
  const { skipAuthRedirect = false, headers: customHeaders = {}, ...fetchOptions } = options;

  const headers = {
    Accept: 'application/json',
    ...customHeaders,
  };

  if (!(fetchOptions.body instanceof FormData) && fetchOptions.body && !headers['Content-Type']) {
    headers['Content-Type'] = 'application/json';
  }

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  let response;
  try {
    response = await fetch(`${API_BASE_URL}${endpoint}`, {
      ...fetchOptions,
      headers,
    });
  } catch (networkErr) {
    const error = new Error(
      'Gagal terhubung ke server API. Pastikan backend Laravel berjalan dan konfigurasi CORS sudah sesuai.'
    );
    error.status = 0;
    error.cause = networkErr;
    throw error;
  }

  if (response.status === 401 && !skipAuthRedirect) {
    const errorBody = await response.json().catch(() => null);
    handleExpiredSession(
      errorBody?.message || 'Sesi kamu telah berakhir atau token tidak valid. Silakan login kembali.'
    );
    const error = new Error(errorBody?.message || 'Sesi berakhir, silakan login ulang.');
    error.status = 401;
    error.body = errorBody;
    throw error;
  }

  if (!response.ok) {
    const errorBody = await response.json().catch(() => null);
    let fallbackMessage = 'Terjadi kesalahan pada server.';
    if (response.status === 403) {
      fallbackMessage = 'Akses ditolak. Kamu tidak memiliki izin untuk aksi ini.';
    } else if (response.status === 404) {
      fallbackMessage = 'Data yang diminta tidak ditemukan.';
    } else if (response.status === 422) {
      fallbackMessage = 'Periksa kembali input form yang ditandai.';
    }
    const error = new Error(errorBody?.message || fallbackMessage);
    error.status = response.status;
    error.body = errorBody;
    throw error;
  }

  if (response.status === 204) {
    return null;
  }

  return response.json();
}
