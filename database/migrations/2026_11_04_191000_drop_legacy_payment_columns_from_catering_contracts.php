<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu sumber kebenaran pembayaran katering = tabel contract_payments
     * (riwayat per termin dengan bukti). Kolom payment_proof_path & paid_at
     * di catering_contracts adalah warisan alur lama yang sudah tidak
     * dipakai controller/view manapun — dihapus agar tidak ada dua sumber
     * yang bisa saling bertentangan. payment_status TETAP (dihitung dari
     * contract_payments).
     */
    public function up(): void
    {
        Schema::table('catering_contracts', function (Blueprint $table) {
            $table->dropColumn(['payment_proof_path', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::table('catering_contracts', function (Blueprint $table) {
            $table->string('payment_proof_path')->nullable();
            $table->timestamp('paid_at')->nullable();
        });
    }
};
