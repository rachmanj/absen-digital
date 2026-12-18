<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('face_photo')->nullable()->after('is_active');
            $table->json('face_descriptor')->nullable()->after('face_photo');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->unsignedTinyInteger('check_in_face_confidence')->nullable()->after('check_in_photo');
            $table->unsignedTinyInteger('check_out_face_confidence')->nullable()->after('check_out_photo');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['face_photo', 'face_descriptor']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['check_in_face_confidence', 'check_out_face_confidence']);
        });
    }
};
