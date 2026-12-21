<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PenggunaController;
use Illuminate\Support\Facades\Route;

// === Autentikasi JWT ===
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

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

// === Koleksi Pribadi Akun User / Pengguna (Protected: semua role terautentikasi) ===
Route::middleware('auth:api')->group(function () {
    Route::get('collections', [CollectionController::class, 'index']);
    Route::post('collections', [CollectionController::class, 'store']);
    Route::delete('collections/{media}', [CollectionController::class, 'destroy']);
});

// === Pengguna, Koleksi, & Peminjaman (Modul 4) ===
Route::get('penggunas', [PenggunaController::class, 'index']);
Route::post('penggunas', [PenggunaController::class, 'store']);
Route::get('penggunas/{pengguna}', [PenggunaController::class, 'show']);
Route::post('penggunas/{pengguna}/media/{media}', [PenggunaController::class, 'attach']);
Route::delete('penggunas/{pengguna}/media/{media}', [PenggunaController::class, 'detach']);
Route::post('peminjaman', [PeminjamanController::class, 'store']);
Route::patch('peminjaman/{peminjaman}/kembali', [PeminjamanController::class, 'returnMedia']);
