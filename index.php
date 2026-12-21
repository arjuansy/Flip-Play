<?php

declare(strict_types=1);

require_once __DIR__ . '/src/Media.php';
require_once __DIR__ . '/src/Anime.php';
require_once __DIR__ . '/src/Manga.php';
require_once __DIR__ . '/src/Drama.php';
require_once __DIR__ . '/src/MediaLibrary.php';
require_once __DIR__ . '/src/UserCollection.php';

use FlipPlay\Anime;
use FlipPlay\Drama;
use FlipPlay\Manga;
use FlipPlay\Media;
use FlipPlay\MediaLibrary;
use FlipPlay\UserCollection;

/** @return list<Anime> */
function fetchAnimePage(int $page): array
{
    $url = sprintf('https://api.tenrai.org/v1/top/anime?limit=25&page=%d', $page);
    $handle = curl_init($url);
    if ($handle === false) {
        throw new RuntimeException('Tidak dapat memulai permintaan ke Tenrai API.');
    }

    $configured = curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    if (!$configured) {
        curl_close($handle);
        throw new RuntimeException('Tidak dapat mengatur koneksi ke Tenrai API.');
    }

    $response = curl_exec($handle);
    $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $curlError = curl_error($handle);
    curl_close($handle);

    if (!is_string($response)) {
        throw new RuntimeException('Tidak dapat terhubung ke Tenrai API: ' . $curlError);
    }
    if ($statusCode < 200 || $statusCode >= 300) {
        throw new RuntimeException('Tenrai API mengembalikan HTTP ' . $statusCode . '.');
    }

    try {
        $payload = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new RuntimeException('Tenrai API mengembalikan JSON yang tidak valid.', 0, $error);
    }

    if (!is_array($payload) || !isset($payload['data']) || !is_array($payload['data'])) {
        throw new RuntimeException('Format respons Tenrai API tidak sesuai.');
    }

    $media = [];
    foreach ($payload['data'] as $record) {
        if (!is_array($record) || !is_int($record['mal_id'] ?? null)) {
            throw new RuntimeException('Data anime dari Tenrai API tidak valid.');
        }

        $title = $record['title_english'] ?? null;
        if (!is_string($title) || trim($title) === '') {
            $title = $record['title'] ?? null;
        }
        if (!is_string($title) || trim($title) === '') {
            throw new RuntimeException('Judul anime dari Tenrai API tidak valid.');
        }

        $genres = is_array($record['genres'] ?? null) ? $record['genres'] : [];
        $genreNames = array_values(array_filter(
            array_map(
                static fn (mixed $genre): mixed => is_array($genre) ? ($genre['name'] ?? null) : null,
                $genres
            ),
            static fn (mixed $name): bool => is_string($name) && trim($name) !== ''
        ));
        $genre = $genreNames !== [] ? implode(', ', $genreNames) : 'Genre belum tersedia';
        $description = $record['synopsis'] ?? null;
        if (!is_string($description) || trim($description) === '') {
            $description = 'Sinopsis belum tersedia.';
        }
        $episodes = $record['episodes'] ?? null;

        $media[] = new Anime(
            'anime-' . $record['mal_id'],
            trim($title),
            $genre,
            trim($description),
            is_int($episodes) && $episodes > 0 ? $episodes : null
        );
    }

    return $media;
}

/** @return list<Anime> */
function fetchAnimeFromApi(): array
{
    $media = [];
    for ($page = 1; $page <= 2; $page++) {
        if ($page > 1) {
            usleep(400000);
        }
        array_push($media, ...fetchAnimePage($page));
    }

    return $media;
}

function readInput(string $prompt): string
{
    echo $prompt;
    $input = fgets(STDIN);

    return $input === false ? '' : trim($input);
}

function readRequiredInput(string $prompt): string
{
    do {
        $value = readInput($prompt);
        if ($value === '') {
            echo "Input tidak boleh kosong.\n";
        }
    } while ($value === '');

    return $value;
}

function findMedia(MediaLibrary $library, string $identifier): ?Media
{
    foreach ($library->all() as $item) {
        if ($item->getId() === $identifier || strcasecmp($item->getTitle(), $identifier) === 0) {
            return $item;
        }
    }

    return null;
}

/** @param list<Media> $items */
function printMediaList(array $items): void
{
    if ($items === []) {
        echo "Tidak ada media yang ditemukan.\n";
        return;
    }

    foreach ($items as $item) {
        printf(
            "[%s] %s | %s | %s\n",
            $item->getId(),
            $item->getTitle(),
            $item->getType(),
            $item->getFormatDetails()
        );
    }
}

