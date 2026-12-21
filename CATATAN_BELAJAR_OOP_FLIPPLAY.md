# Catatan Belajar PHP OOP — FlipPlay

Catatan ini merangkum penerapan OOP dan alur simulasi pada proyek FlipPlay. Kode utama ada di `index.php`; class-class aplikasi ada di folder `src/`.

> Catatan: tidak ada method bernama `introduce` di kode proyek saat ini. `introduce()` biasanya hanya nama contoh method untuk memperkenalkan object; proyek ini menggunakan method seperti `getTitle()`, `getType()`, dan `getFormatDetails()`.

## A. Ketentuan OOP

### 1. Minimal tiga class

Proyek ini memiliki lebih dari tiga class:

- `Media` — class induk abstrak untuk data umum media.
- `Anime`, `Manga`, dan `Drama` — class media yang mewarisi `Media`.
- `MediaLibrary` — mengelola katalog media.
- `UserCollection` — mengelola koleksi milik pengguna.

### 2. Constructor (`__construct`)

Constructor adalah method khusus yang otomatis dijalankan saat object dibuat dengan `new`. Namanya harus `__construct`. Constructor biasanya menerima data awal dan menyiapkannya agar object langsung memiliki nilai yang dibutuhkan.

Contoh pembuatan object anime di `index.php`:

```php
new Anime('anime-5114', 'Judul Anime', 'Adventure', 'Sinopsis anime', 12);
```

Nilai tersebut masuk ke parameter constructor `Anime` secara berurutan: `$id`, `$title`, `$genre`, `$description`, lalu `$episodes`.

Contoh constructor induk di `src/Media.php`:

```php
public function __construct(
    private string $id,
    private string $title,
    private string $genre,
    private string $description
) {
}
```

Di sini PHP memakai **constructor property promotion**: menulis `private string $id` sebagai parameter constructor sekaligus mendeklarasikan property `$id` dan menyimpan nilai argumen ke dalamnya. Jadi object menyimpan data tersebut setelah dibuat.

Constructor `Anime` juga menerima data khusus anime (`$episodes`), lalu meneruskan data umum ke constructor induk:

```php
public function __construct(
    string $id,
    string $title,
    string $genre,
    string $description,
    private ?int $episodes
) {
    parent::__construct($id, $title, $genre, $description);
}
```

`parent::__construct(...)` menjalankan constructor `Media`, sehingga ID, judul, genre, dan sinopsis disimpan oleh bagian induk. Jumlah episode disimpan oleh property milik `Anime`. Dengan demikian object siap digunakan sesudah `new Anime(...)` selesai.

### 3. Property dan method

Property adalah data yang disimpan object. Contoh property `Media` adalah `$id`, `$title`, `$genre`, dan `$description`. `Anime` mempunyai property khusus `$episodes`.

Method adalah fungsi milik class. Contohnya:

- `Media::getTitle()` mengembalikan judul.
- `MediaLibrary::add()` menambahkan media ke katalog.
- `MediaLibrary::search()` mencari media.
- `UserCollection::add()` dan `UserCollection::remove()` mengelola koleksi.

### 4. Access modifier dan encapsulation

`private` adalah access modifier yang membatasi property atau method agar hanya dapat diakses dari dalam class tempat ia dideklarasikan. Kode di luar class tidak dapat membaca atau mengubah property itu secara langsung. Pembatasan ini membantu menjaga data object tetap terkendali.

Contoh dari `src/Media.php`:

```php
abstract class Media
{
    public function __construct(
        private string $id,
        private string $title,
        private string $genre,
        private string $description
    ) {
    }

    public function getTitle(): string
    {
        return $this->title;
    }
}
```

`$title` disimpan sebagai `private`, jadi kode di `index.php` tidak boleh membaca `$item->title` secara langsung. Class menyediakan method publik sebagai cara mengakses data:

```php
$title = $item->getTitle();
```

Di `Anime`, `$episodes` juga `private` (melalui constructor property promotion), sehingga hanya method di class `Anime` yang mengaksesnya langsung, seperti `getFormatDetails()`. Class turunan tidak bisa mengakses property `private` milik `Media` secara langsung; ia menggunakan method publik yang diwarisi, seperti `getTitle()`. Gabungan data `private` dan method publik terkontrol ini merupakan contoh **encapsulation**.

Di proyek ini:

- `private` digunakan untuk property internal seperti `$title` dan `$media`.
- `public` digunakan untuk method yang perlu dipanggil dari `index.php` atau class lain.
- Tidak ada property `protected` saat ini.

