<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropForeignKeysForColumn('contents', 'creator_id');

        Schema::table('contents', function (Blueprint $table) {
            $table->string('content_type')->default('creator');
            $table->string('jenis')->nullable();
            $table->string('genre')->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->unsignedBigInteger('legacy_media_id')->nullable()->unique();
            $table->string('media_title_key')->nullable()->unique();
            $table->unsignedBigInteger('creator_id')->nullable()->change();
        });

        Schema::table('contents', function (Blueprint $table) {
            $table->foreign('creator_id')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->dropForeignKeysForColumn('media_pengguna', 'media_id');
        $this->dropForeignKeysForColumn('peminjaman', 'media_id');

        $nextId = (int) DB::table('contents')->max('id');
        foreach (DB::table('media')->orderBy('id')->get() as $media) {
            $nextId++;
            DB::table('contents')->insert([
                'id' => $nextId,
                'creator_id' => null,
                'title' => $media->judul,
                'description' => null,
                'image_url' => null,
                'content_type' => 'media',
                'jenis' => $media->jenis,
                'genre' => $media->genre,
                'tahun' => $media->tahun,
                'legacy_media_id' => $media->id,
                'media_title_key' => $media->judul,
                'created_at' => $media->created_at,
                'updated_at' => $media->updated_at,
            ]);

            DB::table('media_pengguna')
                ->where('media_id', $media->id)
                ->update(['media_id' => $nextId]);
            DB::table('peminjaman')
                ->where('media_id', $media->id)
                ->update(['media_id' => $nextId]);
        }

        Schema::drop('media');
        $this->addMediaForeignKeys('contents');
    }

    public function down(): void
    {
        $this->dropForeignKeysForColumn('media_pengguna', 'media_id');
        $this->dropForeignKeysForColumn('peminjaman', 'media_id');

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('judul')->unique();
            $table->string('jenis');
            $table->string('genre')->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->timestamps();
        });

        foreach (DB::table('contents')->where('content_type', 'media')->orderBy('id')->get() as $content) {
            $legacyId = $content->legacy_media_id ?? $content->id;
            DB::table('media')->insert([
                'id' => $legacyId,
                'judul' => $content->title,
                'jenis' => $content->jenis,
                'genre' => $content->genre,
                'tahun' => $content->tahun,
                'created_at' => $content->created_at,
                'updated_at' => $content->updated_at,
            ]);

            DB::table('media_pengguna')
                ->where('media_id', $content->id)
                ->update(['media_id' => $legacyId]);
            DB::table('peminjaman')
                ->where('media_id', $content->id)
                ->update(['media_id' => $legacyId]);
        }

        DB::table('contents')->where('content_type', 'media')->delete();
        $this->addMediaForeignKeys('media');

        $this->dropForeignKeysForColumn('contents', 'creator_id');
        Schema::table('contents', function (Blueprint $table) {
            $table->dropUnique('contents_legacy_media_id_unique');
            $table->dropUnique('contents_media_title_key_unique');
        });
        Schema::table('contents', function (Blueprint $table) {
            $table->dropColumn(['content_type', 'jenis', 'genre', 'tahun', 'legacy_media_id', 'media_title_key']);
            $table->unsignedBigInteger('creator_id')->nullable(false)->change();
        });
        Schema::table('contents', function (Blueprint $table) {
            $table->foreign('creator_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    private function dropForeignKeysForColumn(string $tableName, string $columnName): void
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
    }

    private function addMediaForeignKeys(string $targetTable): void
    {
        Schema::table('media_pengguna', function (Blueprint $table) use ($targetTable) {
            $table->foreign('media_id')->references('id')->on($targetTable)->cascadeOnDelete();
        });
        Schema::table('peminjaman', function (Blueprint $table) use ($targetTable) {
            $table->foreign('media_id')->references('id')->on($targetTable)->restrictOnDelete();
        });
    }
};
