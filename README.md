# FlipPlay — Platform Katalog Media Digital (Praktikum Pemrograman Web Modul 1–6 & UAP)

**FlipPlay** adalah aplikasi web katalog media digital lintas kategori (**Film, Anime, Drama, Manga, dan Light Novel**) yang dibangun menggunakan **Laravel 12 REST API** di sisi backend dan **Vanilla JavaScript (ES Modules)** di sisi frontend. Proyek ini mengintegrasikan autentikasi **JWT**, kontrol akses berbasis peran (**RBAC**), **CRUD Rating Media** (skala bilangan bulat `1–5` khusus pemilik), manajemen koleksi pribadi (**Modul 4**), unggah poster cover melalui `FormData` (**Creator Studio**), serta dokumentasi API dan pengujian otomatis PHPUnit.

## Daftar Fitur & Cara Penggunaan

### 1. Katalog Media, 3D Spotlight, Pencarian, & Filter (`frontend/index.html`)
- **Fitur**: Menampilkan 25 konten awal (masing-masing 5 judul untuk *Film*, *Anime*, *Drama*, *Manga*, dan *Light Novel*) dalam tampilan *3D Hero Deck*, *5-Item Spotlight Strip*, dan grid poster vertikal `2:3` lengkap dengan pagination, pencarian real-time, filter kategori, filter aura (*High Energy*, *Melancholy*, *Binge Mode*), serta modal detail konten.
- **Cara penggunaan**:
  1. Buka `http://127.0.0.1:5500/frontend/index.html`.
  2. Ketik judul/genre pada kolom pencarian atau klik pill kategori/aura untuk menyaring katalog.
  3. Klik poster mana saja untuk membuka modal detail berisi sinopsis, studio/penulis, format/durasi, status rilis, tautan URL cover, serta panel rating pribadi.

### 2. Rating Media Pengguna — Create, Read, Update, Delete (`frontend/index.html` & `frontend/koleksi.html`)
- **Aturan Bisnis & Teknis**:
  - Nilai rating hanya menerima **bilangan bulat `1–5`**: `1` (*Sangat Buruk*), `2` (*Buruk*), `3` (*Cukup*), `4` (*Baik*), dan `5` (*Sangat Baik*). Input tidak valid (`< 1`, `> 5`, desimal, atau non-angka) ditolak dengan `422 Unprocessable Content`.
  - Setiap pengguna hanya boleh memberikan **satu rating untuk satu media** (`unique(user_id, media_id)` di tabel `media_ratings`; penambahan duplikat ditolak dengan `409 Conflict`).
  - Identitas pengguna diambil otomatis dari token JWT (`auth:api`), dan pengguna **hanya dapat melihat, mengubah, serta menghapus rating miliknya sendiri** (`403 Forbidden` jika mencoba mengakses rating milik pengguna lain).
  - Seluruh operasi rating berjalan melalui REST API yang terhubung ke frontend tanpa perhitungan rata-rata, statistik, maupun peringkat media, dan penghapusan menggunakan *hard delete*.
- **Cara penggunaan**:
  1. Login menggunakan akun `user`, `creator`, atau `admin`.
  2. Klik poster media mana saja di katalog (`index.html`) untuk membuka modal detail, lalu gulir ke bagian **Rating saya**.
  3. Pilih nilai **1–5** (*Sangat Buruk* hingga *Sangat Baik*), tulis ulasan singkat (opsional), lalu klik **Kirim rating**. Badge rating pribadi (`★ X/5`) langsung muncul pada kartu media tersebut.
  4. Untuk mengubah atau menghapus rating, buka kembali modal detail media tersebut lalu klik **Perbarui rating** / **Hapus rating**, atau buka menu **Koleksi saya → tab Rating saya** (`koleksi.html`) untuk mengelola seluruh rating yang pernah kamu berikan.

### 3. Autentikasi JWT & RBAC (`frontend/register.html`, `frontend/login.html`)
- **Fitur**: Registrasi akun baru (`role` otomatis dikunci ke `user` di server untuk mencegah *role escalation*), login berbasis token JWT yang disimpan di `localStorage`, *rate limiting* (`10 request/menit`), penanganan otomatis token kedaluwarsa (`401`), dan logout yang menonaktifkan token di server.
- **Cara penggunaan**:
  1. Klik **Daftar** untuk membuat akun baru (`role: user`), atau klik **Masuk** untuk login menggunakan akun demo.
  2. Setelah login, nama dan badge role tampil di navbar, dan sesi tersimpan di **DevTools → Application → Local Storage** (`token`, `userId`, `userRole`, `userName`, `userEmail`).
  3. Klik **Keluar** untuk memanggil `POST /api/auth/logout` dan menghapus seluruh sesi di browser.

