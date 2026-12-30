<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_scan_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('jamaah_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rfid_card_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['recorded', 'already_recorded']);
            $table->timestamp('scanned_at');
            $table->timestamps();
            $table->index(['attendance_event_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_scan_events');
    }
};
