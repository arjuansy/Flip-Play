<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropColumnConstraints('media_pengguna', 'pengguna_id');

        Schema::table('media_pengguna', function (Blueprint $table) {
            $table->renameColumn('pengguna_id', 'user_id');
        });

        Schema::table('media_pengguna', function (Blueprint $table) {
            $table->index('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->dropColumnConstraints('peminjaman', 'pengguna_id');

        Schema::table('peminjaman', function (Blueprint $table) {
            $table->renameColumn('pengguna_id', 'user_id');
        });

        Schema::table('peminjaman', function (Blueprint $table) {
            $table->index('user_id');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn('is_available');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->boolean('is_available')->default(true);
        });

        DB::table('media')
            ->whereIn('id', DB::table('peminjaman')->select('media_id')->whereNull('returned_at'))
            ->update(['is_available' => false]);

        $this->dropColumnConstraints('media_pengguna', 'user_id');

        Schema::table('media_pengguna', function (Blueprint $table) {
            $table->renameColumn('user_id', 'pengguna_id');
        });

        Schema::table('media_pengguna', function (Blueprint $table) {
            $table->index('pengguna_id');
            $table->foreign('pengguna_id')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->dropColumnConstraints('peminjaman', 'user_id');

        Schema::table('peminjaman', function (Blueprint $table) {
            $table->renameColumn('user_id', 'pengguna_id');
        });

        Schema::table('peminjaman', function (Blueprint $table) {
            $table->index('pengguna_id');
            $table->foreign('pengguna_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    private function dropColumnConstraints(string $tableName, string $columnName): void
    {
        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            if ($foreignKey['columns'] === [$columnName]) {
                $foreignKeyName = DB::connection()->getDriverName() === 'sqlite'
                    ? $foreignKey['columns']
                    : $foreignKey['name'];

                Schema::table($tableName, function (Blueprint $table) use ($foreignKeyName) {
                    $table->dropForeign($foreignKeyName);
                });
            }
        }

        foreach (Schema::getIndexes($tableName) as $index) {
            if (! $index['primary'] && $index['columns'] === [$columnName]) {
                Schema::table($tableName, function (Blueprint $table) use ($index) {
                    $table->dropIndex($index['name']);
                });
            }
        }
    }
};
