<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\MediaRating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlipPlayRatingTest extends TestCase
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

    public function test_unauthenticated_user_cannot_access_any_rating_endpoint(): void
    {
        $creator = $this->createUserWithRole('Creator', 'creator@flipplay.test', 'creator');
        $media = Media::create([
            'judul' => 'Interstellar Rating Test',
            'jenis' => 'Film',
            'creator_id' => $creator->id,
        ]);

        $this->getJson('/api/ratings')->assertUnauthorized();
        $this->getJson("/api/media/{$media->id}/ratings")->assertUnauthorized();
        $this->postJson("/api/media/{$media->id}/ratings", ['score' => 5])->assertUnauthorized();
        $this->patchJson("/api/media/{$media->id}/ratings", ['score' => 4])->assertUnauthorized();
        $this->deleteJson("/api/media/{$media->id}/ratings")->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_read_update_and_delete_own_rating_1_to_5(): void
    {
        $creator = $this->createUserWithRole('Creator', 'creator@flipplay.test', 'creator');
        $user = $this->createUserWithRole('Raka User', 'raka@flipplay.test', 'user');

        $media = Media::create([
            'judul' => 'Frieren Rating Test',
            'jenis' => 'Anime',
            'creator_id' => $creator->id,
        ]);

        $token = auth('api')->login($user);

        // 1. CREATE rating (1-5) — user_id di body diabaikan, identitas wajib dari JWT
        $createRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/media/{$media->id}/ratings", [
                'user_id' => 9999,
                'score' => 4,
                'review' => 'Ceritanya hangat dan sangat menyentuh.',
            ]);

        $createRes
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.score', 4)
            ->assertJsonPath('data.score_label', 'Baik')
            ->assertJsonPath('data.review', 'Ceritanya hangat dan sangat menyentuh.')
            ->assertJsonMissingPath('average_score')
            ->assertJsonMissingPath('ratings_count');

        // Duplikat rating oleh user yang sama pada media yang sama -> 409 Conflict
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/media/{$media->id}/ratings", [
                'score' => 5,
            ])
            ->assertStatus(409);

        // 2. READ rating milik sendiri pada media & daftar semua rating saya
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/media/{$media->id}/ratings")
            ->assertOk()
            ->assertJsonPath('my_rating.score', 4)
            ->assertJsonPath('my_rating.score_label', 'Baik')
            ->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('average_score')
            ->assertJsonMissingPath('ratings_count');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/ratings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.media.judul', 'Frieren Rating Test')
            ->assertJsonPath('data.0.score_label', 'Baik');

        // 3. UPDATE rating milik sendiri
        $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/media/{$media->id}/ratings", [
                'score' => 5,
                'review' => 'Setelah ditonton ulang, sangat baik.',
            ])
            ->assertOk()
            ->assertJsonPath('data.score', 5)
            ->assertJsonPath('data.score_label', 'Sangat Baik')
            ->assertJsonMissingPath('average_score');

        $this->assertDatabaseHas('media_ratings', [
            'user_id' => $user->id,
            'media_id' => $media->id,
            'score' => 5,
        ]);

        // 4. DELETE rating milik sendiri
        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/media/{$media->id}/ratings")
            ->assertOk()
            ->assertJsonMissingPath('average_score');

        $this->assertDatabaseMissing('media_ratings', [
            'user_id' => $user->id,
            'media_id' => $media->id,
        ]);

        // Delete ulang yang sudah terhapus -> 404
        $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/media/{$media->id}/ratings")
            ->assertNotFound();
    }

    public function test_user_cannot_view_update_or_delete_another_users_rating_and_invalid_scores_rejected(): void
    {
        $creator = $this->createUserWithRole('Creator', 'creator@flipplay.test', 'creator');
        $owner = $this->createUserWithRole('Pemilik Rating', 'owner@flipplay.test', 'user');
        $other = $this->createUserWithRole('User Lain', 'other@flipplay.test', 'user');

        $media = Media::create([
            'judul' => 'Vagabond Rating Test',
            'jenis' => 'Manga',
            'creator_id' => $creator->id,
        ]);

        $rating = MediaRating::create([
            'user_id' => $owner->id,
            'media_id' => $media->id,
            'score' => 5,
            'review' => 'Artwork luar biasa.',
        ]);

        $otherToken = auth('api')->login($other);

        // User lain tidak dapat melihat rating milik $owner pada media tersebut maupun via /api/ratings
        $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->getJson("/api/media/{$media->id}/ratings")
            ->assertOk()
            ->assertJsonPath('my_rating', null)
            ->assertJsonCount(0, 'data');

        $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->getJson('/api/ratings')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // User lain ditolak 403 saat melihat, mengubah, atau menghapus ID rating milik $owner
        $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->getJson("/api/ratings/{$rating->id}")
            ->assertForbidden();

        $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->patchJson("/api/ratings/{$rating->id}", ['score' => 1])
            ->assertForbidden();

        $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->deleteJson("/api/ratings/{$rating->id}")
            ->assertForbidden();

        // Sistem wajib menolak nilai rating tidak valid (< 1, > 5, desimal, non-angka) -> 422
        foreach ([0, 6, -1, 3.5, 'bagus'] as $invalidScore) {
            $this->withHeader('Authorization', "Bearer {$otherToken}")
                ->postJson("/api/media/{$media->id}/ratings", ['score' => $invalidScore])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['score']);
        }
    }
}
