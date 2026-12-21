<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoanFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_borrow_media_and_return_it(): void
    {
        $pengguna = User::create([
            'name' => 'Arjuan',
            'email' => 'arjuan@example.com',
            'password' => 'password123',
            'role' => 'user',
        ]);
        $media = Media::create([
            'title' => 'Film Demo',
            'jenis' => 'Film',
        ]);
        $creator = User::create([
            'name' => 'Demo Creator',
            'email' => 'creator@example.com',
            'password' => 'password123',
            'role' => 'creator',
        ]);
        $creatorHeaders = ['Authorization' => 'Bearer '.auth('api')->login($creator)];

        $borrowResponse = $this->postJson('/api/peminjaman', [
            'pengguna_id' => $pengguna->id,
            'media_id' => $media->id,
        ]);

        $borrowResponse
            ->assertCreated()
            ->assertJsonPath('data.status', 'dipinjam')
            ->assertJsonPath('data.media.is_available', false);

        $peminjamanId = $borrowResponse->json('data.id');

        $this->assertDatabaseHas('peminjaman', [
            'user_id' => $pengguna->id,
            'media_id' => $media->id,
        ]);
        $this->assertFalse($media->fresh()->is_available);

        $this->getJson('/api/contents')
            ->assertOk()
            ->assertJsonPath('data.0.pengguna.0.id', $pengguna->id);

        $this->getJson("/api/users/{$pengguna->id}", $creatorHeaders)
            ->assertOk()
            ->assertJsonPath('data.peminjaman.0.status', 'dipinjam');

        $this->patchJson("/api/peminjaman/{$peminjamanId}/kembali")
            ->assertOk()
            ->assertJsonPath('data.status', 'dikembalikan')
            ->assertJsonPath('data.media.is_available', true);

        $this->assertTrue($media->fresh()->is_available);

        $this->getJson('/api/contents')
            ->assertOk()
            ->assertJsonPath('data.0.pengguna', []);

        $this->patchJson("/api/peminjaman/{$peminjamanId}/kembali")
            ->assertConflict();

        $this->deleteJson("/api/contents/{$media->id}")
            ->assertConflict();
    }

    public function test_media_cannot_be_borrowed_by_two_users_at_once(): void
    {
        $firstUser = User::create([
            'name' => 'Peminjam Pertama',
            'email' => 'pertama@example.com',
            'password' => 'password123',
            'role' => 'user',
        ]);
        $secondUser = User::create([
            'name' => 'Peminjam Kedua',
            'email' => 'kedua@example.com',
            'password' => 'password123',
            'role' => 'user',
        ]);
        $media = Media::create([
            'title' => 'Film Eksklusif',
            'jenis' => 'Film',
        ]);

        $this->postJson('/api/peminjaman', [
            'pengguna_id' => $firstUser->id,
            'media_id' => $media->id,
        ])->assertCreated();

        $this->postJson('/api/peminjaman', [
            'pengguna_id' => $secondUser->id,
            'media_id' => $media->id,
        ])->assertConflict();

        $this->assertDatabaseCount('peminjaman', 1);
    }

    public function test_return_keeps_a_preexisting_collection_entry(): void
    {
        $pengguna = User::create([
            'name' => 'Pengguna Koleksi',
            'email' => 'koleksi@example.com',
            'password' => 'password123',
            'role' => 'user',
        ]);
        $media = Media::create([
            'title' => 'Film Koleksi',
            'jenis' => 'Film',
        ]);
        $pengguna->media()->attach($media->id);

        $peminjamanId = $this->postJson('/api/peminjaman', [
            'pengguna_id' => $pengguna->id,
            'media_id' => $media->id,
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/peminjaman/{$peminjamanId}/kembali")->assertOk();

        $this->assertDatabaseHas('media_pengguna', [
            'user_id' => $pengguna->id,
            'media_id' => $media->id,
        ]);
    }

    public function test_schema_uses_user_id_and_keeps_collection_history_flag(): void
    {
        $this->assertTrue(Schema::hasColumn('media_pengguna', 'user_id'));
        $this->assertFalse(Schema::hasColumn('media_pengguna', 'pengguna_id'));
        $this->assertTrue(Schema::hasColumn('peminjaman', 'user_id'));
        $this->assertFalse(Schema::hasColumn('peminjaman', 'pengguna_id'));
        $this->assertFalse(Schema::hasTable('media'));
        $this->assertTrue(Schema::hasColumn('contents', 'content_type'));
        $this->assertTrue(Schema::hasColumn('contents', 'jenis'));
        $this->assertTrue(Schema::hasColumn('peminjaman', 'collection_existed'));
    }

    public function test_user_can_be_created_with_post(): void
    {
        $creator = User::create([
            'name' => 'Demo Creator',
            'email' => 'creator@example.com',
            'password' => 'password123',
            'role' => 'creator',
        ]);
        $headers = ['Authorization' => 'Bearer '.auth('api')->login($creator)];

        $this->postJson('/api/users', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.com',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Pengguna Baru');
        $this->assertDatabaseHas('users', [
            'email' => 'baru@example.com',
            'role' => 'user',
        ]);

        $this->postJson('/api/users', [
            'name' => 'Pengguna Duplikat',
            'email' => 'baru@example.com',
        ], $headers)->assertUnprocessable();
    }
}
