<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Resources\LoanResource;
use App\Models\Loan;
use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    public function store(StoreLoanRequest $request)
    {
        $data = $request->validated();

        return DB::transaction(function () use ($data) {
            $media = Media::query()->lockForUpdate()->findOrFail($data['media_id']);

            if ($media->activeLoans()->exists()) {
                return response()->json(['message' => 'Media sedang dipinjam'], 409);
            }

            $user = User::findOrFail($data['pengguna_id']);
            $collectionExisted = $user->media()->whereKey($data['media_id'])->exists();

            $loan = Loan::create([
                'user_id' => $data['pengguna_id'],
                'media_id' => $data['media_id'],
                'borrowed_at' => now(),
                'collection_existed' => $collectionExisted,
            ]);

            $user->media()->syncWithoutDetaching([$data['media_id']]);

            return (new LoanResource($loan->load(['user', 'media.activeLoans'])))
                ->response()
                ->setStatusCode(201);
        });
    }

    public function returnMedia(Loan $loan)
    {
        return DB::transaction(function () use ($loan) {
            $updated = Loan::query()
                ->whereKey($loan->id)
                ->whereNull('returned_at')
                ->update(['returned_at' => now()]);

            if ($updated === 0) {
                return response()->json(['message' => 'Peminjaman sudah dikembalikan'], 409);
            }

            if (! $loan->collection_existed) {
                $loan->user->media()->detach($loan->media_id);
            }

            return (new LoanResource($loan->fresh()->load([
                'user',
                'media.activeLoans',
            ])))
                ->response()
                ->setStatusCode(200);
        });
    }
}
