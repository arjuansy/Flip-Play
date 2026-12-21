<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->text('deskripsi')->nullable()->after('tahun');
            $table->string('cover_path')->nullable()->after('deskripsi');
            $table->foreignId('creator_id')->nullable()->after('cover_path')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropConstrainedForeignId('creator_id');
            $table->dropColumn(['deskripsi', 'cover_path']);
        });
    }
};