### 4. Koleksi Pribadi — Relasi Many-to-Many Modul 4 (`frontend/koleksi.html`)
- **Fitur**: Menyimpan dan menghapus judul favorit ke tabel pivot `media_pengguna` melalui endpoint terproteksi JWT (`/api/koleksi`), lengkap dengan filter kategori dan tab **Rating saya**.
- **Cara penggunaan**:
  1. Login sebagai `user`, `creator`, atau `admin`.
  2. Buka modal detail konten di katalog utama, lalu klik **Simpan ke koleksi**.
  3. Buka menu **Koleksi saya** di navbar untuk melihat daftar tersimpan, memfilter per kategori, menghapus item dari koleksi, atau beralih ke tab **Rating saya**.

### 5. Creator Studio — CRUD Media & Upload Cover (`frontend/creator-studio.html`)
- **Fitur**: Dashboard khusus role `creator` dan `admin` untuk menambah, mengedit, dan menghapus konten beserta unggah gambar poster (`JPG/JPEG/PNG/WEBP`, maks. 2 MB) ke `storage/app/public/covers/`. Dilindungi 3 lapis: menu tersembunyi bagi `user`, *Route Guard* + verifikasi ulang `/api/auth/me` di frontend, serta `RoleMiddleware` (`403`) + cek kepemilikan `creator_id` di backend.
- **Cara penggunaan**:
  1. Login menggunakan akun `creator@flipplay.test` (`password123`).
  2. Klik menu **Creator Studio** di navbar.
  3. Isi form konten dan pilih file poster cover, lalu klik **Publikasikan konten** (validasi `422` otomatis tampil per kolom jika input belum valid).
  4. Gunakan tombol **Edit** (mengirim `POST` + `_method=PATCH` dengan `FormData`) atau **Hapus** (dengan modal konfirmasi) pada daftar konten di sisi kanan.

### 6. Tema Dark & Light Mode + Responsif Mobile
- **Fitur**: Pergantian tema gelap/terang berbasis 3 lapis *design tokens* CSS dan navigasi bawah khusus layar mobile.
- **Cara penggunaan**: Klik ikon matahari/tema di pojok kanan navbar (atau tab **Tema** pada navigasi mobile).

## Akun Demo (Hasil Seeder)

| Role | Nama | Email | Password | Hak Akses |
| --- | --- | --- | --- | --- |
| `user` | Raka Pratama | `user@flipplay.test` | `password123` | Katalog utama, **CRUD Rating Media (1–5)**, & **Koleksi saya**; menu Creator Studio disembunyikan & akses langsung ditolak (`Route Guard` + `403`). |
| `creator` | FlipPlay Official | `creator@flipplay.test` | `password123` | Katalog, **CRUD Rating Media (1–5)**, **Koleksi saya**, & akses **Creator Studio** (tambah konten, upload cover, edit/hapus konten milik sendiri). |
| `admin` | Admin FlipPlay | `admin@flipplay.test` | `password123` | Akses penuh katalog, rating, koleksi, dan seluruh konten di Creator Studio. |

## Teknologi yang Digunakan

- **Backend**: PHP 8.2+, Laravel 12, `php-open-source-saver/jwt-auth` (JWT Guard), Eloquent ORM, Laravel Storage (`public` disk), CORS & Rate Limiting middleware.
- **Database**: MySQL (Laragon / XAMPP) atau SQLite.
- **Frontend**: HTML5 Semantik, CSS3 (*Three-Layer Design Tokens*, Dark & Light Mode, Responsive), Vanilla JavaScript ES Modules (`apiFetch`).
- **Pengujian & Dokumentasi**: PHPUnit Feature Tests, Postman Collection v2.1, `API.md`.

## Langkah Instalasi, Konfigurasi, & Menjalankan Proyek

### 1. Menjalankan Backend (Laravel API)
1. **Clone repository** dan masuk ke folder proyek:
   ```bash
   git clone https://github.com/arjuansy/Flip-Play.git
   cd Flip-Play
   ```
