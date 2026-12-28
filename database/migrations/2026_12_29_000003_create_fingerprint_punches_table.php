<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fingerprint_punches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->nullable()->constrained('fingerprint_devices')->nullOnDelete();
            $table->string('pin', 64);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('punched_at');
            $table->string('direction', 8)->default('auto');
            $table->unsignedTinyInteger('score')->nullable();
            $table->unsignedTinyInteger('finger')->nullable();
            $table->text('raw_payload')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('attendance_id')->nullable()->constrained()->nullOnDelete();
            $table->string('error', 255)->nullable();
            $table->timestamps();

            $table->unique(['device_id', 'pin', 'punched_at', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fingerprint_punches');
    }
};