function runSimulation(): void
{
    echo "FlipPlay - Simulasi PHP OOP (CLI)\n";
    echo "Memuat katalog anime dari Tenrai API...\n";

    try {
        $animeMedia = fetchAnimeFromApi();
        printf("%d anime berhasil dimuat.\n", count($animeMedia));
    } catch (RuntimeException $error) {
        fwrite(STDERR, "Peringatan API: {$error->getMessage()}\n");
        echo "Simulasi dilanjutkan tanpa katalog dari API.\n";
        $animeMedia = [];
    }

    $library = new MediaLibrary($animeMedia);
    $customMedia = [];
    $collection = new UserCollection();

    while (true) {
        echo "\n=== Menu FlipPlay ===\n";
        echo "1. Tampilkan semua media\n";
        echo "2. Cari media berdasarkan judul atau genre\n";
        echo "3. Lihat detail media\n";
        echo "4. Tambahkan media ke library\n";
        echo "5. Tambahkan media ke koleksi\n";
        echo "6. Tampilkan koleksi pengguna\n";
        echo "7. Hapus media dari koleksi\n";
        echo "8. Hapus media buatan sendiri dari library\n";
        echo "0. Keluar\n";

        $choice = readInput('Pilih menu: ');
        if ($choice === '') {
            echo "\nInput selesai. Simulasi ditutup.\n";
            return;
        }

        switch ($choice) {
            case '1':
                printMediaList($library->all());
                break;

            case '2':
                $query = readRequiredInput('Masukkan judul atau genre: ');
                printMediaList($library->search($query));
                break;

            case '3':
                $identifier = readRequiredInput('Masukkan ID atau judul media: ');
                $item = findMedia($library, $identifier);
                if ($item === null) {
                    echo "Media tidak ditemukan.\n";
                    break;
                }

                echo "\nDetail media\n";
                echo "ID       : {$item->getId()}\n";
                echo "Jenis    : {$item->getType()}\n";
                echo "Judul    : {$item->getTitle()}\n";
                echo "Genre    : {$item->getGenre()}\n";
                echo "Format   : {$item->getFormatDetails()}\n";
                echo "Sinopsis : {$item->getDescription()}\n";
                break;

            case '4':
                echo "Jenis media: 1. Anime  2. Manga  3. Drama\n";
                $type = match (readRequiredInput('Pilih jenis (1-3): ')) {
                    '1' => 'anime',
                    '2' => 'manga',
                    '3' => 'drama',
                    default => '',
                };
                if ($type === '') {
                    echo "Jenis media tidak valid.\n";
                    break;
                }

                $title = readRequiredInput('Judul: ');
                $genre = readRequiredInput('Genre: ');
                $description = readRequiredInput('Sinopsis: ');
                $id = 'custom-' . bin2hex(random_bytes(6));

                $item = match ($type) {
                    'anime' => new Anime($id, $title, $genre, $description, 12),
                    'manga' => new Manga($id, $title, $genre, $description, 1),
                    'drama' => new Drama($id, $title, $genre, $description, 8),
                };
                $library->add($item);
                $customMedia[] = $item;
                echo "Media berhasil ditambahkan. ID: {$id}\n";
                break;

            case '5':
                $identifier = readRequiredInput('Masukkan ID atau judul media: ');
                $item = findMedia($library, $identifier);
                if ($item === null) {
                    echo "Media tidak ditemukan.\n";
                } elseif ($collection->add($item)) {
                    echo "Media berhasil ditambahkan ke koleksi.\n";
                } else {
                    echo "Media tersebut sudah ada di koleksi.\n";
                }
                break;

            case '6':
                echo "Koleksi pengguna ({$collection->count()} media):\n";
                printMediaList($collection->all());
                break;

            case '7':
                $identifier = readRequiredInput('Masukkan ID media yang dihapus dari koleksi: ');
                $item = findMedia($library, $identifier);
                if ($item !== null && $collection->remove($item->getId())) {
                    echo "Media dihapus dari koleksi.\n";
                } else {
                    echo "Media tidak ditemukan di koleksi.\n";
                }
                break;

            case '8':
                $identifier = readRequiredInput('Masukkan ID atau judul media buatan sendiri: ');
                $item = findMedia($library, $identifier);
                if ($item === null || !str_starts_with($item->getId(), 'custom-')) {
                    echo "Media buatan sendiri tidak ditemukan.\n";
                    break;
                }

                $customMedia = array_values(array_filter(
                    $customMedia,
                    static fn (Media $customItem): bool => $customItem->getId() !== $item->getId()
                ));
                $collection->remove($item->getId());
                $library = new MediaLibrary($animeMedia);
                foreach ($customMedia as $customItem) {
                    $library->add($customItem);
                }
                echo "Media dihapus dari library dan koleksi.\n";
                break;

            case '0':
                echo "Simulasi selesai. Sampai jumpa!\n";
                return;

            default:
                echo "Pilihan tidak dikenal. Silakan pilih menu yang tersedia.\n";
        }
    }
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=UTF-8');
    http_response_code(200);
    echo "Simulasi FlipPlay dijalankan melalui terminal.\n";
    echo "Buka terminal pada folder Demo, lalu jalankan: php index.php\n";
    exit;
}

runSimulation();
