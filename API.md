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
| `POST` | `/api/auth/register` | Tidak *(rate-limited `10/menit`)* | Publik | Mendaftarkan akun pengguna baru; server otomatis menetapkan role `user` (tidak menerima field `role` dari client) dan mengembalikan token JWT + data user. |
| `POST` | `/api/auth/login` | Tidak *(rate-limited `10/menit`)* | Publik | Autentikasi email & password; mengembalikan token JWT flat (`message`, `user`, `token`). |
| `GET` | `/api/auth/me` | Ya (Bearer) | Semua role terautentikasi | Mengambil profil pengguna yang sedang aktif berdasarkan token JWT. |
| `POST` | `/api/auth/logout` | Ya (Bearer) | Semua role terautentikasi | Mengakhiri sesi login dan meng-invalidate token JWT di server. |
| `GET` | `/api/media` | Tidak | Publik | Menampilkan katalog konten FlipPlay dengan pagination terukur (`?page=1&per_page=10`, maks 50), pencarian (`?search=...`), dan filter jenis (`?jenis=Film\|Anime\|Drama\|Manga\|Light Novel`) tanpa mengekspos email creator. |
| `GET` | `/api/media/{media}` | Tidak | Publik | Menampilkan detail satu konten FlipPlay beserta metadata (`rating`, `status_rilis`, `studio_author`, `format_info`), URL cover (`cover_url`, `file_url`), dan nama/role creator (tanpa email). |
| `GET` | `/api/ratings` | Ya (Bearer) | Semua role terautentikasi *(pemilik)* | Menampilkan daftar seluruh rating yang pernah diberikan oleh pengguna yang sedang login (hanya milik sendiri, tanpa rata-rata/statistik). |
| `GET` | `/api/ratings/{rating}` | Ya (Bearer) | Semua role terautentikasi *(pemilik)* | Menampilkan detail satu rating milik pengguna aktif (`403` jika bukan pemilik). |
| `GET` | `/api/media/{media}/ratings` | Ya (Bearer) | Semua role terautentikasi *(pemilik)* | Menampilkan rating milik pengguna aktif pada satu media (tidak menampilkan rating pengguna lain). |
| `POST` | `/api/media/{media}/ratings` | Ya (Bearer) | Semua role terautentikasi | Memberikan rating baru bilangan bulat `1–5` (`1: Sangat Buruk`, `2: Buruk`, `3: Cukup`, `4: Baik`, `5: Sangat Baik`) + `review` opsional (`201`, `422` jika di luar 1–5/bukan bilangan bulat, `409` jika duplikat untuk kombinasi user & media yang sama). |
| `PATCH` | `/api/media/{media}/ratings` | Ya (Bearer) | Semua role terautentikasi *(pemilik)* | Mengubah nilai rating (`1–5`) & ulasan milik pengguna aktif pada suatu media (`200`, atau `404` jika belum pernah memberi rating). |
| `DELETE` | `/api/media/{media}/ratings` | Ya (Bearer) | Semua role terautentikasi *(pemilik)* | Menghapus rating milik pengguna aktif pada suatu media (`200`, atau `404` jika tidak ditemukan). |
| `PATCH` | `/api/ratings/{rating}` | Ya (Bearer) | Semua role terautentikasi *(pemilik)* | Mengubah rating berdasarkan ID rating (`200`, atau `403` jika bukan milik pengguna aktif). |
| `DELETE` | `/api/ratings/{rating}` | Ya (Bearer) | Semua role terautentikasi *(pemilik)* | Menghapus rating berdasarkan ID rating (`200`, atau `403` jika bukan milik pengguna aktif). |
| `POST` | `/api/media` | Ya (Bearer) | `creator`, `admin` | Menambahkan konten FlipPlay baru di Creator Studio; mendukung upload file cover gambar via `FormData` (`cover`). |
| `PATCH` *(atau `POST` + `_method=PATCH`)* | `/api/media/{media}` | Ya (Bearer) | `creator` *(pemilik)*, `admin` | Mengubah metadata konten milik sendiri dan/atau mengganti file cover (gunakan `POST` + `_method=PATCH` saat mengirim `FormData`). |
| `DELETE` | `/api/media/{media}` | Ya (Bearer) | `creator` *(pemilik)*, `admin` | Menghapus konten FlipPlay milik sendiri beserta file cover di storage (ditolak `403` jika bukan pemilik dan `409` jika memiliki riwayat peminjaman). |
| `GET` | `/api/koleksi` | Ya (Bearer) | Semua role terautentikasi | Menampilkan daftar koleksi pribadi milik user yang sedang login (relasi `media_pengguna`). |
| `POST` | `/api/koleksi/{media}` | Ya (Bearer) | Semua role terautentikasi | Menyimpan media ke koleksi pribadi user yang sedang login (`201`, atau `409` jika sudah tersimpan). |
| `DELETE` | `/api/koleksi/{media}` | Ya (Bearer) | Semua role terautentikasi | Menghapus media dari koleksi pribadi user yang sedang login (`200`, atau `404` jika tidak ada). |
| `GET` | `/api/penggunas` | Ya (Bearer) | Semua role terautentikasi | Menampilkan daftar pengguna beserta koleksi media dan riwayat peminjamannya. |
| `POST` | `/api/penggunas` | Ya (Bearer) | Semua role terautentikasi | Menambahkan data pengguna baru. |
| `GET` | `/api/penggunas/{pengguna}` | Ya (Bearer) | Semua role terautentikasi | Menampilkan detail satu pengguna beserta koleksi dan riwayat peminjaman. |
| `POST` | `/api/penggunas/{pengguna}/media/{media}` | Ya (Bearer) | Semua role terautentikasi | Menambahkan media ke daftar koleksi pribadi pengguna. |
| `DELETE` | `/api/penggunas/{pengguna}/media/{media}` | Ya (Bearer) | Semua role terautentikasi | Menghapus media dari daftar koleksi pribadi pengguna. |
| `POST` | `/api/peminjaman` | Ya (Bearer) | Semua role terautentikasi | Meminjam media secara eksklusif (`is_available` berubah menjadi `false`). |
| `PATCH` | `/api/peminjaman/{peminjaman}/kembali` | Ya (Bearer) | Semua role terautentikasi | Mengembalikan media yang sedang dipinjam (`is_available` kembali `true`). |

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

