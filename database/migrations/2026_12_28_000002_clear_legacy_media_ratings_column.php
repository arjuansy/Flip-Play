<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membersihkan nilai rating lama (> 5) pada kolom legacy media.rating
     * agar tidak ada lagi media dengan rating di atas skala 1-5.
     */
    public function up(): void
    {
        if (Schema::hasTable('media') && Schema::hasColumn('media', 'rating')) {
            DB::table('media')
                ->whereNotNull('rating')
                ->where('rating', '>', 5)
                ->update(['rating' => null]);
        }
    }

    public function down(): void
    {
        // Tidak perlu mengembalikan data rating legacy skala 0-10
    }
};
