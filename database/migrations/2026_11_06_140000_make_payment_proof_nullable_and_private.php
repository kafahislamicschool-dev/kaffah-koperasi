<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bukti transfer kini berisi gambar rekening & nominal — dokumen
        // sensitif. Kolomnya dijadikan nullable karena admin juga bisa
        // mencatat pembayaran tanpa bukti (mis. transfer tunai di kantor).
        Schema::table('contract_payments', function (Blueprint $table) {
            $table->string('payment_proof_path')->nullable()->change();
        });
        Schema::table('transport_payments', function (Blueprint $table) {
            $table->string('payment_proof_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('contract_payments', function (Blueprint $table) {
            $table->string('payment_proof_path')->nullable(false)->change();
        });
        Schema::table('transport_payments', function (Blueprint $table) {
            $table->string('payment_proof_path')->nullable(false)->change();
        });
    }
};
