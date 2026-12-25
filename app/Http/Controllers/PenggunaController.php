<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePenggunaRequest;
use App\Http\Resources\MediaResource;
use App\Http\Resources\PenggunaResource;
use App\Models\Media;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;

class PenggunaController extends Controller
{
    public function index()
    {
        return PenggunaResource::collection(Pengguna::with(['media', 'peminjamans.media'])->get());
    }

    public function store(StorePenggunaRequest $request)
    {
        $pengguna = Pengguna::create($request->validated());

        return (new PenggunaResource($pengguna))->response()->setStatusCode(201);
    }

    public function show(Pengguna $pengguna)
    {
        return new PenggunaResource($pengguna->load(['media', 'peminjamans.media']));
    }

    public function attach(Pengguna $pengguna, Media $media)
    {
        if ($pengguna->media()->whereKey($media->id)->exists()) {
            return response()->json(['message' => 'Media sudah ada dalam koleksi pengguna'], 409);
        }

        $pengguna->media()->attach($media->id);

        return (new PenggunaResource($pengguna->load('media')))
            ->response()
            ->setStatusCode(200);
    }

    public function detach(Pengguna $pengguna, Media $media)
    {
        if (! $pengguna->media()->whereKey($media->id)->exists()) {
            return response()->json(['message' => 'Media tidak ada dalam koleksi pengguna'], 404);
        }

        $pengguna->media()->detach($media->id);

        return (new PenggunaResource($pengguna->load('media')))
            ->response()
            ->setStatusCode(200);
    }

    public function myCollection(): JsonResponse
    {
        $pengguna = $this->resolveCurrentPengguna();
        $items = $pengguna->media()->with('creator')->latest('media.id')->get();

        return response()->json([
            'pengguna_id' => $pengguna->id,
            'data' => MediaResource::collection($items)->resolve(),
        ], 200);
    }

    public function attachMine(Media $media): JsonResponse
    {
        $pengguna = $this->resolveCurrentPengguna();

        if ($pengguna->media()->whereKey($media->id)->exists()) {
            return response()->json(['message' => 'Konten sudah ada di koleksi kamu.'], 409);
        }

        $pengguna->media()->attach($media->id);

        return response()->json([
            'message' => 'Konten berhasil disimpan ke koleksi.',
            'media_id' => $media->id,
        ], 201);
    }

    public function detachMine(Media $media): JsonResponse
    {
        $pengguna = $this->resolveCurrentPengguna();

        if (! $pengguna->media()->whereKey($media->id)->exists()) {
            return response()->json(['message' => 'Konten tidak ditemukan di koleksi kamu.'], 404);
        }

        $pengguna->media()->detach($media->id);

        return response()->json([
            'message' => 'Konten dihapus dari koleksi.',
            'media_id' => $media->id,
        ], 200);
    }

    private function resolveCurrentPengguna(): Pengguna
    {
        $user = auth('api')->user();

        return Pengguna::firstOrCreate(
            ['email' => $user->email],
            ['nama' => $user->name]
        );
    }
}
