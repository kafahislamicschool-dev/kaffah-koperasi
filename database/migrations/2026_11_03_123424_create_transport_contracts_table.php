<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('users')->onDelete('cascade');
            $table->unsignedBigInteger('student_id');
            
            // Tambahan data spesifik untuk kebutuhan driver
            $table->string('maps_link')->nullable(); 
            $table->string('no_wa_ortu')->nullable();
            
            // antar_saja, jemput_saja, atau antar_jemput
            $table->enum('tipe_layanan', ['antar_saja', 'jemput_saja', 'antar_jemput']); 
            
            // Tarif untuk 1x jalan (Contoh: Rp 20.000).
            $table->integer('tarif_per_jalan'); 
            
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(true);
            
            // Status tagihan/cicilan keseluruhan kontrak
            $table->enum('payment_status', ['belum_lunas', 'lunas'])->default('belum_lunas');
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_contracts');
    }
};