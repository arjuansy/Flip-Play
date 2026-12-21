<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MediaMergeMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_moves_media_and_preserves_collection_and_loan_links(): void
    {
        $migration = require database_path('migrations/2026_12_08_000000_merge_media_into_contents.php');
        $migration->down();

        $user = User::create([
            'name' => 'Loan Member',
            'email' => 'loan-member@example.com',
            'password' => 'password123',
            'role' => 'user',
        ]);
        $now = now();
        $mediaId = DB::table('media')->insertGetId([
            'judul' => 'Migrated Film',
            'jenis' => 'Film',
            'genre' => 'Drama',
            'tahun' => 2020,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('media_pengguna')->insert([
            'media_id' => $mediaId,
            'user_id' => $user->id,
        ]);
        $loanId = DB::table('peminjaman')->insertGetId([
            'user_id' => $user->id,
            'media_id' => $mediaId,
            'borrowed_at' => $now,
            'returned_at' => null,
            'collection_existed' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $migration->up();

        $this->assertFalse(Schema::hasTable('media'));
        $content = DB::table('contents')->where('legacy_media_id', $mediaId)->first();
        $this->assertNotNull($content);
        $this->assertSame('Migrated Film', $content->title);
        $this->assertSame('media', $content->content_type);
        $this->assertDatabaseHas('media_pengguna', [
            'user_id' => $user->id,
            'media_id' => $content->id,
        ]);
        $this->assertDatabaseHas('peminjaman', [
            'id' => $loanId,
            'user_id' => $user->id,
            'media_id' => $content->id,
        ]);
        $this->assertSame('Migrated Film', Media::findOrFail($content->id)->title);
    }
}
