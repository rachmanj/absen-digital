<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('attendances', 'session')) {
                $table->unsignedSmallInteger('session')->default(1)->after('date');
            }

            $table->index('user_id', 'attendances_user_id_index');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'date']);
            $table->unique(['user_id', 'date', 'session']);
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'date', 'session']);
            $table->unique(['user_id', 'date']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex('attendances_user_id_index');
            $table->dropColumn('session');
        });
    }
};
