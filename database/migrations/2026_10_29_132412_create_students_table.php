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
    Schema::create('students', function (Blueprint $table) {
        $table->id();
        $table->string('nis')->unique();
        $table->string('nama_lengkap');
        $table->string('kelas'); // misal: 1A, 2B
        $table->text('alamat_rumah')->nullable();
        $table->string('titik_kordinat')->nullable(); // Untuk gmaps
        $table->string('nama_ortu');
        $table->string('kontak_ortu');
        $table->text('catatan_khusus')->nullable(); // Alergi / kondisi medis
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