### 5. Inheritance

Class induk `Media` berisi data dan method umum:

```php
// src/Media.php
abstract class Media
{
    public function __construct(
        private string $id,
        private string $title,
        private string $genre,
        private string $description
    ) {
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    abstract public function getType(): string;
    abstract public function getFormatDetails(): string;
}
```

Class-class berikut menjadi turunan dengan kata kunci `extends`:

```php
// src/Anime.php
final class Anime extends Media
{
    public function __construct(
        string $id,
        string $title,
        string $genre,
        string $description,
        private ?int $episodes
    ) {
        parent::__construct($id, $title, $genre, $description);
    }
}
```

`extends Media` menunjukkan inheritance: `Anime`, `Manga`, dan `Drama` mewarisi bagian umum dari `Media`, seperti data ID, judul, genre, deskripsi, serta method konkretnya. Deklarasi class lainnya juga menggunakan `extends Media`:

```php
// src/Manga.php
final class Manga extends Media

// src/Drama.php
final class Drama extends Media
```

Baris `parent::__construct(...)` menjalankan constructor `Media` untuk mengisi data umum. `final` berarti class turunan ini tidak dapat diwarisi lagi oleh class lain.

### Polymorphism (polimorfisme)

`Media` mendeklarasikan dua method abstrak yang wajib diimplementasikan oleh setiap class turunan:

```php
// src/Media.php
abstract public function getType(): string;
abstract public function getFormatDetails(): string;
```

Method dengan nama sama memiliki perilaku sesuai jenis object:

```php
// src/Anime.php
public function getFormatDetails(): string
{
    return $this->episodes !== null
        ? $this->episodes . ' episode'
        : 'Jumlah episode belum pasti';
}

// src/Manga.php
public function getFormatDetails(): string
{
    return $this->volumes . ' volume';
}

// src/Drama.php
public function getFormatDetails(): string
{
    return $this->episodes . ' episode';
}
```

`index.php` menggunakan method yang sama ketika mencetak setiap item media:

```php
foreach ($items as $item) {
    printf(
        "%s | %s\n",
        $item->getType(),
        $item->getFormatDetails()
    );
}
```

`$item` bertipe dasar `Media`, tetapi object yang dibawanya dapat berupa `Anime`, `Manga`, atau `Drama`. PHP menjalankan implementasi method milik object sebenarnya. Karena itu hasilnya bisa `12 episode`, `1 volume`, atau `8 episode` meskipun pemanggilannya sama. Inilah polimorfisme.

### 6. Type hinting dan return type

Type hint membatasi tipe parameter; return type menyatakan tipe hasil method:

```php
public function findById(string $id): ?Media
```

Method tersebut menerima `$id` berupa `string` dan mengembalikan object `Media` atau `null` bila tidak ditemukan. Contoh lain: `getTitle(): string`, `count(): int`, dan `add(Media $item): bool`.

### 7. Namespace

Class di dalam `src/` menggunakan:

```php
namespace FlipPlay;
```

Contohnya, nama lengkap `Anime` adalah `FlipPlay\Anime`. Di `index.php`, class diimpor dengan:

```php
use FlipPlay\Anime;
use FlipPlay\MediaLibrary;
```

Namespace mengelompokkan dan membedakan nama class. `require_once` di bagian atas `index.php` memuat file PHP; `use` membuat nama class lebih ringkas dan tidak menggantikan `require_once`.

### 8. `index.php` sebagai entry point

`index.php` adalah file utama yang:

1. Memuat class di `src/` dengan `require_once`.
2. Mengimpor class `FlipPlay` dengan `use`.
3. Mengambil data anime dari API dan membuat object-object media.
4. Menampilkan menu terminal serta memproses pilihan pengguna.

Jalankan simulasi dari terminal pada folder proyek:

```powershell
php index.php
```

Program akan meminta data anime dari Tenrai API, kemudian menampilkan menu interaktif di terminal. PHP CLI dan ekstensi cURL diperlukan. Jika `index.php` dibuka melalui browser, file hanya menampilkan petunjuk menjalankan simulasi di terminal.

## B. Alur simulasi yang diharapkan

### 1. Menambahkan media ke library

Pilih menu `4`, pilih jenis media, lalu masukkan judul, genre, dan sinopsis. Program membuat ID unik dan object sesuai jenisnya:

