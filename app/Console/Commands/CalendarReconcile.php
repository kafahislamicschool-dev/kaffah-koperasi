<?php

namespace App\Console\Commands;

use App\Models\AcademicCalendar;
use App\Models\DailyCateringTask;
use App\Models\DailyTransportTask;
use App\Services\AcademicCalendarService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Menyelaraskan kalender akademik dengan jadwal harian.
 *
 * Kenapa perlu: ada dua jalan masuk data libur —
 *   1. Admin menambah libur lewat UI (task langsung ditandai oleh service).
 *   2. Baris `academic_calendars` dimasukkan langsung ke DB, atau ditambahkan
 *      SEBELUM penandaan otomatis ada (kasus nyata: 2026-11-10 Cuti Bersama
 *      sudah ada di tabel, tapi tidak satu pun task-nya berstatus libur).
 * Tanpa reconciler, jadwal pada tanggal itu tetap ditagihkan.
 *
 * Default DRY-RUN. Perubahan hanya terjadi bila `--apply` diberikan, supaya
 * command ini aman dijalankan otomatis oleh scheduler tanpa pengawasan.
 */
class CalendarReconcile extends Command
{
    protected $signature = 'koprasi:calendar-reconcile
                            {--apply : Benar-benar tandai task (tanpa ini hanya laporan)}
                            {--date= : Batasi ke satu tanggal (Y-m-d)}
                            {--days= : Hanya periksa libur dalam N hari ke depan}';

    protected $description = 'Selaraskan tugas harian dengan hari libur di kalender akademik (dry-run default)';

    public function handle(AcademicCalendarService $calendar): int
    {
        $apply = (bool) $this->option('apply');
        $today = Carbon::today('Asia/Jakarta');

        $query = AcademicCalendar::where('is_libur', true)->orderBy('tanggal');

        if ($date = $this->option('date')) {
            $query->whereDate('tanggal', Carbon::parse($date)->format('Y-m-d'));
        }

        if ($days = $this->option('days')) {
            $query->whereBetween('tanggal', [$today->format('Y-m-d'), $today->copy()->addDays((int) $days)->format('Y-m-d')]);
        }

        $holidays = $query->get();

        if ($holidays->isEmpty()) {
            $this->info('Tidak ada hari libur yang perlu diperiksa.');

            return self::SUCCESS;
        }

        $this->line($apply
            ? '<fg=yellow;options=bold>MODE APPLY — perubahan akan disimpan.</>'
            : '<fg=cyan;options=bold>MODE DRY-RUN — tidak ada yang diubah. Tambahkan --apply untuk menyimpan.</>');
        $this->newLine();

        $totalUnmarked = 0;
        $totalApplied = 0;
        $skipped = [];

        foreach ($holidays as $holiday) {
            $dateString = Carbon::parse($holiday->tanggal)->format('Y-m-d');
            $date = Carbon::parse($dateString);

            // Forward-only: jangan menyentuh tanggal lampau. Tagihan yang sudah
            // terjadi tidak boleh berubah retroaktif lewat jalur otomatis.
            if ($date->lt($today)) {
                $this->line("  <fg=gray>SKIP</> {$dateString} ({$holiday->keterangan}) — tanggal lampau");
                continue;
            }

            // Yang bisa ditandai libur HANYA `pending`.
            //
            // `selesai` berarti porsi sudah dimasak & dikirim, `tidak_masuk`
            // adalah keputusan admin. Menghitungnya sebagai "belum selaras"
            // membuat laporan menjanjikan perbaikan yang tidak akan terjadi:
            // markHolidayTasks melewatinya (dan memang harus begitu).
            $cateringPending = DailyCateringTask::with(['contract.payments'])
                ->whereDate('tanggal', $dateString)
                ->where('status', 'pending')
                ->get()
                ->reject(fn ($t) => $t->isPaid());

            // Sama seperti katering: hanya leg `pending` yang akan berubah.
            // Leg `selesai` / `tidak_masuk` / `abaikan` sengaja dipertahankan.
            $transportPending = DailyTransportTask::with(['contract.payments', 'contract.driver'])
                ->whereDate('tanggal', $dateString)
                ->get()
                ->reject(function ($t) use ($calendar) {
                    if ($calendar->isInPaidPayout($t)) {
                        return true;
                    }

                    return $t->status_antar !== 'pending' && $t->status_jemput !== 'pending';
                });

            $countCatering = $cateringPending->count();
            $countTransport = $transportPending->count();

            if ($countCatering === 0 && $countTransport === 0) {
                $this->line("  <fg=green>OK</>   {$dateString} ({$holiday->keterangan}) — sudah selaras");
                continue;
            }

            $totalUnmarked += $countCatering + $countTransport;

            $this->line(sprintf(
                '  <fg=%s>%s</> %s (%s) — %d task katering, %d task armada belum ditandai libur',
                $apply ? 'yellow' : 'red',
                $apply ? 'FIX ' : 'TODO',
                $dateString,
                $holiday->keterangan,
                $countCatering,
                $countTransport
            ));

            if (! $apply) {
                continue;
            }

            // Pakai service, bukan update massal, supaya aturan "jangan sentuh
            // yang sudah dibayar / sudah selesai" tetap satu sumber.
            $result = $calendar->markHolidayTasks($dateString);
            $totalApplied += $result['catering'] + $result['transport'];

            foreach ($result['skipped'] as $note) {
                $skipped[] = "{$dateString}: {$note}";
            }

            $this->line("         <fg=green>→ {$result['catering']} katering, {$result['transport']} armada ditandai</>");
        }

        $this->newLine();
        $this->line('Ringkasan:');
        $this->line("  Task belum selaras : {$totalUnmarked}");

        if ($apply) {
            $this->line("  Task diperbaiki    : {$totalApplied}");
            if (! empty($skipped)) {
                $this->line('  Dilewati           :');
                foreach (array_unique($skipped) as $note) {
                    $this->line("    - {$note}");
                }
            }
        } else {
            $this->line('  Jalankan ulang dengan --apply untuk menyimpan perubahan.');
        }

        return self::SUCCESS;
    }
}
