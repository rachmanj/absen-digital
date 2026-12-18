<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('face_photo_pending')->nullable()->after('face_descriptor');
            $table->json('face_descriptor_pending')->nullable()->after('face_photo_pending');
            $table->timestamp('face_submitted_at')->nullable()->after('face_descriptor_pending');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['face_photo_pending', 'face_descriptor_pending', 'face_submitted_at']);
        });
    }
};
