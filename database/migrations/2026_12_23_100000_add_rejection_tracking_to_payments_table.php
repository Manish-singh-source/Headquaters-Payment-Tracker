<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('rejected_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            $table->timestamp('resubmitted_at')->nullable()->after('rejected_at');
        });

        // Rejections used to be stored in approved_by / approved_at: move them to the new columns.
        DB::table('payments')->where('status', 'rejected')->update([
            'rejected_by' => DB::raw('approved_by'),
            'rejected_at' => DB::raw('approved_at'),
            'approved_by' => null,
            'approved_at' => null,
        ]);
    }

    public function down(): void
    {
        DB::table('payments')->where('status', 'rejected')->update([
            'approved_by' => DB::raw('rejected_by'),
            'approved_at' => DB::raw('rejected_at'),
        ]);

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn(['rejected_at', 'resubmitted_at']);
        });
    }
};
