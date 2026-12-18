<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_code_traces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_code_id')->constrained('attendance_codes')->cascadeOnDelete();
            $table->string('rule_key');
            $table->text('explanation');
            $table->json('inputs')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_code_traces');
    }
};