2. **Install dependensi Composer**:
   ```bash
   composer install
   ```
3. **Salin file environment** (jangan pernah commit `.env`):
   ```bash
   cp .env.example .env
   ```
4. **Konfigurasi database & CORS di `.env`**:
   Nyalakan MySQL di Laragon/XAMPP, buat database `flipplay`, lalu atur:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=flipplay
   DB_USERNAME=root
   DB_PASSWORD=
   FRONTEND_URL=http://127.0.0.1:5500
   ```
5. **Generate App Key & JWT Secret**:
   ```bash
   php artisan key:generate
   php artisan jwt:secret
   ```
6. **Jalankan migrasi, seeder (3 akun demo + 25 konten), dan symlink storage**:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
7. **Jalankan server Laravel**:
   ```bash
   php artisan serve
   ```
   API aktif di `http://127.0.0.1:8000/api`.

### 2. Menjalankan Frontend (Vanilla JS)
1. Pastikan `API_BASE_URL` di `frontend/js/config.js` mengarah ke `http://127.0.0.1:8000/api`.
2. Jalankan folder `frontend/` melalui HTTP server (agar ES Modules & CORS berjalan):
   - **VS Code Live Server**: Klik kanan `frontend/index.html` → **Open with Live Server** (`http://127.0.0.1:5500/frontend/index.html`).
   - **Python HTTP Server**:
     ```bash
     cd frontend
     python -m http.server 5500
     ```
3. Jika memakai port frontend selain `5500` / `5173` / `3000` / `8080`, sesuaikan `FRONTEND_URL` di `.env` lalu jalankan `php artisan config:clear`.

## Struktur Folder Utama

```text
Flip-Play/
├── app/Http/
│   ├── Controllers/          # AuthController, MediaController, MediaRatingController, PenggunaController, PeminjamanController
│   ├── Middleware/           # RoleMiddleware (RBAC creator/admin)
│   ├── Requests/             # RegisterRequest, LoginRequest, StoreMediaRequest, StoreMediaRatingRequest, dll.
│   └── Resources/            # MediaResource, MediaRatingResource, PenggunaResource, PeminjamanResource
├── app/Models/               # User (JWTSubject), Media, MediaRating, Pengguna, Peminjaman
├── bootstrap/app.php         # Registrasi rute API, alias middleware 'role', respon 401 JSON
├── config/                   # auth.php (driver jwt), cors.php (allowed_origins)
├── database/
│   ├── migrations/           # Skema users, media, media_ratings, penggunas, media_pengguna, peminjaman
│   └── seeders/              # DatabaseSeeder (3 akun + 25 media) & assets/covers/
├── docs/
│   └── FlipPlay_Modul6.postman_collection.json
├── frontend/
│   ├── index.html            # Katalog utama, 3D Deck, Spotlight, modal detail & CRUD Rating media (1-5)
│   ├── koleksi.html          # Halaman Koleksi Saya & tab Rating Saya (ubah/hapus rating milik sendiri)
│   ├── creator-studio.html   # Creator Studio (CRUD Media + Upload FormData)
│   ├── login.html            # Halaman Login
│   ├── register.html         # Halaman Registrasi (role terkunci ke user)
│   ├── css/                  # design-tokens.css & styles.css
│   └── js/                   # config.js, api.js, auth.js, ui.js, home.js, collection.js, studio.js
├── routes/api.php            # Definisi endpoint REST API + throttle + auth:api + role
├── tests/Feature/            # FlipPlayAuthAndCreatorTest, FlipPlayRatingTest, FlipPlayLoanTest
├── API.md                    # Dokumentasi lengkap seluruh endpoint API
└── README.md                 # Panduan proyek ini
```

## Dokumentasi API & Pengujian

- Daftar lengkap endpoint (**Method, URL, Auth, Role, Contoh Request/Response**) tersedia di **[API.md](https://www.google.com/search?q=API.md)**.
- File Postman Collection siap impor tersedia di **[docs/FlipPlay\_Modul6.postman\_collection.json](https://www.google.com/search?q=docs%2FFlipPlay_Modul6.postman_collection.json)**.
- Jalankan pengujian otomatis PHPUnit dengan:
  ```bash
  php artisan test
  ```