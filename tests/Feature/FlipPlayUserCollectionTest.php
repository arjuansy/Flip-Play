<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class FlipPlayUserCollectionTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $name, string $email, string $role = 'user'): User
    {
        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => 'password123',
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_guest_cannot_access_collection_endpoints(): void
    {
        $media = Media::create([
            'judul' => 'Interstellar',
            'jenis' => 'Film',
        ]);

        $this->getJson('/api/collections')->assertUnauthorized();
        $this->postJson('/api/collections', ['media_id' => $media->id])->assertUnauthorized();
        $this->deleteJson("/api/collections/{$media->id}")->assertUnauthorized();
    }

    public function test_authenticated_user_can_save_list_filter_and_remove_collection(): void
    {
        $user = $this->createUser('Raka User', 'raka@flipplay.test', 'user');

        $film = Media::create([
            'judul' => 'Interstellar',
            'jenis' => 'Film',
            'genre' => 'Sci-Fi',
            'tahun' => 2014,
        ]);
        $anime = Media::create([
            'judul' => 'Attack on Titan',
            'jenis' => 'Anime',
            'genre' => 'Action',
            'tahun' => 2023,
        ]);

        $token = JWTAuth::fromUser($user);

        // Simpan media pertama
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/collections', ['media_id' => $film->id])
            ->assertCreated()
            ->assertJsonPath('message', 'Media berhasil ditambahkan ke koleksi.')
            ->assertJsonPath('data.id', $film->id)
            ->assertJsonPath('data.collection_count', 1);

        $this->assertDatabaseHas('media_user', [
            'user_id' => $user->id,
            'media_id' => $film->id,
        ]);

        // Simpan media kedua
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/collections', ['media_id' => $anime->id])
            ->assertCreated();

        // Daftar koleksi user + filter jenis & search
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/collections')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/collections?jenis=Film')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Interstellar');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/collections?search=Titan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Attack on Titan');

        // Detail media memuat relasi users (whenLoaded)
        $this->getJson("/api/media/{$film->id}")
            ->assertOk()
            ->assertJsonPath('data.collection_count', 1)
            ->assertJsonPath('data.users.0.id', $user->id)
            ->assertJsonPath('data.users.0.name', 'Raka User');

        // Endpoint /auth/me memuat jumlah koleksi user
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.collection_count', 2);

        // Hapus media dari koleksi user
        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/collections/{$film->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Media berhasil dihapus dari koleksi.');

        $this->assertDatabaseMissing('media_user', [
            'user_id' => $user->id,
            'media_id' => $film->id,
        ]);

        // Hapus media yang sudah tidak ada di koleksi -> 404
        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/collections/{$film->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Media tidak ada di koleksi.');
    }

    public function test_user_collections_are_isolated_per_account(): void
    {
        $owner = $this->createUser('Pemilik Koleksi', 'owner@flipplay.test', 'user');
        $otherUser = $this->createUser('Pengguna Lain', 'other@flipplay.test', 'user');
        $media = Media::create([
            'judul' => 'Vagabond',
            'jenis' => 'Manga',
        ]);

        $owner->collection()->attach($media->id);

        $otherToken = JWTAuth::fromUser($otherUser);

        $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->getJson('/api/collections')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->deleteJson("/api/collections/{$media->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('media_user', [
            'user_id' => $owner->id,
            'media_id' => $media->id,
        ]);
    }

    public function test_collection_returns_409_on_duplicate_and_422_on_invalid_media_id(): void
    {
        $user = $this->createUser('Dina Kolektor', 'dina-kolektor@flipplay.test', 'user');
        $media = Media::create([
            'judul' => 'Spirited Away',
            'jenis' => 'Film',
        ]);
        $token = JWTAuth::fromUser($user);

        // Validasi 422: media_id kosong
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/collections', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['media_id']);

        // Validasi 422: media_id tidak ada di database
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/collections', ['media_id' => 999999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['media_id']);

        // Simpan pertama berhasil (201)
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/collections', ['media_id' => $media->id])
            ->assertCreated();

        // Simpan duplikat -> 409 Conflict
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/collections', ['media_id' => $media->id])
            ->assertConflict()
            ->assertJsonPath('message', 'Media sudah ada di koleksi.');
    }
}
