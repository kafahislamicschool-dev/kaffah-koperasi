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
        Schema::create('daily_catering_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catering_contract_id')->constrained()->cascadeOnDelete();
            $table->date('tanggal'); // Tanggal tugas (Senin-Kamis)
            $table->integer('porsi_final'); // Default ikuti porsi_dasar, bisa diedit admin kalau ada yg absen
            
            // Kolom untuk diisi Vendor Katering
            $table->string('menu_1')->nullable();
            $table->string('menu_2')->nullable();
            $table->string('menu_3')->nullable();
            $table->string('menu_4')->nullable();
            $table->string('menu_5')->nullable();
            
            // Status task: 'pending', 'siap_dikirim', 'selesai'
            $table->string('status')->default('pending'); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_catering_tasks');
    }
};
