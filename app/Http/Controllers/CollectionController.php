<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCollectionRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    public function index(Request $request)
    {
        /** @var User $user */
        $user = auth('api')->user();
        $search = $request->query('search', $request->query('judul', $request->query('q')));
        $jenis = $request->query('jenis');

        $items = $user->collection()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('judul', 'like', '%'.$search.'%')
                        ->orWhere('genre', 'like', '%'.$search.'%')
                        ->orWhere('studio_author', 'like', '%'.$search.'%')
                        ->orWhere('deskripsi', 'like', '%'.$search.'%');
                });
            })
            ->when($jenis && $jenis !== 'Semua', fn ($query) => $query->where('jenis', $jenis))
            ->with(['creator', 'penggunas', 'users'])
            ->orderByPivot('created_at', 'desc')
            ->get();

        return MediaResource::collection($items)->additional([
            'meta' => [
                'total' => $items->count(),
            ],
        ]);
    }

    public function store(StoreCollectionRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $mediaId = (int) $request->validated('media_id');

        if ($user->collection()->whereKey($mediaId)->exists()) {
            return response()->json([
                'message' => 'Media sudah ada di koleksi.',
            ], 409);
        }

        $user->collection()->attach($mediaId);

        $savedMedia = $user->collection()
            ->with(['creator', 'penggunas', 'users'])
            ->whereKey($mediaId)
            ->firstOrFail();

        return response()->json([
            'message' => 'Media berhasil ditambahkan ke koleksi.',
            'data' => (new MediaResource($savedMedia))->resolve($request),
        ], 201);
    }

    public function destroy(Media $media): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        if (! $user->collection()->whereKey($media->id)->exists()) {
            return response()->json([
                'message' => 'Media tidak ada di koleksi.',
            ], 404);
        }

        $user->collection()->detach($media->id);

        return response()->json([
            'message' => 'Media berhasil dihapus dari koleksi.',
        ], 200);
    }
}
