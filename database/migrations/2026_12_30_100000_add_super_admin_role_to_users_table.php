<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['super_admin', 'admin', 'director', 'approver', 'accounts'])->default('accounts')->change();
        });

        // Until now Super Admin was recognised by name; store it as a role instead.
        DB::table('users')->where('name', 'SV Director')->update(['role' => 'super_admin']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'super_admin')->update(['role' => 'director']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'director', 'approver', 'accounts'])->default('accounts')->change();
        });
    }
};
