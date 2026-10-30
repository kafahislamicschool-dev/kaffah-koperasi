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
        Schema::create('catering_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul_kontrak'); // Misal: "Katering Kelas 1 (Desember 2026)"
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('porsi_dasar'); // Target porsi misal 100 anak
            $table->decimal('harga_per_porsi', 10, 2); // Kesepakatan harga porsi
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catering_contracts');
    }
};
