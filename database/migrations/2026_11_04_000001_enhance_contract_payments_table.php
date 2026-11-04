<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('contract_payments', function (Blueprint $table) {
            // Ubah amount ke decimal untuk akurasi nilai mata uang
            $table->decimal('amount', 14, 2)->change();
            // Cegah duplikasi pencairan untuk minggu yang sama pada satu kontrak
            $table->unique(['catering_contract_id', 'week_label'], 'unique_contract_week_payment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contract_payments', function (Blueprint $table) {
            $table->dropUnique('unique_contract_week_payment');
            $table->integer('amount')->change();
        });
    }
};
