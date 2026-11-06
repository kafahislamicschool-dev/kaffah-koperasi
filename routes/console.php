<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Rekonsiliasi kalender akademik.
 *
 * Kenapa dijadwalkan: hari libur bisa masuk lewat dua jalur — UI admin (task
 * langsung ditandai) atau baris `academic_calendars` yang dimasukkan langsung
 * ke tabel (task TIDAK ikut ditandai). Tanpa sapuan berkala, jadwal pada
 * tanggal libur tetap dihitung dan ikut tertagih.
 *
 * Dijalankan pagi buta setiap hari, mode APPLY karena ini justru satu-satunya
 * jalur otomatis yang menutup celah tersebut. Semua guard tetap berlaku:
 * tanggal lampau dilewati, task yang sudah dibayar/selesai tidak disentuh.
 */
Schedule::command('koprasi:calendar-reconcile --apply')
    ->dailyAt('02:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/calendar-reconcile.log'));

/**
 * Pratinjau harian ke depan: mencatat libur dalam 7 hari yang belum selaras
 * supaya kelihatan di log SEBELUM tanggalnya tiba. Tidak mengubah data.
 */
Schedule::command('koprasi:calendar-reconcile --days=7')
    ->dailyAt('06:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/calendar-reconcile-preview.log'));
