<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_codes', function (Blueprint $table) {
            $table->boolean('needs_review')->default(false)->after('is_overridden');
            $table->string('review_reason', 191)->nullable()->after('needs_review');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_codes', function (Blueprint $table) {
            $table->dropColumn(['review_reason', 'needs_review']);
        });
    }
};
