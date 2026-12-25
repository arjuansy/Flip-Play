<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Pengguna;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlipPlayLoanTest extends TestCase
{
    use RefreshDatabase;

    private function authHeaders(string $role = 'user', string $email = 'loan-user@flipplay.test'): array
    {
        $user = new User([
            'name' => 'Penguji Peminjaman',
            'email' => $email,
            'password' => 'password123',
        ]);
        $user->role = $role;
        $user->save();

        $token = auth('api')->login($user);

        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_user_can_borrow_media_and_return_it(): void
    {
        $headers = $this->authHeaders('user', 'arjuan-auth@flipplay.test');

        $pengguna = Pengguna::create([
            'nama' => 'Arjuan',
            'email' => 'arjuan@example.com',
        ]);
        $media = Media::create([
            'judul' => 'Film Demo',
            'jenis' => 'Film',
        ]);

        $borrowResponse = $this->withHeaders($headers)->postJson('/api/peminjaman', [
            'pengguna_id' => $pengguna->id,
            'media_id' => $media->id,
        ]);

        $borrowResponse
            ->assertCreated()
            ->assertJsonPath('data.status', 'dipinjam')
            ->assertJsonPath('data.media.is_available', false);

        $peminjamanId = $borrowResponse->json('data.id');

        $this->assertDatabaseHas('media', [
            'id' => $media->id,
            'is_available' => false,
        ]);

        $this->withHeaders($headers)->getJson('/api/media')
            ->assertOk()
            ->assertJsonPath('data.0.pengguna.0.id', $pengguna->id);

        $this->withHeaders($headers)->getJson("/api/penggunas/{$pengguna->id}")
            ->assertOk()
            ->assertJsonPath('data.peminjaman.0.status', 'dipinjam');

        $this->withHeaders($headers)->patchJson("/api/peminjaman/{$peminjamanId}/kembali")
            ->assertOk()
            ->assertJsonPath('data.status', 'dikembalikan')
            ->assertJsonPath('data.media.is_available', true);

        $this->assertDatabaseHas('media', [
            'id' => $media->id,
            'is_available' => true,
        ]);

        $this->withHeaders($headers)->getJson('/api/media')
            ->assertOk()
            ->assertJsonPath('data.0.pengguna', []);

        $this->withHeaders($headers)->patchJson("/api/peminjaman/{$peminjamanId}/kembali")
            ->assertConflict();

        $creatorHeaders = $this->authHeaders('creator', 'creator-loan@flipplay.test');

        $this->withHeaders($creatorHeaders)
            ->deleteJson("/api/media/{$media->id}")
            ->assertConflict();
    }

    public function test_media_cannot_be_borrowed_by_two_users_at_once(): void
    {
        $headers = $this->authHeaders('user', 'exclusive-auth@flipplay.test');

        $firstUser = Pengguna::create([
            'nama' => 'Peminjam Pertama',
            'email' => 'pertama@example.com',
        ]);
        $secondUser = Pengguna::create([
            'nama' => 'Peminjam Kedua',
            'email' => 'kedua@example.com',
        ]);
        $media = Media::create([
            'judul' => 'Film Eksklusif',
            'jenis' => 'Film',
        ]);

        $this->withHeaders($headers)->postJson('/api/peminjaman', [
            'pengguna_id' => $firstUser->id,
            'media_id' => $media->id,
        ])->assertCreated();

        $this->withHeaders($headers)->postJson('/api/peminjaman', [
            'pengguna_id' => $secondUser->id,
            'media_id' => $media->id,
        ])->assertConflict();

        $this->assertDatabaseCount('peminjaman', 1);
    }

    public function test_return_keeps_a_preexisting_collection_entry(): void
    {
        $headers = $this->authHeaders('user', 'koleksi-auth@flipplay.test');

        $pengguna = Pengguna::create([
            'nama' => 'Pengguna Koleksi',
            'email' => 'koleksi@example.com',
        ]);
        $media = Media::create([
            'judul' => 'Film Koleksi',
            'jenis' => 'Film',
        ]);
        $pengguna->media()->attach($media->id);

        $peminjamanId = $this->withHeaders($headers)->postJson('/api/peminjaman', [
            'pengguna_id' => $pengguna->id,
            'media_id' => $media->id,
        ])->assertCreated()->json('data.id');

        $this->withHeaders($headers)->patchJson("/api/peminjaman/{$peminjamanId}/kembali")->assertOk();

        $this->assertDatabaseHas('media_pengguna', [
            'pengguna_id' => $pengguna->id,
            'media_id' => $media->id,
        ]);
    }

    public function test_user_can_be_created_with_post(): void
    {
        $headers = $this->authHeaders('user', 'create-pengguna-auth@flipplay.test');

        $this->withHeaders($headers)->postJson('/api/penggunas', [
            'nama' => 'Pengguna Baru',
            'email' => 'baru@example.com',
        ])
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Pengguna Baru');

        $this->withHeaders($headers)->postJson('/api/penggunas', [
            'nama' => 'Pengguna Duplikat',
            'email' => 'baru@example.com',
        ])->assertUnprocessable();
    }
}