### 3. `POST /api/media/{media}/ratings` (Memberikan Rating Media Skala 1–5)
> Identitas pengguna diambil otomatis dari token JWT (`auth('api')->user()`). Skala nilai hanya bilangan bulat `1–5` (`1 = Sangat Buruk`, `2 = Buruk`, `3 = Cukup`, `4 = Baik`, `5 = Sangat Baik`). Setiap pengguna hanya boleh memberikan 1 rating untuk 1 media.

**Request (JSON + Header `Authorization: Bearer <token>`):**
```json
{
  "score": 5,
  "review": "Visual dan alurnya sangat berkesan."
}
```
**Response (`201 Created`):**
```json
{
  "message": "Rating berhasil disimpan.",
  "data": {
    "id": 1,
    "media_id": 1,
    "user_id": 1,
    "score": 5,
    "score_label": "Sangat Baik",
    "review": "Visual dan alurnya sangat berkesan.",
    "user": {
      "id": 1,
      "name": "Raka Pratama",
      "role": "user"
    }
  }
}
```

### 4. `POST /api/media` (Upload Cover dengan `FormData`)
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

### 5. `POST /api/media/{media}` dengan Method Spoofing (`_method=PATCH`)
Karena PHP tidak mem-parsing `multipart/form-data` pada request HTTP `PATCH`, frontend mengirim request `POST` dengan field `_method=PATCH` di dalam `FormData`. Field `cover` bersifat opsional; jika tidak dikirim, file cover lama tetap dipertahankan.

---

## Ringkasan Kode Status HTTP

| Kode Status | Arti | Contoh Kondisi di FlipPlay |
| --- | --- | --- |
| `200 OK` | Permintaan berhasil | Login, ambil katalog/rating milik sendiri, update konten/rating, hapus konten/rating, logout. |
| `201 Created` | Resource baru berhasil dibuat | Registrasi akun baru, tambah konten Creator Studio, simpan koleksi, beri rating baru. |
| `401 Unauthorized` | Token tidak ada, tidak valid, atau kedaluwarsa | Akses `/api/auth/me`, `/api/ratings`, atau `/api/media/{media}/ratings` tanpa token JWT valid. |
| `403 Forbidden` | Tidak memiliki hak akses / bukan pemilik | Akun `user` mengakses Creator Studio, atau user mencoba melihat/mengubah/menghapus rating milik user lain. |
| `404 Not Found` | Resource tidak ditemukan | Mengakses `/api/media/999999` atau mengubah/menghapus rating yang belum ada. |
| `409 Conflict` | Konflik status data | User mengirim `POST` rating duplikat untuk kombinasi pengguna dan media yang sama, atau menghapus media dengan riwayat peminjaman. |
| `422 Unprocessable Content` | Validasi input gagal | Nilai rating bukan bilangan bulat `1–5` (misalnya `0`, `6`, `3.5`, string), ulasan > 500 karakter, judul kosong/duplikat, atau format file cover bukan gambar. |
