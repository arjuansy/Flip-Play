/**
 * Konfigurasi terpusat Base URL API FlipPlay.
 * Urutan prioritas:
 * 1. window.__ENV__.API_BASE_URL (injeksi runtime / deployment)
 * 2. localStorage 'flipplay_api_base_url' (override opsional saat pengujian)
 * 3. Default lokal Laravel: http://127.0.0.1:8000/api
 */
export const API_BASE_URL = (
  (typeof window !== 'undefined' && window.__ENV__ && window.__ENV__.API_BASE_URL) ||
  (typeof localStorage !== 'undefined' && localStorage.getItem('flipplay_api_base_url')) ||
  'http://127.0.0.1:8000/api'
).replace(/\/+$/, '');
