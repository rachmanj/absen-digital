<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $headOffice = DB::table('offices')->where('site_code', 'HO')->first();

        if ($headOffice) {
            DB::table('users')
                ->where('role', 'admin')
                ->whereNull('office_id')
                ->update([
                    'office_id' => $headOffice->id,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        //
    }
};
