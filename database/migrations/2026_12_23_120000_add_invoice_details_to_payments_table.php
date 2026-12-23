<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('invoice_number')->nullable()->after('description');
            $table->date('invoice_date')->nullable()->after('invoice_number');
            $table->string('dn_number')->nullable()->after('invoice_date');
            $table->string('po_number')->nullable()->after('dn_number');
            $table->text('additional_info')->nullable()->after('po_number');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['invoice_number', 'invoice_date', 'dn_number', 'po_number', 'additional_info']);
        });
    }
};
