<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('check_in_device_id')->nullable()->after('check_in_method')->constrained('fingerprint_devices')->nullOnDelete();
            $table->unsignedTinyInteger('check_in_finger')->nullable()->after('check_in_device_id');
            $table->foreignId('check_out_device_id')->nullable()->after('check_out_method')->constrained('fingerprint_devices')->nullOnDelete();
            $table->unsignedTinyInteger('check_out_finger')->nullable()->after('check_out_device_id');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('check_in_device_id');
            $table->dropConstrainedForeignId('check_out_device_id');
            $table->dropColumn(['check_in_finger', 'check_out_finger']);
        });
    }
};
