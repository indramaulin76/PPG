<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('share_links', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('kelompok_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('jamaah_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('dibuat_oleh')->constrained('users')->onDelete('cascade');
            $table->boolean('aktif')->default(true);
            $table->timestamp('kedaluwarsa')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE share_links ADD CONSTRAINT share_links_target_check CHECK (kelompok_id IS NOT NULL OR jamaah_id IS NOT NULL)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('share_links');
    }
};
