<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rfid_cards', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 29)->unique();
            $table->foreignId('jamaah_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_scanned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('attendance_events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->date('held_on')->index();
            $table->boolean('is_active')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('jamaah_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rfid_card_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('scanned_at');
            $table->timestamps();
            $table->unique(['attendance_event_id', 'jamaah_id']);
            $table->index(['attendance_event_id', 'scanned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_events');
        Schema::dropIfExists('rfid_cards');
    }
};
