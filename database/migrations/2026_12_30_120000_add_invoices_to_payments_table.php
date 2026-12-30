<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // One payment can cover several invoices: [{number, amount}]
            $table->json('invoices')->nullable()->after('description');
            // Holds all invoice numbers joined together, so it needs more than 255 characters
            $table->text('invoice_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('invoices');
        });
    }
};