```php
$id = 'custom-' . bin2hex(random_bytes(6));

$item = match ($type) {
    'anime' => new Anime($id, $title, $genre, $description, 12),
    'manga' => new Manga($id, $title, $genre, $description, 1),
    'drama' => new Drama($id, $title, $genre, $description, 8),
};
$library->add($item);
```

Anime buatan CLI mendapat nilai contoh 12 episode, manga 1 volume, dan drama 8 episode.

**Contoh output:**

```text
Pilih menu: 4
Jenis media: 1. Anime  2. Manga  3. Drama
Pilih jenis (1-3): 2
Judul: Kota Hujan
Genre: Misteri
Sinopsis: Sebuah kota menyimpan rahasia.
Media berhasil ditambahkan. ID: custom-a1b2c3d4e5f6
```

### 2. Menampilkan daftar media

Pilih menu `1`. Katalog awal dibentuk dari API; media yang ditambahkan selama sesi terminal berjalan juga dimasukkan ke `MediaLibrary`:

```php
$library = new MediaLibrary($animeMedia);

$library->add($item);
```

`MediaLibrary::all()` mengembalikan daftar object, lalu `printMediaList()` mencetak ID, judul, jenis, dan format setiap object.

**Contoh output:**

```text
Pilih menu: 1
[anime-5114] Fullmetal Alchemist: Brotherhood | Anime | 64 episode
[custom-a1b2c3d4e5f6] Kota Hujan | Manga | 1 volume
```

Jumlah anime mengikuti respons API. Program meminta dua halaman, masing-masing hingga 25 judul.

### 3. Mencari media berdasarkan judul

Pilih menu `2`, kemudian masukkan kata kunci. Program memanggil method `search()` pada library:

```php
$query = readRequiredInput('Masukkan judul atau genre: ');
printMediaList($library->search($query));
```

`MediaLibrary::search()` mencari berdasarkan judul atau genre tanpa membedakan huruf besar dan kecil.

**Contoh output:**

```text
Pilih menu: 2
Masukkan judul atau genre: Frieren
[anime-52991] Frieren: Beyond Journey's End | Anime | 28 episode
```

### 4. Menampilkan detail media

Pilih menu `3`, lalu masukkan ID atau judul. Program mencari object di library dan mencetak informasi lengkapnya:

```php
$item = findMedia($library, $identifier);
if ($item !== null) {
    echo "Judul    : {$item->getTitle()}\n";
    echo "Jenis    : {$item->getType()}\n";
    echo "Genre    : {$item->getGenre()}\n";
    echo "Format   : {$item->getFormatDetails()}\n";
    echo "Sinopsis : {$item->getDescription()}\n";
}
```

**Contoh output:**

```text
Pilih menu: 3
Masukkan ID atau judul media: Frieren: Beyond Journey's End
Detail media
ID       : anime-52991
Jenis    : Anime
Judul    : Frieren: Beyond Journey's End
Genre    : Adventure, Drama, Fantasy
Format   : 28 episode
Sinopsis : ...
```

### 5. Melihat dan mengelola koleksi pengguna

Pilih menu `5` untuk menambahkan media ke koleksi dengan ID atau judul, menu `6` untuk melihat koleksi, dan menu `7` untuk menghapus item dari koleksi:

```php
$collection = new UserCollection();
$collection->add($item);
printMediaList($collection->all());
```

Pilih menu `8` untuk menghapus media buatan sendiri dari library. Media API tidak dapat dihapus. Data koleksi dan media tambahan CLI berada di memori selama program berjalan; data tersebut hilang saat program ditutup, karena simulasi CLI ini tidak menyimpannya ke database atau session web.

**Contoh output:**

```text
Pilih menu: 5
Masukkan ID atau judul media: Frieren: Beyond Journey's End
Media berhasil ditambahkan ke koleksi.

Pilih menu: 6
Koleksi pengguna (1 media):
[anime-52991] Frieren: Beyond Journey's End | Anime | 28 episode
```

## C. Ringkasan alur

```text
API anime / input terminal
          ↓
  Object Anime, Manga, Drama
          ↓
     MediaLibrary  ←→  UserCollection
      daftar · cari · detail · tambah · hapus
```

Saat menjelaskan demo, tekankan bahwa `MediaLibrary` bertanggung jawab atas katalog, sementara `UserCollection` bertanggung jawab atas item yang disimpan pengguna. Class turunan (`Anime`, `Manga`, `Drama`) berbagi data umum melalui `Media`, tetapi masing-masing punya informasi format khusus.
