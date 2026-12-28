<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('keluargas', function (Blueprint $table) {
            $table->foreignId('kelompok_id')
                ->nullable()
                ->after('kepala_keluarga_id')
                ->constrained('kelompoks')
                ->nullOnDelete();
        });

        DB::table('keluargas')
            ->whereNull('kelompok_id')
            ->orderBy('id')
            ->eachById(function ($keluarga) {
                $kelompokId = null;

                if ($keluarga->kepala_keluarga_id) {
                    $kelompokId = DB::table('jamaahs')
                        ->where('id', $keluarga->kepala_keluarga_id)
                        ->value('kelompok_id');
                }

                if (! $kelompokId) {
                    $kelompokId = DB::table('jamaahs')
                        ->where('keluarga_id', $keluarga->id)
                        ->whereNotNull('kelompok_id')
                        ->value('kelompok_id');
                }

                if ($kelompokId) {
                    DB::table('keluargas')
                        ->where('id', $keluarga->id)
                        ->update(['kelompok_id' => $kelompokId]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('keluargas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kelompok_id');
        });
    }
};
