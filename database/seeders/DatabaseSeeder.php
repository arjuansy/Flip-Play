<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\Pengguna;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with demo accounts (user, creator, admin)
     * and sample FlipPlay media catalog items (Film, Anime, Drama, Manga, Light Novel)
     * lengkap dengan metadata detail dan default cover thumbnails.
     */
    public function run(): void
    {
        $userDemo = $this->upsertAccount('user@flipplay.test', 'Raka Pratama', 'password123', 'user');
        $creatorDemo = $this->upsertAccount('creator@flipplay.test', 'FlipPlay Official', 'password123', 'creator');
        $this->upsertAccount('admin@flipplay.test', 'Admin FlipPlay', 'password123', 'admin');

        $pengguna = Pengguna::firstOrCreate(
            ['email' => 'iqbal@example.com'],
            ['nama' => 'Iqbal']
        );

        // Bersihkan sampel lama (Game/Musik/Podcast) jika tidak punya riwayat peminjaman
        Media::whereIn('judul', [
            'The Legend of Zelda: Tears of the Kingdom',
            'Midnight Synthwave Sessions',
            'Arsitektur Web Modern Podcast',
            'Hades II: Underworld Chronicles',
        ])->whereDoesntHave('peminjamans')->delete();

        // Pastikan 6 cover default tersedia di storage/app/public/covers/
        $this->syncDefaultCovers();

        $catalog = [
            [
                'judul' => 'Interstellar',
                'jenis' => 'Film',
                'genre' => 'Sci-Fi',
                'tahun' => 2014,
                'rating' => 8.7,
                'status_rilis' => 'Completed',
                'studio_author' => 'Christopher Nolan • Syncopy',
                'format_info' => '169 Menit',
                'deskripsi' => 'Ekspedisi lintas lubang cacing mencari planet layak huni bagi umat manusia di tengah krisis ekologi bumi.',
                'cover_path' => 'covers/interstellar.jpg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Spirited Away',
                'jenis' => 'Film',
                'genre' => 'Fantasy',
                'tahun' => 2001,
                'rating' => 8.6,
                'status_rilis' => 'Completed',
                'studio_author' => 'Hayao Miyazaki • Studio Ghibli',
                'format_info' => '125 Menit',
                'deskripsi' => 'Kisah perjalanan Chihiro di dunia roh yang penuh keajaiban demi menyelamatkan kedua orang tuanya.',
                'cover_path' => 'covers/spirited-away.jpg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Attack on Titan: The Final Chapters',
                'jenis' => 'Anime',
                'genre' => 'Action',
                'tahun' => 2023,
                'rating' => 9.1,
                'status_rilis' => 'Completed',
                'studio_author' => 'MAPPA • Hajime Isayama',
                'format_info' => '2 Spesial • 145 Menit',
                'deskripsi' => 'Pertempuran puncak umat manusia menghadapi Rumbling dalam klimaks epik penuh aksi dan ketegangan.',
                'cover_path' => 'covers/attack-on-titan.jpg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Moving',
                'jenis' => 'Drama',
                'genre' => 'Sci-Fi Thriller',
                'tahun' => 2023,
                'rating' => 8.9,
                'status_rilis' => 'Completed',
                'studio_author' => 'Kang Full • Disney+',
                'format_info' => '20 Episode',
                'deskripsi' => 'Kisah tiga remaja berkekuatan super dan orang tua mereka yang menyimpan rahasia masa lalu dari organisasi misterius.',
                'cover_path' => 'covers/moving-drama.jpg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Vagabond',
                'jenis' => 'Manga',
                'genre' => 'Historical Action',
                'tahun' => 1998,
                'rating' => 9.3,
                'status_rilis' => 'Hiatus',
                'studio_author' => 'Takehiko Inoue • Kodansha',
                'format_info' => '37 Volume • 327 Chapter',
                'deskripsi' => 'Perjalanan spiritual dan pertarungan pedang Miyamoto Musashi mencari makna kekuatan sejati di era Edo.',
                'cover_path' => 'covers/vagabond.jpg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Violet Evergarden',
                'jenis' => 'Light Novel',
                'genre' => 'Drama',
                'tahun' => 2015,
                'rating' => 8.8,
                'status_rilis' => 'Completed',
                'studio_author' => 'Kana Akatsuki • KA Esuma Bunko',
                'format_info' => '4 Volume',
                'deskripsi' => 'Mantan prajurit muda menjadi penulis surat untuk memahami arti cinta dan emosi manusia yang tersirat dalam kata.',
                'cover_path' => 'covers/violet-evergarden.jpg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
        ];

        $seededMedia = [];
        foreach ($catalog as $item) {
            $media = Media::updateOrCreate(
                ['judul' => $item['judul']],
                $item
            );
            $seededMedia[$media->judul] = $media;
        }

        $firstMedia = $seededMedia['Interstellar'] ?? null;
        if ($firstMedia && ! $pengguna->media()->whereKey($firstMedia->id)->exists()) {
            $pengguna->media()->attach($firstMedia->id);
        }

        $defaultUserCollectionIds = collect(['Interstellar', 'Attack on Titan: The Final Chapters'])
            ->map(fn (string $title) => $seededMedia[$title]->id ?? null)
            ->filter()
            ->all();

        if ($defaultUserCollectionIds !== []) {
            $userDemo->collection()->syncWithoutDetaching($defaultUserCollectionIds);
        }
    }

    /**
     * Membuat atau memperbarui akun demo tanpa mass-assignment kolom role.
     */
    private function upsertAccount(string $email, string $name, string $password, string $role): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->name = $name;
        if (! $user->exists) {
            $user->password = $password;
        }
        $user->role = $role;
        $user->save();

        return $user;
    }

    /**
     * Menyalin poster SVG default ke public storage agar thumbnail langsung muncul.
     */
    private function syncDefaultCovers(): void
    {
        $sourceDir = database_path('seeders/assets/covers');
        if (! File::isDirectory($sourceDir)) {
            return;
        }

        foreach (File::files($sourceDir) as $file) {
            $targetPath = 'covers/'.$file->getFilename();
            if (! Storage::disk('public')->exists($targetPath)) {
                Storage::disk('public')->put($targetPath, File::get($file->getPathname()));
            }
        }
    }
}
