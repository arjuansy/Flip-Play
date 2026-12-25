<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search', $request->query('judul', $request->query('q')));
        $jenis = $request->query('jenis');
        $perPage = (int) $request->query('per_page', 12);
        $perPage = max(1, min($perPage, 50));

        $relations = auth('api')->check() ? ['creator', 'penggunas'] : ['creator'];

        $query = Media::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('judul', 'like', '%'.$search.'%')
                        ->orWhere('genre', 'like', '%'.$search.'%')
                        ->orWhere('deskripsi', 'like', '%'.$search.'%');
                });
            })
            ->when($jenis && $jenis !== 'Semua', fn ($q) => $q->where('jenis', $jenis))
            ->with($relations)
            ->latest('id');

        return MediaResource::collection($query->paginate($perPage));
    }

    public function store(StoreMediaRequest $request)
    {
        $data = $request->validated();
        unset($data['cover']);

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('covers', 'public');
        }

        $data['creator_id'] = auth('api')->id();
        $data['is_available'] = $data['is_available'] ?? true;

        $media = Media::create($data);

        return (new MediaResource($media->load(['penggunas', 'creator'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Media $media)
    {
        $relations = auth('api')->check() ? ['creator', 'penggunas'] : ['creator'];

        return new MediaResource($media->load($relations));
    }

    public function update(StoreMediaRequest $request, Media $media)
    {
        if ($denied = $this->ensureCreatorOwnership($media)) {
            return $denied;
        }

        $data = $request->validated();
        unset($data['cover']);

        if ($request->hasFile('cover')) {
            if ($media->cover_path && Storage::disk('public')->exists($media->cover_path)) {
                Storage::disk('public')->delete($media->cover_path);
            }
            $data['cover_path'] = $request->file('cover')->store('covers', 'public');
        }

        $media->update($data);

        return new MediaResource($media->fresh()->load(['penggunas', 'creator']));
    }

    public function destroy(Media $media)
    {
        if ($denied = $this->ensureCreatorOwnership($media)) {
            return $denied;
        }

        if ($media->peminjamans()->exists()) {
            return response()->json([
                'message' => 'Media memiliki riwayat peminjaman dan tidak dapat dihapus.',
            ], 409);
        }

        if ($media->cover_path && Storage::disk('public')->exists($media->cover_path)) {
            Storage::disk('public')->delete($media->cover_path);
        }

        $media->delete();

        return response()->json([
            'message' => 'Media berhasil dihapus.',
        ], 200);
    }

    private function ensureCreatorOwnership(Media $media): ?JsonResponse
    {
        $user = auth('api')->user();

        if (
            $user
            && $user->role !== 'admin'
            && $media->creator_id !== null
            && (int) $media->creator_id !== (int) $user->id
        ) {
            return response()->json([
                'message' => 'Akses ditolak. Anda hanya dapat mengubah atau menghapus konten milik Anda sendiri.',
            ], 403);
        }

        return null;
    }
}
