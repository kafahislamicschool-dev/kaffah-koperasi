<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat pencairan gaji driver, meniru struktur contract_payments
     * (katering) agar pola kerja admin konsisten.
     *
     * Sebelumnya transport hanya punya enum payment_status tanpa bukti,
     * nominal, atau jejak per-termin — berisiko saat ada sengketa.
     */
    public function up(): void
    {
        Schema::create('transport_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transport_contract_id')->constrained('transport_contracts')->cascadeOnDelete();
            $table->string('period_label'); // label termin, mis. "Minggu ke-2 (10-16 Nov 2026)"
            $table->json('task_ids'); // trip mana saja yang tercakup pencairan ini
            $table->decimal('amount', 14, 2);
            $table->string('payment_proof_path');
            $table->timestamps();

            // Cegah duplikasi pencairan untuk termin yang sama pada satu kontrak
            $table->unique(['transport_contract_id', 'period_label'], 'unique_transport_week_payment');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_payments');
    }
};
