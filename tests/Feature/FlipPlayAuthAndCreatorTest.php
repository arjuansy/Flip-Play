<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlipPlayAuthAndCreatorTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $name, string $email, string $role = 'user'): User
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

    public function test_user_can_register_login_and_fetch_profile(): void
    {
        $registerResponse = $this->postJson('/api/auth/register', [
            'name' => 'Dina User',
            'email' => 'dina@flipplay.test',
            'password' => 'password123',
        ]);

        $registerResponse
            ->assertCreated()
            ->assertJsonStructure(['message', 'user' => ['id', 'name', 'email', 'role'], 'token'])
            ->assertJsonPath('user.role', 'user');

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'dina@flipplay.test',
            'password' => 'password123',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonStructure(['message', 'user', 'token']);

        $token = $loginResponse->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'dina@flipplay.test');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertOk();
    }

    public function test_register_ignores_role_escalation_attempt(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Percobaan Escalation',
            'email' => 'escalate@flipplay.test',
            'password' => 'password123',
            'role' => 'creator',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('user.role', 'user');

        $this->assertDatabaseHas('users', [
            'email' => 'escalate@flipplay.test',
            'role' => 'user',
        ]);
    }

    public function test_regular_user_receives_403_on_creator_studio_endpoints(): void
    {
        $user = $this->createUserWithRole('Regular User', 'regular@flipplay.test', 'user');
        $token = auth('api')->login($user);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/media', [
                'judul' => 'Tidak Boleh Masuk',
                'jenis' => 'Film',
            ])
            ->assertForbidden();
    }

    public function test_unauthenticated_request_receives_401(): void
    {
        $this->postJson('/api/media', [
            'judul' => 'Tanpa Token',
            'jenis' => 'Film',
        ])->assertUnauthorized();

        $this->getJson('/api/penggunas')->assertUnauthorized();
    }

    public function test_public_media_catalog_hides_creator_email_and_pengguna_list(): void
    {
        $creator = $this->createUserWithRole('Creator Publik', 'rahasia@flipplay.test', 'creator');

        Media::create([
            'judul' => 'Konten Publik',
            'jenis' => 'Film',
            'creator_id' => $creator->id,
        ]);

        $response = $this->getJson('/api/media');

        $response
            ->assertOk()
            ->assertJsonPath('data.0.creator.name', 'Creator Publik')
            ->assertJsonMissingPath('data.0.creator.email')
            ->assertJsonMissingPath('data.0.pengguna');
    }

    public function test_creator_cannot_modify_or_delete_other_creators_media_while_admin_can(): void
    {
        $creatorA = $this->createUserWithRole('Creator A', 'creator-a@flipplay.test', 'creator');
        $creatorB = $this->createUserWithRole('Creator B', 'creator-b@flipplay.test', 'creator');
        $admin = $this->createUserWithRole('Admin FlipPlay', 'admin-audit@flipplay.test', 'admin');

        $media = Media::create([
            'judul' => 'Karya Creator A',
            'jenis' => 'Anime',
            'creator_id' => $creatorA->id,
        ]);

        $tokenB = auth('api')->login($creatorB);

        $this->withHeader('Authorization', "Bearer {$tokenB}")
            ->patchJson("/api/media/{$media->id}", ['judul' => 'Dibajak Creator B'])
            ->assertForbidden();

        $this->withHeader('Authorization', "Bearer {$tokenB}")
            ->deleteJson("/api/media/{$media->id}")
            ->assertForbidden();

        $adminToken = auth('api')->login($admin);

        $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->patchJson("/api/media/{$media->id}", ['judul' => 'Disunting Admin'])
            ->assertOk()
            ->assertJsonPath('data.judul', 'Disunting Admin');
    }

    public function test_creator_can_crud_media_with_cover_upload_and_method_spoofing(): void
    {
        Storage::fake('public');

        $creator = $this->createUserWithRole('Creator Uji', 'creator-uji@flipplay.test', 'creator');
        $token = auth('api')->login($creator);

        // Validasi 422
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/media', ['judul' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['judul', 'jenis']);

        // Create + Upload Cover
        $cover = UploadedFile::fake()->image('poster.jpg', 600, 800);
        $createResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->post('/api/media', [
                'judul' => 'Nebula Horizon',
                'jenis' => 'Film',
                'genre' => 'Sci-Fi',
                'tahun' => 2026,
                'deskripsi' => 'Karya orisinal FlipPlay Creator Studio.',
                'cover' => $cover,
            ], ['Accept' => 'application/json']);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.judul', 'Nebula Horizon');

        $mediaId = $createResponse->json('data.id');
        $coverPath = $createResponse->json('data.cover_path');
        $this->assertNotNull($coverPath);
        Storage::disk('public')->assertExists($coverPath);

        // Update via POST + _method=PATCH
        $newCover = UploadedFile::fake()->image('poster-v2.png', 600, 800);
        $updateResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->post("/api/media/{$mediaId}", [
                '_method' => 'PATCH',
                'judul' => 'Nebula Horizon: Director Cut',
                'tahun' => 2027,
                'cover' => $newCover,
            ], ['Accept' => 'application/json']);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('data.judul', 'Nebula Horizon: Director Cut');

        // Delete
        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/media/{$mediaId}")
            ->assertOk();

        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
    }

    public function test_authenticated_user_can_manage_personal_collection(): void
    {
        $this->getJson('/api/koleksi')->assertUnauthorized();

        $user = $this->createUserWithRole('Kolektor FlipPlay', 'kolektor@flipplay.test', 'user');
        $token = auth('api')->login($user);

        $media = Media::create([
            'judul' => 'Spirited Away Koleksi',
            'jenis' => 'Film',
        ]);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/koleksi/{$media->id}")
            ->assertCreated();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/koleksi/{$media->id}")
            ->assertConflict();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/koleksi')
            ->assertOk()
            ->assertJsonPath('data.0.id', $media->id);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/koleksi/{$media->id}")
            ->assertOk();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/koleksi')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
