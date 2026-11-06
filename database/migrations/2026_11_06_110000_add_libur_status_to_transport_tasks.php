<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah nilai `libur` pada status leg armada.
 *
 * Kenapa perlu: kolom status_antar/status_jemput adalah ENUM ketat. Selama
 * `libur` tidak ada di daftar ENUM, penandaan libur akan ditolak database
 * (atau terpotong jadi string kosong pada mode longgar). Penandaan — bukan
 * penghapusan — adalah dasar dari pembatalan libur yang simetris.
 *
 * Aman dijalankan berulang: nilai yang sudah ada tidak diduplikasi, dan data
 * lama tidak berubah karena MODIFY hanya memperluas daftar nilai yang sah.
 */
return new class extends Migration
{
    private const VALUES = ['abaikan', 'pending', 'selesai', 'tidak_masuk', 'libur'];

    public function up(): void
    {
        foreach (['status_antar', 'status_jemput'] as $column) {
            DB::statement(
                "ALTER TABLE `daily_transport_tasks` MODIFY `{$column}` "
                ."ENUM('abaikan','pending','selesai','tidak_masuk','libur') "
                ."NOT NULL DEFAULT 'pending'"
            );
        }
    }

    public function down(): void
    {
        // Kembalikan ke ENUM lama. Baris yang masih berstatus `libur` harus
        // dinormalkan lebih dulu, kalau tidak MySQL akan memotong nilainya
        // menjadi string kosong secara diam-diam.
        DB::table('daily_transport_tasks')
            ->where('status_antar', 'libur')
            ->update(['status_antar' => 'pending']);

        DB::table('daily_transport_tasks')
            ->where('status_jemput', 'libur')
            ->update(['status_jemput' => 'pending']);

        foreach (['status_antar', 'status_jemput'] as $column) {
            DB::statement(
                "ALTER TABLE `daily_transport_tasks` MODIFY `{$column}` "
                ."ENUM('abaikan','pending','selesai','tidak_masuk') "
                ."NOT NULL DEFAULT 'pending'"
            );
        }
    }
};
