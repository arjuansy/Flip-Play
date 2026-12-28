<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('media_ratings')) {
            Schema::create('media_ratings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
                $table->unsignedTinyInteger('score');
                $table->text('review')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'media_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('media_ratings');
    }
};
