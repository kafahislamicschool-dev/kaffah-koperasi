<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel notifikasi database standar Laravel.
 *
 * Sebelumnya belum ada sama sekali, padahal model User sudah memakai trait
 * Notifiable. Tanpa tabel ini, setiap panggilan ->notify() akan gagal dan
 * admin tidak pernah tahu driver sudah menyelesaikan perjalanan.
 *
 * Kenapa database, bukan mail/WA: admin bekerja di panel, jadi lonceng
 * notifikasi jauh lebih cepat dan tidak bergantung layanan eksternal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
