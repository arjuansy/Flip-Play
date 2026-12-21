<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            if (! Schema::hasColumn('media', 'rating')) {
                $table->decimal('rating', 3, 1)->nullable()->after('tahun');
            }
            if (! Schema::hasColumn('media', 'status_rilis')) {
                $table->string('status_rilis', 40)->nullable()->default('Completed')->after('rating');
            }
            if (! Schema::hasColumn('media', 'studio_author')) {
                $table->string('studio_author', 150)->nullable()->after('status_rilis');
            }
            if (! Schema::hasColumn('media', 'format_info')) {
                $table->string('format_info', 100)->nullable()->after('studio_author');
            }
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $cols = array_filter(
                ['rating', 'status_rilis', 'studio_author', 'format_info'],
                fn (string $col) => Schema::hasColumn('media', $col)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
