<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModuleFiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_login_me_and_logout_use_revocable_jwt_tokens(): void
    {
        $registration = $this->postJson('/api/auth/register', [
            'name' => 'New User',
            'email' => 'new-user@example.com',
            'password' => 'password123',
            'role' => 'creator',
        ])->assertCreated();

        $registration
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('token_type', 'bearer');

        $token = $registration->json('access_token');

        Auth::forgetGuards();
        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'new-user@example.com');

        $login = $this->postJson('/api/auth/login', [
            'email' => 'new-user@example.com',
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('user.role', 'user');
        $loginToken = $login->json('access_token');

        $this->postJson('/api/auth/login', [
            'email' => 'new-user@example.com',
            'password' => 'incorrect',
        ])->assertUnauthorized();

        $this->withToken($loginToken)->postJson('/api/auth/logout')->assertOk();
        Auth::forgetGuards();
        $this->withToken($loginToken)->getJson('/api/auth/me')->assertUnauthorized();
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->withToken('not-a-valid-token')->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_creator_content_crud_is_role_protected_and_limited_to_its_creator(): void
    {
        $this->getJson('/api/creator/contents')->assertUnauthorized();

        $user = $this->createUser('user');
        $this->withToken(auth('api')->login($user))
            ->getJson('/api/creator/contents')
            ->assertForbidden();

        $creator = $this->createUser('creator');
        $creatorToken = auth('api')->login($creator);
        $headers = ['Authorization' => 'Bearer '.$creatorToken];
        Storage::fake('public');

        $created = $this->postJson('/api/creator/contents', [
            'title' => 'Demo Content',
            'description' => 'Creator Studio test item',
            'genre' => 'Fantasi',
            'jenis' => 'Anime',
            'tahun' => 2024,
        ], $headers)->assertCreated()
            ->assertJsonPath('data.title', 'Demo Content')
            ->assertJsonPath('data.genre', 'Fantasi')
            ->assertJsonPath('data.jenis', 'Anime')
            ->assertJsonPath('data.tahun', 2024)
            ->assertJsonPath('data.creator_id', $creator->id);

        $contentId = $created->json('data.id');

        $this->getJson('/api/creator/contents', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->patchJson("/api/creator/contents/{$contentId}", [
            'title' => 'Updated Content',
            'genre' => 'Petualangan',
            'jenis' => 'Serial',
            'tahun' => 2025,
        ], $headers)->assertOk()
            ->assertJsonPath('data.title', 'Updated Content')
            ->assertJsonPath('data.genre', 'Petualangan')
            ->assertJsonPath('data.jenis', 'Serial')
            ->assertJsonPath('data.tahun', 2025);

        $this->deleteJson("/api/creator/contents/{$contentId}", $headers)->assertNoContent();
        $this->assertDatabaseMissing('contents', ['id' => $contentId]);
        $this->postJson('/api/creator/contents', ['description' => 'Missing title'], $headers)
            ->assertUnprocessable();

        $uploadedContent = $this->postJson('/api/creator/contents', [
            'title' => 'Content With Uploaded Cover',
            'genre' => 'Sci-Fi',
            'jenis' => 'Film',
            'tahun' => 2026,
            'image' => UploadedFile::fake()->image('content-cover.webp'),
        ], $headers)->assertCreated()
            ->assertJsonPath('data.genre', 'Sci-Fi')
            ->assertJsonPath('data.jenis', 'Film')
            ->assertJsonPath('data.tahun', 2026);

        $imagePath = str_replace(
            '/storage/',
            '',
            parse_url($uploadedContent->json('data.image_url'), PHP_URL_PATH),
        );
        Storage::disk('public')->assertExists($imagePath);

        $replacedContent = $this->post('/api/creator/contents/'.$uploadedContent->json('data.id'), [
            '_method' => 'PATCH',
            'image' => UploadedFile::fake()->image('replacement-cover.png'),
        ], $headers + ['Accept' => 'application/json'])
            ->assertOk()
            ->json('data');
        $replacementImagePath = str_replace(
            '/storage/',
            '',
            parse_url($replacedContent['image_url'], PHP_URL_PATH),
        );
        Storage::disk('public')->assertMissing($imagePath);
        Storage::disk('public')->assertExists($replacementImagePath);

        $this->getJson('/api/contents')
            ->assertOk()
            ->assertJsonPath('data.0.id', $replacedContent['id'])
            ->assertJsonPath('data.0.title', 'Content With Uploaded Cover')
            ->assertJsonPath('data.0.genre', 'Sci-Fi')
            ->assertJsonPath('data.0.jenis', 'Film')
            ->assertJsonPath('data.0.tahun', 2026)
            ->assertJsonPath('data.0.image_url', $replacedContent['image_url']);

        $this->postJson('/api/creator/contents', [
            'title' => 'Content With Invalid Upload',
            'image' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ], $headers)->assertUnprocessable();

        $secondContent = $this->postJson('/api/creator/contents', [
            'title' => 'Private Content',
        ], $headers)->assertCreated();

        $this->deleteJson('/api/creator/contents/'.$replacedContent['id'], $headers)
            ->assertNoContent();
        Storage::disk('public')->assertMissing($replacementImagePath);

        $otherCreator = $this->createUser('creator');
        $otherCreatorToken = auth('api')->login($otherCreator);
        $this->getJson('/api/creator/contents/'.$secondContent->json('data.id'), [
            'Authorization' => 'Bearer '.$otherCreatorToken,
        ])->assertNotFound();
    }

    public function test_public_contents_endpoint_includes_creator_posts_and_catalog_media(): void
    {
        $creator = $this->createUser('creator');
        $post = Content::create([
            'creator_id' => $creator->id,
            'title' => 'Creator post',
        ]);
        $media = Media::create([
            'title' => 'Catalog movie',
            'jenis' => 'Film',
            'genre' => 'Drama',
            'tahun' => 2024,
        ]);

        $this->getJson('/api/contents')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $post->id,
                'title' => 'Creator post',
                'type' => 'creator',
            ])
            ->assertJsonFragment([
                'id' => $media->id,
                'title' => 'Catalog movie',
                'type' => 'media',
                'jenis' => 'Film',
            ]);

        $this->getJson('/api/media')->assertNotFound();
    }

    public function test_media_catalog_crud_uses_the_unified_contents_routes(): void
    {
        $created = $this->postJson('/api/contents', [
            'title' => 'Unified Catalog Film',
            'jenis' => 'Film',
            'genre' => 'Drama',
            'tahun' => 2022,
            'type' => 'creator',
        ])->assertCreated()
            ->assertJsonPath('data.type', 'media')
            ->assertJsonPath('data.title', 'Unified Catalog Film');

        $mediaId = $created->json('data.id');
        $this->assertDatabaseHas('contents', [
            'id' => $mediaId,
            'content_type' => 'media',
        ]);

        $this->getJson('/api/contents/'.$mediaId)
            ->assertOk()
            ->assertJsonPath('data.type', 'media')
            ->assertJsonPath('data.jenis', 'Film');
        $this->patchJson('/api/contents/'.$mediaId, [
            'tahun' => 2023,
            'type' => 'creator',
        ])
            ->assertOk()
            ->assertJsonPath('data.type', 'media')
            ->assertJsonPath('data.tahun', 2023);
        $this->postJson('/api/contents', [
            'title' => 'Unified Catalog Film',
            'jenis' => 'Film',
        ])->assertUnprocessable();
        $this->deleteJson('/api/contents/'.$mediaId)->assertOk();
        $this->assertDatabaseMissing('contents', ['id' => $mediaId]);
    }

    public function test_users_directory_is_creator_only_and_exposes_role_without_password(): void
    {
        $user = $this->createUser('user');
        $creator = $this->createUser('creator');

        $this->getJson('/api/users')->assertUnauthorized();

        $userToken = auth('api')->login($user);
        $this->getJson('/api/users', ['Authorization' => 'Bearer '.$userToken])
            ->assertForbidden();

        $creatorToken = auth('api')->login($creator);
        $this->getJson('/api/users', ['Authorization' => 'Bearer '.$creatorToken])
            ->assertOk()
            ->assertJsonFragment(['id' => $user->id, 'name' => $user->name, 'role' => 'user'])
            ->assertJsonFragment(['id' => $creator->id, 'name' => $creator->name, 'role' => 'creator'])
            ->assertJsonMissingPath('data.0.password');

        $this->getJson('/api/penggunas')->assertNotFound();
    }

    public function test_creator_image_upload_is_protected_and_validates_supported_images(): void
    {
        Storage::fake('public');

        $this->postJson('/api/creator/upload')->assertNotFound();

        $this->postJson('/api/creator/contents', [
            'title' => 'Unauthorized Content',
            'image' => UploadedFile::fake()->image('unauthorized.png'),
        ])->assertUnauthorized();

        $user = $this->createUser('user');
        $userToken = auth('api')->login($user);
        $this->postJson('/api/creator/contents', [
            'title' => 'Forbidden Content',
            'image' => UploadedFile::fake()->image('forbidden.png'),
        ], ['Authorization' => 'Bearer '.$userToken])->assertForbidden();

        $creator = $this->createUser('creator');
        $creatorToken = auth('api')->login($creator);
        $headers = ['Authorization' => 'Bearer '.$creatorToken];

        $upload = $this->postJson('/api/creator/contents', [
            'title' => 'Uploaded Content',
            'image' => UploadedFile::fake()->image('cover.png'),
        ], $headers)->assertCreated();

        $this->assertStringContainsString('/storage/uploads/', $upload->json('data.image_url'));
        $imagePath = str_replace(
            '/storage/',
            '',
            parse_url($upload->json('data.image_url'), PHP_URL_PATH),
        );
        Storage::disk('public')->assertExists($imagePath);

        $this->postJson('/api/creator/contents', [
            'title' => 'Invalid Upload',
            'image' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ], $headers)->assertUnprocessable();

        $oversized = $this->postJson('/api/creator/contents', [
            'title' => 'Oversized Upload',
            'image' => UploadedFile::fake()->image('oversized.png')->size(10241),
        ], $headers)->assertUnprocessable();

        $this->assertContains(
            'The image field must not be greater than 10240 kilobytes.',
            $oversized->json('errors.image'),
        );
    }

    public function test_database_seeder_provisions_a_creator_demo_account(): void
    {
        $this->seed();
        $this->seed();

        $creator = User::where('email', 'creator@example.com')->firstOrFail();
        $demoUser = User::where('email', 'user@example.com')->firstOrFail();
        $ordinaryUser = User::create([
            'name' => 'Default Role User',
            'email' => 'default-role@example.com',
            'password' => 'password123',
        ]);

        $this->assertSame('creator', $creator->role);
        $this->assertTrue(Hash::check('password', $creator->password));
        $this->assertSame('user', $demoUser->role);
        $this->assertTrue(Hash::check('password', $demoUser->password));
        $this->assertSame('user', $ordinaryUser->refresh()->role);
        $this->assertSame(1, Content::where('creator_id', $creator->id)->count());
        $this->assertTrue(Content::where('creator_id', $creator->id)->exists());
    }

    private function createUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.'-'.uniqid().'@example.com',
            'password' => 'password123',
            'role' => $role,
        ]);
    }
}
