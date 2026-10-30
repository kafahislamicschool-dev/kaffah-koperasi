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
        Schema::create('academic_calendars', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique(); // Tidak boleh ada tanggal ganda
            $table->string('keterangan'); // Contoh: "Libur Semester", "Idul Fitri"
            $table->boolean('is_libur')->default(true); // Penanda bahwa ini hari libur
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_calendars');
    }
};
