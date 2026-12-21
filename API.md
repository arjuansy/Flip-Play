# Dokumentasi Endpoint API — FlipPlay

Base URL lokal: `http://127.0.0.1:8000/api`  
Header standar untuk request JSON:
- `Accept: application/json`
- `Content-Type: application/json` *(khusus request tanpa file; untuk upload cover gunakan `multipart/form-data` via `FormData` tanpa menulis header `Content-Type` manual)*
- `Authorization: Bearer <token_jwt>` *(untuk endpoint dengan Auth = Ya)*

---

## Daftar Lengkap Endpoint

| Method | Endpoint | Auth | Role | Deskripsi |
| --- | --- | --- | --- | --- |
| `POST` | `/api/auth/register` | Tidak | Publik | Mendaftarkan akun pengguna baru; server otomatis menetapkan role `user` (tidak menerima field `role` dari client) dan mengembalikan token JWT + data user. |
| `POST` | `/api/auth/login` | Tidak | Publik | Autentikasi email & password; mengembalikan token JWT flat (`message`, `user`, `token`). |
| `GET` | `/api/auth/me` | Ya (Bearer) | Semua role terautentikasi | Mengambil profil pengguna yang sedang aktif berdasarkan token JWT. |
| `POST` | `/api/auth/logout` | Ya (Bearer) | Semua role terautentikasi | Mengakhiri sesi login dan meng-invalidate token JWT di server. |
| `GET` | `/api/media` | Tidak | Publik | Menampilkan katalog konten FlipPlay dengan pagination (`?page=1&per_page=9`), pencarian (`?search=...`), dan filter jenis (`?jenis=Film\|Anime\|Drama\|Manga\|Light Novel`). |
| `GET` | `/api/media/{media}` | Tidak | Publik | Menampilkan detail satu konten FlipPlay beserta metadata (`rating`, `status_rilis`, `studio_author`, `format_info`), URL cover (`cover_url`, `file_url`), data creator, dan koleksi pengguna. |
| `POST` | `/api/media` | Ya (Bearer) | `creator`, `admin` | Menambahkan konten FlipPlay baru di Creator Studio; mendukung upload file cover gambar via `FormData` (`cover`). |
| `PATCH` *(atau `POST` + `_method=PATCH`)* | `/api/media/{media}` | Ya (Bearer) | `creator`, `admin` | Mengubah metadata konten dan/atau mengganti file cover (gunakan `POST` + `_method=PATCH` saat mengirim `FormData`). |
| `DELETE` | `/api/media/{media}` | Ya (Bearer) | `creator`, `admin` | Menghapus konten FlipPlay beserta file cover di storage (ditolak `409` jika memiliki riwayat peminjaman). |
| `GET` | `/api/collections` | Ya (Bearer) | Semua role terautentikasi (`user`, `creator`, `admin`) | Menampilkan daftar koleksi pribadi akun yang sedang login; mendukung pencarian (`?search=...`) dan filter kategori (`?jenis=...`). |
| `POST` | `/api/collections` | Ya (Bearer) | Semua role terautentikasi (`user`, `creator`, `admin`) | Menyimpan media ke koleksi pribadi akun (`attach` pada pivot `media_user`); menolak duplikat dengan `409 Conflict` dan input tidak valid dengan `422`. |
| `DELETE` | `/api/collections/{media}` | Ya (Bearer) | Semua role terautentikasi (`user`, `creator`, `admin`) | Menghapus media dari koleksi pribadi akun (`detach` dari pivot `media_user`); mengembalikan `404` jika media tidak ada di koleksi. |
| `GET` | `/api/penggunas` | Tidak | Publik | Menampilkan daftar pengguna beserta koleksi media dan riwayat peminjamannya. |
| `POST` | `/api/penggunas` | Tidak | Publik | Menambahkan data pengguna baru. |
| `GET` | `/api/penggunas/{pengguna}` | Tidak | Publik | Menampilkan detail satu pengguna beserta koleksi dan riwayat peminjaman. |
| `POST` | `/api/penggunas/{pengguna}/media/{media}` | Tidak | Publik | Menambahkan media ke daftar koleksi pribadi pengguna. |
| `DELETE` | `/api/penggunas/{pengguna}/media/{media}` | Tidak | Publik | Menghapus media dari daftar koleksi pribadi pengguna. |
| `POST` | `/api/peminjaman` | Tidak | Publik | Meminjam media secara eksklusif (`is_available` berubah menjadi `false`). |
| `PATCH` | `/api/peminjaman/{peminjaman}/kembali` | Tidak | Publik | Mengembalikan media yang sedang dipinjam (`is_available` kembali `true`). |

---

## Contoh Request & Response Utama

### 1. `POST /api/auth/register`
> **Keamanan RBAC (Modul 5 & 6):** Field `role` tidak diterima dari request registrasi publik; server selalu menetapkan role `user`. Akun `creator` dan `admin` dibuat hanya melalui `DatabaseSeeder`.

**Request (JSON):**
```json
{
  "name": "Dina User",
  "email": "dina@flipplay.test",
  "password": "password123"
}
```

