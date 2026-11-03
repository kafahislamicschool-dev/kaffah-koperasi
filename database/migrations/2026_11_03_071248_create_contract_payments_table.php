<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_payments', function (Blueprint $table) {
            $table->id();
            // Relasi ke tabel kontrak induk
            $table->foreignId('catering_contract_id')->constrained('catering_contracts')->onDelete('cascade');
            
            // Untuk menandai ini pembayaran minggu ke berapa (menggunakan label dari UI)
            $table->string('week_label'); 
            
            // Nominal yang dibayarkan untuk minggu tersebut
            $table->integer('amount'); 
            
            // Path gambar bukti transfer
            $table->string('payment_proof_path'); 
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_payments');
    }
};