<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->string('home_site_code', 10)->nullable();
            $table->string('visit_site_code', 10)->nullable();
            $table->string('day_type', 20)->nullable();
            $table->string('auto_code', 20)->nullable();
            $table->string('final_code', 20)->nullable();
            $table->boolean('is_overridden')->default(false);
            $table->text('override_reason')->nullable();
            $table->decimal('overtime_hours', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'work_date']);
            $table->index('home_site_code');
            $table->index('visit_site_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_codes');
    }
};
