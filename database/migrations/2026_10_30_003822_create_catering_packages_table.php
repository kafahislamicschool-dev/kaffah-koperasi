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
        Schema::create('catering_packages', function (Blueprint $table) {
            $table->id();
            // Relasi ke tabel users (khusus akun dengan role vendor)
            $table->foreignId('vendor_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama_paket');
            $table->text('deskripsi')->nullable(); // Catatan menu atau deskripsi gizi
            $table->decimal('harga', 10, 2); // Format harga/uang
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catering_packages');
    }
};
