# FlipPlay — Integrasi Frontend, Autentikasi JWT, Creator Studio & Dokumentasi (Modul 6)

**FlipPlay** adalah platform katalog media digital (Film, Anime, Drama, Manga, dan Light Novel) yang mengintegrasikan **Laravel 12 REST API** dengan **Frontend JavaScript Murni (Vanilla ES Modules)**. Proyek ini melanjutkan fondasi API FlipPlay dari Modul 4–5 dan melengkapinya dengan autentikasi JWT di sisi klien, kontrol akses berbasis peran (RBAC), upload cover gambar via `FormData`, penanganan loading/error menyeluruh, dokumentasi API, serta Postman Collection.

---

## Teknologi yang Digunakan

- **Backend**: PHP 8.2+, Laravel 12, `php-open-source-saver/jwt-auth` (JWT Guard), Eloquent ORM, Laravel Storage (`public` disk), CORS middleware.
- **Database**: MySQL (atau SQLite untuk pengembangan lokal cepat).
- **Frontend**: HTML5 Semantik, CSS3 (Three-Layer Design Tokens: Primitive → Semantic → Component, Dark & Light Mode, Mobile-First Responsive), Vanilla JavaScript ES Modules (`fetch` terpusat via `apiFetch`).
- **Pengujian & Dokumentasi**: PHPUnit Feature Tests, Postman Collection v2.1, `API.md`.

---

## Akun Demo (Hasil Seeder)

Setelah menjalankan `php artisan migrate --seed`, akun demo berikut siap digunakan untuk pengujian:

| Role | Nama | Email | Password | Hak Akses |
| --- | --- | --- | --- | --- |
| `user` | Raka Pratama | `user@flipplay.test` | `password123` | Melihat katalog utama; menu Creator Studio disembunyikan & akses langsung dialihkan (Route Guard + 403 backend). |
| `creator` | FlipPlay Official | `creator@flipplay.test` | `password123` | Melihat katalog + akses penuh **Creator Studio** (tambah konten, upload cover `FormData`, edit via `_method=PATCH`, hapus konten). |
| `admin` | Admin FlipPlay | `admin@flipplay.test` | `password123` | Akses penuh katalog & Creator Studio. |

---

## Cara Instalasi & Menjalankan Backend (Laravel API)

1. **Clone repository** dan masuk ke folder proyek:
   ```bash
   git clone https://github.com/arjuansy/Flip-Play.git
   cd Flip-Play
   ```
2. **Install dependensi Composer**:
   ```bash
   composer install
   ```
3. **Salin file environment** (jangan pernah commit `.env` ke repository):
   ```bash
   cp .env.example .env
   ```
4. **Sesuaikan konfigurasi database & CORS** di `.env`:
   - Untuk MySQL lokal, buat database `flipplay` lalu isi `DB_DATABASE=flipplay`, `DB_USERNAME=root`, `DB_PASSWORD=...`.
   - Atau gunakan SQLite cepat: ubah `DB_CONNECTION=sqlite` dan buat file `database/database.sqlite`.
   - Pastikan `FRONTEND_URL` sesuai dengan alamat server frontend (default: `http://127.0.0.1:5500`).
5. **Generate App Key & JWT Secret**:
   ```bash
   php artisan key:generate
   php artisan jwt:secret
   ```
6. **Jalankan migration, seeder akun demo, dan symbolic link storage**:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
7. **Jalankan server backend Laravel**:
   ```bash
   php artisan serve
   ```
   Backend API akan aktif di `http://127.0.0.1:8000/api`.

---

## Cara Menjalankan Frontend (JavaScript Murni)

1. **Konfigurasi Base URL API**:
   - Buka `frontend/js/config.js`. Secara default `API_BASE_URL` mengarah ke `http://127.0.0.1:8000/api`.
   - Jika menggunakan Vite atau environment terpisah, salin `frontend/.env.example` menjadi `frontend/.env` dan atur `VITE_API_BASE_URL`.
2. **Jalankan server statis untuk folder `frontend/`** (wajib melalui HTTP server agar ES Modules & CORS bekerja):
   - **Opsi A — VS Code Live Server**: Klik kanan `frontend/index.html` → **Open with Live Server** (berjalan di `http://127.0.0.1:5500`).
   - **Opsi B — Python HTTP Server**:
     ```bash
     cd frontend
     python3 -m http.server 5500
     ```
     Lalu buka `http://127.0.0.1:5500/index.html` di browser.
