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
    Schema::create('drivers', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // Relasi ke akun login
        $table->string('nomor_sim')->nullable();
        $table->string('plat_nomor')->nullable();
        $table->string('jenis_kendaraan')->nullable(); // misal: Avanza, Elf
        $table->integer('kapasitas_kursi')->default(4);
        $table->string('kontak_darurat')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
