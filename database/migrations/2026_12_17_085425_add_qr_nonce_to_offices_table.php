<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offices', function (Blueprint $table) {
            $table->string('qr_nonce', 32)->nullable()->after('qr_secret');
        });

        DB::table('offices')->whereNull('qr_nonce')->orderBy('id')->lazyById()->each(function (object $office): void {
            DB::table('offices')->where('id', $office->id)->update([
                'qr_nonce' => Str::random(16),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('offices', function (Blueprint $table) {
            $table->dropColumn('qr_nonce');
        });
    }
};
