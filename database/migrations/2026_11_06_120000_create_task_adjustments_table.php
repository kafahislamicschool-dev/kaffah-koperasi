<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak audit koreksi manual admin atas jadwal harian.
 *
 * Kenapa perlu: aturan "tanggal lampau = beku" melindungi laporan keuangan,
 * tapi tanpa jalur koreksi ia mengunci data yang salah selamanya. Kasus nyata:
 * 4 hari di kontrak c12 (2–5 Nov) berstatus `pending` dan tidak bisa
 * diperbaiki siapa pun — driver hanya bisa mengisi hari ini, admin hanya bisa
 * menandai "tidak masuk".
 *
 * Kenapa per-field, bukan per-task: satu task armada punya dua leg independen
 * (antar & jemput). Mencatat "task X berubah" saja akan menghapus informasi
 * leg mana yang dikoreksi, padahal justru itu yang menentukan nilai tagihan.
 *
 * Tabel ini append-only: baris tidak pernah diubah atau dihapus, sehingga
 * riwayat koreksi tetap utuh walau status task berubah berkali-kali.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_adjustments', function (Blueprint $table) {
            $table->id();

            // 'catering' | 'transport' — sengaja string, bukan enum, supaya
            // penambahan jenis jadwal baru tidak menuntut ALTER TABLE ENUM.
            $table->string('task_type', 20);
            $table->unsignedBigInteger('task_id');

            // 'status' (katering) | 'status_antar' | 'status_jemput'
            $table->string('field', 20);

            $table->string('from_value', 20);
            $table->string('to_value', 20);

            // Wajib: koreksi tanpa alasan tidak bisa dipertanggungjawabkan.
            $table->text('reason');

            $table->foreignId('user_id')->constrained('users');

            $table->timestamps();

            // Badge "dikoreksi admin" membaca per task, urut terbaru.
            $table->index(['task_type', 'task_id', 'created_at'], 'idx_task_adjustments_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_adjustments');
    }
};