### 2. `POST /api/auth/login`
**Request (JSON):**
```json
{
  "email": "creator@flipplay.test",
  "password": "password123"
}
```
**Response (`200 OK`):**
```json
{
  "message": "Login berhasil.",
  "user": {
    "id": 2,
    "name": "FlipPlay Official",
    "email": "creator@flipplay.test",
    "role": "creator"
  },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "token_type": "bearer"
}
```

### 3. `POST /api/media` (Upload Cover dengan `FormData`)
**Request (`multipart/form-data` + Header `Authorization: Bearer <token>`):**
- `judul`: `Nebula Horizon` *(wajib, unik)*
- `jenis`: `Film` *(wajib, salah satu dari: `Film`, `Anime`, `Drama`, `Manga`, `Light Novel`)*
- `genre`: `Sci-Fi` *(opsional)*
- `tahun`: `2026` *(opsional, 1888–2100)*
- `rating`: `8.9` *(opsional, angka 0–10)*
- `status_rilis`: `Completed` *(opsional: `Ongoing`, `Completed`, `Hiatus`, `Upcoming`)*
- `studio_author`: `FlipPlay Studio` *(opsional, maks. 150 karakter)*
- `format_info`: `142 Menit` *(opsional, contoh: `169 Menit`, `24 Episode`, `12 Volume`)*
- `deskripsi`: `Karya orisinal FlipPlay Creator Studio.` *(opsional)*
- `cover`: *(File gambar JPG/PNG/WEBP, maks. 2 MB)*

**Response (`201 Created`):**
```json
{
  "data": {
    "id": 7,
    "judul": "Nebula Horizon",
    "jenis": "Film",
    "genre": "Sci-Fi",
    "tahun": 2026,
    "rating": 8.9,
    "status_rilis": "Completed",
    "studio_author": "FlipPlay Studio",
    "format_info": "142 Menit",
    "deskripsi": "Karya orisinal FlipPlay Creator Studio.",
    "is_available": true,
    "cover_path": "covers/abc123.jpg",
    "cover_url": "http://127.0.0.1:8000/storage/covers/abc123.jpg",
    "file_url": "http://127.0.0.1:8000/storage/covers/abc123.jpg",
    "creator_id": 2,
    "creator": {
      "id": 2,
      "name": "FlipPlay Official",
      "email": "creator@flipplay.test",
      "role": "creator"
    }
  }
}
```

### 4. `POST /api/media/{media}` dengan Method Spoofing (`_method=PATCH`)
Karena PHP tidak mem-parsing `multipart/form-data` pada request HTTP `PATCH`, frontend mengirim request `POST` dengan field `_method=PATCH` di dalam `FormData`. Field `cover` bersifat opsional; jika tidak dikirim, file cover lama tetap dipertahankan.

### 5. `POST /api/collections` (Simpan Media ke Koleksi Akun User)
**Request (JSON + Header `Authorization: Bearer <token>`):**
```json
{
  "media_id": 1
}
```
**Response (`201 Created`):**
```json
{
  "message": "Media berhasil ditambahkan ke koleksi.",
  "data": {
    "id": 1,
    "judul": "Interstellar",
    "jenis": "Film",
    "genre": "Sci-Fi",
    "tahun": 2014,
    "collection_count": 1,
    "saved_at": "2026-12-19T13:45:00.000000Z"
  }
}
```
Jika `media_id` sudah pernah disimpan oleh akun yang sama, server mengembalikan `409 Conflict`:
```json
{
  "message": "Media sudah ada di koleksi."
}
```

### 6. `DELETE /api/collections/{media}` (Hapus Media dari Koleksi Akun User)
**Response (`200 OK`):**
```json
{
  "message": "Media berhasil dihapus dari koleksi."
}
```

---

## Ringkasan Kode Status HTTP

| Kode Status | Arti | Contoh Kondisi di FlipPlay |
| --- | --- | --- |
| `200 OK` | Permintaan berhasil | Login, ambil katalog, update konten, hapus konten, logout. |
| `201 Created` | Resource baru berhasil dibuat | Registrasi akun baru, tambah konten Creator Studio, buat peminjaman. |
| `401 Unauthorized` | Token tidak ada, tidak valid, atau kedaluwarsa | Akses `/api/auth/me` atau `POST /api/media` tanpa token valid; frontend otomatis mengalihkan ke `login.html`. |
| `403 Forbidden` | Role tidak memiliki hak akses | Akun ber-role `user` mengirim request ke `POST/PATCH/DELETE /api/media`. |
| `404 Not Found` | Resource tidak ditemukan | Mengakses `/api/media/999999`. |
| `409 Conflict` | Konflik status data | Menambahkan media yang sama dua kali ke koleksi, menghapus media yang masih memiliki riwayat peminjaman, atau meminjam media yang sedang dipinjam. |
| `422 Unprocessable Content` | Validasi input gagal | Judul kosong/duplikat, jenis tidak valid, rating di luar 0–10, email sudah terdaftar, atau format file cover bukan gambar. |
