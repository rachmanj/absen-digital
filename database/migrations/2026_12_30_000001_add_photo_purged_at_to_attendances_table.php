<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $t) {
            $t->timestamp('check_in_photo_purged_at')->nullable()->after('check_in_face_confidence');
            $t->timestamp('check_out_photo_purged_at')->nullable()->after('check_out_face_confidence');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $t) {
            $t->dropColumn('check_in_photo_purged_at');
            $t->dropColumn('check_out_photo_purged_at');
        });
    }
};
