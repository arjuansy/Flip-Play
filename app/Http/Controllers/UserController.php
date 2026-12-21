<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index()
    {
        return UserResource::collection(User::query()->get());
    }

    public function store(StoreUserRequest $request)
    {
        $validated = $request->validated();
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'] ?? Str::random(64),
            'role' => 'user',
        ]);

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(User $user)
    {
        return new UserResource($user->load(['media.activeLoans', 'loans.media.activeLoans']));
    }

    public function attach(User $user, Media $media)
    {
        if ($user->media()->whereKey($media->id)->exists()) {
            return response()->json(['message' => 'Media sudah ada dalam koleksi pengguna'], 409);
        }

        $user->media()->attach($media->id);

        return (new UserResource($user->load('media.activeLoans')))
            ->response()
            ->setStatusCode(200);
    }

    public function detach(User $user, Media $media)
    {
        if (! $user->media()->whereKey($media->id)->exists()) {
            return response()->json(['message' => 'Media tidak ada dalam koleksi pengguna'], 404);
        }

        $user->media()->detach($media->id);

        return (new UserResource($user->load('media.activeLoans')))
            ->response()
            ->setStatusCode(200);
    }
}
