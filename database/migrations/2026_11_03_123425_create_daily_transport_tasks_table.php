<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_transport_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transport_contract_id')->constrained('transport_contracts')->onDelete('cascade');
            $table->date('tanggal');
            
            // Status untuk rute Antar Pagi
            // abaikan = jika tipe layanan hanya jemput_saja
            $table->enum('status_antar', ['abaikan', 'pending', 'selesai', 'tidak_masuk'])->default('pending');
            
            // Status untuk rute Jemput Siang/Sore
            // abaikan = jika tipe layanan hanya antar_saja
            $table->enum('status_jemput', ['abaikan', 'pending', 'selesai', 'tidak_masuk'])->default('pending');
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_transport_tasks');
    }
};