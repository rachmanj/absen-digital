<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('employee')->after('password');
            $table->string('employee_code')->nullable()->unique()->after('role');
            $table->string('phone')->nullable()->after('employee_code');
            $table->foreignId('office_id')->nullable()->after('phone')->constrained()->nullOnDelete();
            $table->foreignId('shift_id')->nullable()->after('office_id')->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('shift_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('office_id');
            $table->dropConstrainedForeignId('shift_id');
            $table->dropColumn(['role', 'employee_code', 'phone', 'is_active']);
        });
    }
};
