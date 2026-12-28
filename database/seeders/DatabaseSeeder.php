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
     * Seed akun demo (user, creator, admin) dan 25 katalog media FlipPlay
     * (masing-masing 5 judul untuk Film, Anime, Drama, Manga, dan Light Novel).
     */
    public function run(): void
    {
        $this->upsertAccount('user@flipplay.test', 'Raka Pratama', 'password123', 'user');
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

        // Pastikan seluruh cover default tersedia di storage/app/public/covers/
        $this->syncDefaultCovers();

        $catalog = [
            [
                'judul' => 'Inception',
                'jenis' => 'Film',
                'genre' => 'Sci-Fi Thriller',
                'tahun' => 2010,
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'Christopher Nolan • Syncopy',
                'format_info' => '148 Menit',
                'deskripsi' => 'Pencuri informasi yang menyusup ke alam bawah sadar menerima misi mustahil menanamkan ide ke dalam mimpi seseorang.',
                'cover_path' => 'covers/inception.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Parasite',
                'jenis' => 'Film',
                'genre' => 'Dark Comedy Thriller',
                'tahun' => 2019,
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'Bong Joon-ho • Barunson E&A',
                'format_info' => '132 Menit',
                'deskripsi' => 'Keluarga miskin menyusup satu per satu ke rumah keluarga kaya hingga rahasia gelap di ruang bawah tanah mengubah segalanya.',
                'cover_path' => 'covers/parasite.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Your Name',
                'jenis' => 'Film',
                'genre' => 'Romance Fantasy',
                'tahun' => 2016,
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'Makoto Shinkai • CoMix Wave Films',
                'format_info' => '106 Menit',
                'deskripsi' => 'Dua remaja yang belum pernah bertemu tiba-tiba bertukar tubuh secara misterius lintas waktu menjelang jatuhnya komet.',
                'cover_path' => 'covers/your-name.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Frieren: Beyond Journey\'s End',
                'jenis' => 'Anime',
                'genre' => 'Adventure Fantasy',
                'tahun' => 2023,
                'rating' => null,
                'status_rilis' => 'Ongoing',
                'studio_author' => 'Madhouse • Kanehito Yamada',
                'format_info' => '28 Episode • Season 1',
                'deskripsi' => 'Setelah mengalahkan Raja Iblis, penyihir elf Frieren memulai perjalanan baru untuk memahami arti waktu dan kenangan manusia.',
                'cover_path' => 'covers/frieren.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Fullmetal Alchemist: Brotherhood',
                'jenis' => 'Anime',
                'genre' => 'Action Adventure',
                'tahun' => 2009,
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'Bones • Hiromu Arakawa',
                'format_info' => '64 Episode',
                'deskripsi' => 'Dua bersaudara alkemis mencari Batu Bertuah demi mengembalikan tubuh mereka sambil membongkar konspirasi besar negara.',
                'cover_path' => 'covers/fmab.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Steins;Gate',
                'jenis' => 'Anime',
                'genre' => 'Sci-Fi Thriller',
                'tahun' => 2011,
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'White Fox • 5pb.',
                'format_info' => '24 Episode',
                'deskripsi' => 'Ilmuwan nyentrik secara tidak sengaja menemukan cara mengirim pesan ke masa lalu yang memicu efek kupu-kupu mematikan.',
                'cover_path' => 'covers/steins-gate.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Jujutsu Kaisen',
                'jenis' => 'Anime',
                'genre' => 'Action Supernatural',
                'tahun' => 2020,
                'rating' => null,
                'status_rilis' => 'Ongoing',
                'studio_author' => 'MAPPA • Gege Akutami',
                'format_info' => '47 Episode • 2 Season',
                'deskripsi' => 'Siswa SMA Yuji Itadori menelan jari kutukan kuno dan bergabung dengan sekolah penyihir jujutsu untuk membasmi roh terkutuk.',
                'cover_path' => 'covers/jujutsu-kaisen.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Reply 1988',
                'jenis' => 'Drama',
                'genre' => 'Slice of Life',
                'tahun' => 2015,
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'Shin Won-ho • tvN',
                'format_info' => '20 Episode',
                'deskripsi' => 'Kisah hangat persahabatan lima remaja dan keluarga mereka yang tinggal bertetangga di gang Ssangmundong tahun 1988.',
                'cover_path' => 'covers/reply-1988.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Signal',
                'jenis' => 'Drama',
                'genre' => 'Crime Thriller',
                'tahun' => 2016,
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'Kim Eun-hee • tvN',
                'format_info' => '16 Episode',
                'deskripsi' => 'Profiler kriminal masa kini terhubung lewat walkie-talkie misterius dengan detektif dari tahun 1989 untuk memecahkan kasus lama.',
                'cover_path' => 'covers/signal.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'My Mister',
                'jenis' => 'Drama',
                'genre' => 'Psychological Drama',
                'tahun' => 2018,
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'Kim Won-seok • tvN',
                'format_info' => '16 Episode',
                'deskripsi' => 'Seorang insinyur paruh baya dan pekerja magang yang memikul beban hidup berat saling menyembuhkan lewat empati sunyi.',
                'cover_path' => 'covers/my-mister.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Kingdom',
                'jenis' => 'Drama',
                'genre' => 'Historical Thriller',
                'tahun' => 2019,
                'rating' => null,
                'status_rilis' => 'Hiatus',
                'studio_author' => 'Kim Eun-hee • Netflix',
                'format_info' => '12 Episode • 2 Season',
                'deskripsi' => 'Putra mahkota era Joseon menyelidiki wabah misterius yang membangkitkan orang mati di tengah intrik perebutan takhta.',
                'cover_path' => 'covers/kingdom.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Berserk',
                'jenis' => 'Manga',
                'genre' => 'Dark Fantasy',
                'tahun' => 1989,
                'rating' => null,
                'status_rilis' => 'Ongoing',
                'studio_author' => 'Kentaro Miura • Hakusensha',
                'format_info' => '42 Volume • 376 Chapter',
                'deskripsi' => 'Pendekar berpedang besar Guts menapaki jalan balas dendam di dunia abad pertengahan yang kelam dan penuh iblis.',
                'cover_path' => 'covers/berserk.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Vinland Saga',
                'jenis' => 'Manga',
                'genre' => 'Historical Action',
                'tahun' => 2005,
                'rating' => null,
                'status_rilis' => 'Ongoing',
                'studio_author' => 'Makoto Yukimura • Kodansha',
                'format_info' => '28 Volume • 214 Chapter',
                'deskripsi' => 'Thorfinn tumbuh di tengah perang bangsa Viking mencari balas dendam sebelum menemukan arti sejati dari seorang pejuang.',
                'cover_path' => 'covers/vinland-saga.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Monster',
                'jenis' => 'Manga',
                'genre' => 'Psychological Mystery',
                'tahun' => 1994,
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'Naoki Urasawa • Shogakukan',
                'format_info' => '18 Volume • 162 Chapter',
                'deskripsi' => 'Dokter bedah saraf Kenzo Tenma mempertaruhkan segalanya untuk menghentikan bocah yang dulu ia selamatkan dari maut.',
                'cover_path' => 'covers/monster.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Slam Dunk',
                'jenis' => 'Manga',
                'genre' => 'Sports Drama',
                'tahun' => 1990,
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'Takehiko Inoue • Shueisha',
                'format_info' => '31 Volume • 276 Chapter',
                'deskripsi' => 'Hanamichi Sakuragi bergabung dengan tim basket SMA Shohoku dan menemukan semangat sejati mengejar kejuaraan nasional.',
                'cover_path' => 'covers/slam-dunk.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => '86 — Eighty-Six',
                'jenis' => 'Light Novel',
                'genre' => 'Mecha Sci-Fi',
                'tahun' => 2017,
                'rating' => null,
                'status_rilis' => 'Ongoing',
                'studio_author' => 'Asato Asato • Dengeki Bunko',
                'format_info' => '13 Volume',
                'deskripsi' => 'Komandan muda Republik San Magnolia memimpin skuadron pilot terbuang dari Distrik 86 dalam perang tanpa akhir melawan Legion.',
                'cover_path' => 'covers/eighty-six.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Mushoku Tensei: Jobless Reincarnation',
                'jenis' => 'Light Novel',
                'genre' => 'Isekai Fantasy',
                'tahun' => 2014,
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'Rifujin na Magonote • MF Books',
                'format_info' => '26 Volume',
                'deskripsi' => 'Seorang pria terlahir kembali di dunia sihir sebagai Rudeus Greyrat dan bertekad menjalani hidup keduanya tanpa penyesalan.',
                'cover_path' => 'covers/mushoku-tensei.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Classroom of the Elite',
                'jenis' => 'Light Novel',
                'genre' => 'Psychological Thriller',
                'tahun' => 2015,
                'rating' => null,
                'status_rilis' => 'Ongoing',
                'studio_author' => 'Syougo Kinugasa • MF Bunko J',
                'format_info' => '28 Volume',
                'deskripsi' => 'Di sekolah elit berbasis meritokrasi ekstrem, Kiyotaka Ayanokoji menyembunyikan kecerdasannya di balik kelas peringkat terbawah.',
                'cover_path' => 'covers/classroom-of-the-elite.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'The Apothecary Diaries',
                'jenis' => 'Light Novel',
                'genre' => 'Historical Mystery',
                'tahun' => 2014,
                'rating' => null,
                'status_rilis' => 'Ongoing',
                'studio_author' => 'Natsu Hyuuga • Hero Bunko',
                'format_info' => '15 Volume',
                'deskripsi' => 'Maomao, peracik obat yang terobsesi pada racun, memecahkan berbagai misteri medis dan konspirasi di dalam istana kekaisaran.',
                'cover_path' => 'covers/apothecary-diaries.svg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
            [
                'judul' => 'Interstellar',
                'jenis' => 'Film',
                'genre' => 'Sci-Fi',
                'tahun' => 2014,
                'rating' => null,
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
                'rating' => null,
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
                'rating' => null,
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
                'rating' => null,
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
                'rating' => null,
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
                'rating' => null,
                'status_rilis' => 'Completed',
                'studio_author' => 'Kana Akatsuki • KA Esuma Bunko',
                'format_info' => '4 Volume',
                'deskripsi' => 'Mantan prajurit muda menjadi penulis surat untuk memahami arti cinta dan emosi manusia yang tersirat dalam kata.',
                'cover_path' => 'covers/violet-evergarden.jpg',
                'creator_id' => $creatorDemo->id,
                'is_available' => true,
            ],
        ];

        $firstMedia = null;
        foreach ($catalog as $item) {
            $media = Media::updateOrCreate(
                ['judul' => $item['judul']],
                $item
            );
            if (! $firstMedia) {
                $firstMedia = $media;
            }
        }

        if ($firstMedia && ! $pengguna->media()->whereKey($firstMedia->id)->exists()) {
            $pengguna->media()->attach($firstMedia->id);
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
     * Menyalin cover default ke public storage agar seluruh thumbnail langsung muncul.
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
