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

/**
 * Penerbitan tagihan bulanan.
 *
 * Tanggal 25 dipilih supaya tagihan bulan depan sudah ada di tangan orang
 * tua SEBELUM bulannya mulai — bukan setelah layanan berjalan. Kalau baru
 * diterbitkan tanggal 1, sekolah menagih jasa yang belum diberikan dan
 * orang tua berhak mempertanyakannya.
 *
 * Dijalankan dengan --apply karena inilah satu-satunya jalur otomatis.
 * Aman diulang: InvoiceGenerator melewati siswa yang sudah punya tagihan
 * pada periode yang sama, jadi tidak ada tagihan ganda.
 *
 * Tanpa pengawasan manusia, jadi kegagalannya harus meninggalkan jejak:
 * output ditulis ke log dan exception dicatat oleh command itu sendiri.
 */
Schedule::command('koprasi:invoice-generate --bulan-depan --apply')
    ->monthlyOn(25, '03:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/invoice-generate.log'));
