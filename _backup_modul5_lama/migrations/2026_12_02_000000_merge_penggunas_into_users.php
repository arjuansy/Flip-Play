<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $userIds = [];

        foreach (DB::table('penggunas')->orderBy('id')->get() as $pengguna) {
            $userId = DB::table('users')->where('email', $pengguna->email)->value('id');

            if ($userId === null) {
                $userId = DB::table('users')->insertGetId([
                    'name' => $pengguna->nama,
                    'email' => $pengguna->email,
                    'email_verified_at' => null,
                    'password' => Hash::make(Str::random(64)),
                    'remember_token' => null,
                    'role' => 'user',
                    'created_at' => $pengguna->created_at,
                    'updated_at' => $pengguna->updated_at,
                ]);
            }

            $userIds[(int) $pengguna->id] = (int) $userId;
        }

        Schema::table('media_pengguna', function (Blueprint $table) {
            $table->dropForeign(['pengguna_id']);
        });
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->dropForeign(['pengguna_id']);
        });

        foreach ($userIds as $penggunaId => $userId) {
            if ($penggunaId === $userId) {
                continue;
            }

            $mediaAlreadyInCollection = DB::table('media_pengguna')
                ->where('pengguna_id', $userId)
                ->pluck('media_id');

            DB::table('media_pengguna')
                ->where('pengguna_id', $penggunaId)
                ->whereIn('media_id', $mediaAlreadyInCollection)
                ->delete();

            DB::table('media_pengguna')
                ->where('pengguna_id', $penggunaId)
                ->update(['pengguna_id' => $userId]);

            DB::table('peminjaman')
                ->where('pengguna_id', $penggunaId)
                ->update(['pengguna_id' => $userId]);
        }

        Schema::table('media_pengguna', function (Blueprint $table) {
            $table->foreign('pengguna_id')->references('id')->on('users')->cascadeOnDelete();
        });
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->foreign('pengguna_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::drop('penggunas');
    }

    public function down(): void
    {
        Schema::table('media_pengguna', function (Blueprint $table) {
            $table->dropForeign(['pengguna_id']);
        });
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->dropForeign(['pengguna_id']);
        });

        Schema::create('penggunas', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('email')->unique();
            $table->timestamps();
        });

        $penggunas = DB::table('users')->get(['id', 'name', 'email', 'created_at', 'updated_at'])
            ->map(fn ($user) => [
                'id' => $user->id,
                'nama' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ])->all();

        if ($penggunas !== []) {
            DB::table('penggunas')->insert($penggunas);
        }

        Schema::table('media_pengguna', function (Blueprint $table) {
            $table->foreign('pengguna_id')->references('id')->on('penggunas')->cascadeOnDelete();
        });
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->foreign('pengguna_id')->references('id')->on('penggunas')->restrictOnDelete();
        });
    }
};
