<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRatingRequest;
use App\Http\Resources\MediaRatingResource;
use App\Models\Media;
use App\Models\MediaRating;
use Illuminate\Http\JsonResponse;

class MediaRatingController extends Controller
{
    /**
     * Menampilkan daftar seluruh rating milik pengguna yang sedang terautentikasi.
     */
    public function myRatings(): JsonResponse
    {
        $user = auth('api')->user();

        $ratings = MediaRating::query()
            ->where('user_id', $user->id)
            ->with(['user:id,name,role', 'media'])
            ->latest('updated_at')
            ->get();

        return response()->json([
            'data' => MediaRatingResource::collection($ratings),
        ]);
    }

    /**
     * Menampilkan rating milik pengguna yang sedang terautentikasi pada satu media.
     * Pengguna hanya dapat melihat rating miliknya sendiri (bukan milik pengguna lain).
     */
    public function indexByMedia(Media $media): JsonResponse
    {
        $user = auth('api')->user();

        $ratings = MediaRating::query()
            ->where('user_id', $user->id)
            ->where('media_id', $media->id)
            ->with(['user:id,name,role', 'media'])
            ->get();

        $myRating = $ratings->first();

        return response()->json([
            'media_id' => $media->id,
            'my_rating' => $myRating ? new MediaRatingResource($myRating) : null,
            'data' => MediaRatingResource::collection($ratings),
        ]);
    }

    /**
     * Menampilkan detail satu rating berdasarkan ID (wajib milik pengguna terautentikasi).
     */
    public function show(MediaRating $rating): JsonResponse
    {
        $user = auth('api')->user();

        if ((int) $rating->user_id !== (int) $user->id) {
            return response()->json([
                'message' => 'Akses ditolak. Kamu hanya dapat melihat rating milikmu sendiri.',
            ], 403);
        }

        $rating->load(['user:id,name,role', 'media']);

        return response()->json([
            'data' => new MediaRatingResource($rating),
        ]);
    }

    /**
     * Memberikan rating baru (bilangan bulat 1-5) terhadap suatu media.
     * Menolak duplikat kombinasi (user_id, media_id) dengan HTTP 409 Conflict.
     */
    public function store(StoreMediaRatingRequest $request, Media $media): JsonResponse
    {
        $user = auth('api')->user();
        $validated = $request->validated();

        $exists = MediaRating::query()
            ->where('user_id', $user->id)
            ->where('media_id', $media->id)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Kamu sudah memberikan rating untuk media ini. Setiap pengguna hanya dapat memberikan satu rating per media.',
            ], 409);
        }

        $rating = MediaRating::create([
            'user_id' => $user->id,
            'media_id' => $media->id,
            'score' => (int) $validated['score'],
            'review' => isset($validated['review']) && trim($validated['review']) !== ''
                ? trim($validated['review'])
                : null,
        ]);

        $rating->load(['user:id,name,role', 'media']);

        return response()->json([
            'message' => 'Rating berhasil disimpan.',
            'data' => new MediaRatingResource($rating),
        ], 201);
    }

    /**
     * Mengubah rating milik pengguna terautentikasi pada suatu media.
     */
    public function update(StoreMediaRatingRequest $request, Media $media): JsonResponse
    {
        $user = auth('api')->user();
        $validated = $request->validated();

        $rating = MediaRating::query()
            ->where('user_id', $user->id)
            ->where('media_id', $media->id)
            ->first();

        if (! $rating) {
            return response()->json([
                'message' => 'Kamu belum memberikan rating pada media ini.',
            ], 404);
        }

        $rating->score = (int) $validated['score'];
        if (array_key_exists('review', $validated)) {
            $rating->review = $validated['review'] !== null && trim($validated['review']) !== ''
                ? trim($validated['review'])
                : null;
        }
        $rating->save();

        $rating->load(['user:id,name,role', 'media']);

        return response()->json([
            'message' => 'Rating berhasil diperbarui.',
            'data' => new MediaRatingResource($rating),
        ]);
    }

    /**
     * Menghapus rating milik pengguna terautentikasi pada suatu media.
     */
    public function destroy(Media $media): JsonResponse
    {
        $user = auth('api')->user();

        $rating = MediaRating::query()
            ->where('user_id', $user->id)
            ->where('media_id', $media->id)
            ->first();

        if (! $rating) {
            return response()->json([
                'message' => 'Rating milikmu pada media ini tidak ditemukan.',
            ], 404);
        }

        $rating->delete();

        return response()->json([
            'message' => 'Rating berhasil dihapus.',
        ]);
    }

    /**
     * Mengubah rating berdasarkan ID rating (wajib milik pengguna terautentikasi).
     */
    public function updateById(StoreMediaRatingRequest $request, MediaRating $rating): JsonResponse
    {
        $user = auth('api')->user();

        if ((int) $rating->user_id !== (int) $user->id) {
            return response()->json([
                'message' => 'Akses ditolak. Kamu hanya dapat mengubah rating milikmu sendiri.',
            ], 403);
        }

        $validated = $request->validated();
        $rating->score = (int) $validated['score'];
        if (array_key_exists('review', $validated)) {
            $rating->review = $validated['review'] !== null && trim($validated['review']) !== ''
                ? trim($validated['review'])
                : null;
        }
        $rating->save();

        $rating->load(['user:id,name,role', 'media']);

        return response()->json([
            'message' => 'Rating berhasil diperbarui.',
            'data' => new MediaRatingResource($rating),
        ]);
    }

    /**
     * Menghapus rating berdasarkan ID rating (wajib milik pengguna terautentikasi).
     */
    public function destroyById(MediaRating $rating): JsonResponse
    {
        $user = auth('api')->user();

        if ((int) $rating->user_id !== (int) $user->id) {
            return response()->json([
                'message' => 'Akses ditolak. Kamu hanya dapat menghapus rating milikmu sendiri.',
            ], 403);
        }

        $rating->delete();

        return response()->json([
            'message' => 'Rating berhasil dihapus.',
        ]);
    }
}