3. **Pastikan CORS sinkron**: Jika port frontend berbeda dari `5500` / `5173` / `3000` / `8080`, tambahkan origin tersebut ke `FRONTEND_URL` di `.env` lalu jalankan `php artisan config:clear`.

---

## Struktur Folder

```text
Flip-Play/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php        # Register, Login, Me, Logout (JWT)
│   │   │   ├── MediaController.php       # CRUD Media + Upload Cover + Pagination
│   │   │   ├── PeminjamanController.php  # Peminjaman & Pengembalian Eksklusif
│   │   │   └── PenggunaController.php    # Koleksi Pengguna
│   │   ├── Middleware/
│   │   │   └── RoleMiddleware.php        # Proteksi RBAC (role:creator,admin)
│   │   ├── Requests/
│   │   │   └── StoreMediaRequest.php     # Validasi 422 POST & PATCH + Upload Image
│   │   └── Resources/
│   │       └── MediaResource.php         # Format JSON + cover_url & file_url
│   └── Models/
│       ├── User.php                      # Implements JWTSubject + role
│       └── Media.php                     # Relasi creator, penggunas, peminjamans
├── config/
│   ├── auth.php                          # Guard api -> driver jwt
│   └── cors.php                          # Konfigurasi CORS frontend <-> backend
├── database/
│   ├── migrations/                       # Tabel users(+role), media(+cover_path,creator_id), dll.
│   └── seeders/DatabaseSeeder.php        # Akun demo user/creator/admin & katalog awal
├── docs/
│   └── FlipPlay_Modul6.postman_collection.json
├── frontend/
│   ├── .env.example                      # Referensi VITE_API_BASE_URL
│   ├── design-tokens.json                # Token desain W3C (3 lapis)
│   ├── index.html                        # Halaman Utama Katalog FlipPlay
│   ├── login.html                        # Halaman Login + Quick-Fill Akun Demo
│   ├── register.html                     # Halaman Register + Pilihan Role
│   ├── creator-studio.html               # Creator Studio (Route Guard + FormData CRUD)
│   ├── css/
│   │   ├── design-tokens.css             # Primitive -> Semantic -> Component CSS Vars
│   │   └── styles.css                    # UI responsif, aksesibel, Dark/Light mode
│   └── js/
│       ├── config.js                     # Base URL API terpusat
│       ├── api.js                        # Pembungkus apiFetch + global 401 handler
│       ├── auth.js                       # Login, Register, Logout, Route Guard, Role Nav
│       ├── ui.js                         # Anti-XSS, Toast, Error per field, Modal, Loading
│       ├── home.js                       # Katalog utama, pencarian, filter, pagination
│       └── studio.js                     # CRUD Creator Studio & upload FormData
├── routes/api.php                        # Definisi seluruh rute REST API
├── tests/Feature/
│   ├── FlipPlayAuthAndCreatorTest.php    # Test JWT, RBAC 401/403, Upload & Method Spoofing
│   └── FlipPlayLoanTest.php              # Test peminjaman eksklusif Modul 4
├── API.md                                # Dokumentasi lengkap endpoint API
├── .env.example                          # Template environment backend
└── README.md                             # Panduan proyek ini
```

---

## Dokumentasi API & Pengujian Postman

- Dokumentasi lengkap tabel endpoint (**Method, Endpoint, Auth, Role, Deskripsi**) tersedia di **[API.md](API.md)**.
- File Postman Collection siap impor tersedia di **[docs/FlipPlay_Modul6.postman_collection.json](docs/FlipPlay_Modul6.postman_collection.json)**.
- Jalankan pengujian otomatis backend dengan:
  ```bash
  php artisan test
  ```

---

## Deploy Readiness Checklist (Production)

- [x] `APP_ENV=production` dan `APP_DEBUG=false` dikonfigurasi di environment server (Railway).
- [x] `APP_KEY` dan `JWT_SECRET` di-generate ulang khusus untuk production.
- [x] Database production terpisah & `php artisan migrate --force` dijalankan via shell.
- [x] Persistent Volume Railway dipasang di `/app/storage/app/public` diikuti `php artisan storage:link`.
- [x] Logging diarahkan ke `LOG_CHANNEL=stderr` dengan `LOG_STDERR_FORMATTER=\Monolog\Formatter\JsonFormatter`.
- [x] `FRONTEND_URL` / `allowed_origins` di `config/cors.php` diperbarui ke domain `*.vercel.app`.
- [x] Base URL API frontend diarahkan ke domain backend `*.up.railway.app`.
- [x] `.env` tercantum di `.gitignore` dan tidak pernah ter-commit ke GitHub.
