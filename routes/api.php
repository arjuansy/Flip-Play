<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MediaRatingController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PenggunaController;
use Illuminate\Support\Facades\Route;

// === Autentikasi JWT (Rate-limited untuk mencegah brute-force & spam) ===
Route::prefix('auth')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });

    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// === Katalog Media FlipPlay (Publik) ===
Route::get('media', [MediaController::class, 'index']);
Route::get('media/{media}', [MediaController::class, 'show']);

// === Creator Studio — CRUD Media & Upload File (Protected: creator / admin) ===
Route::middleware(['auth:api', 'role:creator,admin'])->group(function () {
    Route::post('media', [MediaController::class, 'store']);
    Route::patch('media/{media}', [MediaController::class, 'update']);
    Route::delete('media/{media}', [MediaController::class, 'destroy']);
});

// === Rating Media (Khusus Pemilik Terautentikasi), Koleksi Pribadi, & Endpoint Modul 4 ===
Route::middleware('auth:api')->group(function () {
    // CRUD Rating Media milik pengguna aktif (skala 1-5, tanpa statistik/rata-rata)
    Route::get('ratings', [MediaRatingController::class, 'myRatings']);
    Route::get('ratings/{rating}', [MediaRatingController::class, 'show']);
    Route::patch('ratings/{rating}', [MediaRatingController::class, 'updateById']);
    Route::delete('ratings/{rating}', [MediaRatingController::class, 'destroyById']);

    Route::get('media/{media}/ratings', [MediaRatingController::class, 'indexByMedia']);
    Route::post('media/{media}/ratings', [MediaRatingController::class, 'store']);
    Route::patch('media/{media}/ratings', [MediaRatingController::class, 'update']);
    Route::delete('media/{media}/ratings', [MediaRatingController::class, 'destroy']);

    // Koleksi Pribadi
    Route::get('koleksi', [PenggunaController::class, 'myCollection']);
    Route::post('koleksi/{media}', [PenggunaController::class, 'attachMine']);
    Route::delete('koleksi/{media}', [PenggunaController::class, 'detachMine']);

    // Modul 4 Legacy Endpoints
    Route::get('penggunas', [PenggunaController::class, 'index']);
    Route::post('penggunas', [PenggunaController::class, 'store']);
    Route::get('penggunas/{pengguna}', [PenggunaController::class, 'show']);
    Route::post('penggunas/{pengguna}/media/{media}', [PenggunaController::class, 'attach']);
    Route::delete('penggunas/{pengguna}/media/{media}', [PenggunaController::class, 'detach']);
    Route::post('peminjaman', [PeminjamanController::class, 'store']);
    Route::patch('peminjaman/{peminjaman}/kembali', [PeminjamanController::class, 'returnMedia']);
});
