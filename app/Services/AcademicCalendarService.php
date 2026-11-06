<?php

namespace App\Services;

use App\Models\AcademicCalendar;
use App\Models\DailyCateringTask;
use App\Models\DailyTransportTask;
use App\Support\SchedulePattern;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menangani dampak hari libur akademik terhadap jadwal katering & armada.
 *
 * Aturan yang dikunci:
 *  1. FORWARD-ONLY. Libur untuk tanggal lampau DITOLAK. Tanggal hari ini
 *     ditolak secara default (butuh override eksplisit).
 *  2. Lock pembayaran di atas segalanya. Kalau minggu/task-nya sudah
 *     dibayarkan, libur tidak boleh mengubah apa pun.
 *  3. Libur MENANDAI (`libur`), bukan menghapus. Dengan begitu pembatalan
 *     bisa simetris dan jejak audit tetap utuh.
 *  4. Pola hari dibaca dari SchedulePattern, tidak ditulis ulang di sini.
 *
 * Kenapa menandai dan bukan delete: dengan delete, informasi "tanggal ini
 * pernah dijadwalkan" hilang, pembatalan libur tidak bisa memulihkan jadwal,
 * dan laporan pembayaran lampau bisa berubah diam-diam.
 */
class AcademicCalendarService
{
    /** Status task yang berarti jadwal dikecualikan karena libur. */
    public const TASK_HOLIDAY = 'libur';

    /**
     * Hitung dampak penambahan libur pada satu tanggal, TANPA mengubah data.
     * Dipakai untuk pratinjau di UI dan untuk validasi sebelum menyimpan.
     */
    public function impact(string $tanggal, bool $allowToday = false): array
    {
        $date = Carbon::parse($tanggal)->startOfDay();
        $today = Carbon::today('Asia/Jakarta');

        $warnings = [];
        $blocked = [];

        // Tanggal yang sudah terdaftar: pratinjau harus jujur sejak awal,
        // jangan sampai admin melihat tombol hijau lalu ditolak oleh
        // validasi `unique` saat menyimpan.
        $alreadyRegistered = AcademicCalendar::whereDate('tanggal', $date->format('Y-m-d'))->exists();
        if ($alreadyRegistered) {
            $row = AcademicCalendar::whereDate('tanggal', $date->format('Y-m-d'))->first();
            $blocked[] = $row && $row->is_libur
                ? 'Tanggal '.$date->format('d M Y').' sudah terdaftar sebagai hari libur.'
                : 'Tanggal '.$date->format('d M Y').' sudah punya catatan di kalender akademik (bukan libur). Hapus/ubah catatannya dulu bila perlu.';
        }

        $servesCatering = SchedulePattern::servesCatering($date);
        $servesTransport = SchedulePattern::servesTransport($date);

        $cateringImpact = $this->cateringImpact($date);
        $transportImpact = $this->transportImpact($date);

        // --- Guard 1: lock pembayaran (paling atas) --------------------
        // "Lampau" bukan alasan utama menolak; uang yang sudah keluar adalah.
        // Kalau jadwal sudah cair, argumen tanggal tidak relevan sama sekali.
        if (! empty($cateringImpact['locked'])) {
            $blocked[] = 'Katering minggu ini sudah dibayarkan ke vendor ('
                .implode(', ', $cateringImpact['locked'])
                .'). Porsi terkunci demi keakuratan laporan keuangan.';
        }

        if (! empty($transportImpact['locked'])) {
            $blocked[] = 'Armada tanggal ini sudah masuk pencairan driver ('
                .implode(', ', $transportImpact['locked'])
                .'). Leg terkunci demi keakuratan laporan keuangan.';
        }

        // --- Guard 2: forward-only -------------------------------------
        if ($date->lt($today)) {
            $blocked[] = 'Tanggal '.$date->format('d M Y').' sudah lewat. Kalender akademik hanya boleh mengubah jadwal ke depan.';
        } elseif ($date->eq($today) && ! $allowToday) {
            $blocked[] = 'Tanggal hari ini tidak bisa dijadikan libur secara default. Butuh persetujuan eksplisit karena jadwal hari ini mungkin sedang berjalan.';
        }

        // --- Guard 3: validitas pola hari (warning, bukan block) -------
        if (! $servesCatering && ! $servesTransport) {
            $warnings[] = 'Tanggal ini ('.$date->locale('id')->translatedFormat('l').') tidak punya jadwal katering maupun armada. Menambahkan libur tidak akan mengubah apa pun.';
        } elseif (! $servesCatering) {
            $warnings[] = 'Tanggal ini ('.$date->locale('id')->translatedFormat('l').') hanya hari layanan armada. Katering memang tidak punya jadwal hari ini — itu normal, bukan error.';
        } elseif (! $servesTransport) {
            $warnings[] = 'Tanggal ini ('.$date->locale('id')->translatedFormat('l').') hanya hari layanan katering. Armada memang tidak beroperasi hari ini — itu normal, bukan error.';
        }

        return [
            'tanggal' => $date->format('Y-m-d'),
            'hari' => $date->locale('id')->translatedFormat('l'),
            'pola' => [
                'katering' => $servesCatering,
                'transport' => $servesTransport,
            ],
            'katering' => $cateringImpact,
            'transport' => $transportImpact,
            'blocked' => $blocked,
            'warnings' => $warnings,
            'action' => empty($blocked) ? 'mark' : 'reject',
        ];
    }

    /** Dampak ke katering: task apa saja, mana yang sudah terbayar. */
    private function cateringImpact(Carbon $date): array
    {
        $tasks = DailyCateringTask::with(['contract.payments'])
            ->whereDate('tanggal', $date->format('Y-m-d'))
            ->get();

        $contracts = [];
        $locked = [];
        $porsi = 0;
        $nominal = 0.0;

        foreach ($tasks as $task) {
            $contract = $task->contract;
            if (! $contract) {
                continue;
            }

            $label = $contract->judul_kontrak ?? ('Kontrak #'.$contract->id);
            $contracts[$contract->id] = $label;

            if ($task->isPaid()) {
                $locked[$contract->id] = $label;
                continue;
            }

            // Task yang sudah `libur` tidak menambah hitungan dampak.
            if (($task->status ?? null) === self::TASK_HOLIDAY) {
                continue;
            }

            $porsi += (int) $task->porsi_final;
            $nominal += (int) $task->porsi_final * (float) $contract->harga_per_porsi;
        }

        return [
            'tasks' => $tasks->count(),
            'contracts' => array_values($contracts),
            'locked' => array_values($locked),
            'porsi' => $porsi,
            'nominal' => (float) $nominal,
        ];
    }

    /** Dampak ke armada: leg mana yang masih jalan, mana yang sudah cair. */
    private function transportImpact(Carbon $date): array
    {
        $tasks = DailyTransportTask::with(['contract.payments', 'contract.driver'])
            ->whereDate('tanggal', $date->format('Y-m-d'))
            ->get();

        $contracts = [];
        $locked = [];
        $legs = 0;

        foreach ($tasks as $task) {
            $contract = $task->contract;
            if (! $contract) {
                continue;
            }

            $driverName = $contract->driver?->name ?? ('Kontrak #'.$contract->id);
            $contracts[$contract->id] = $driverName;

            if ($this->isInPaidPayout($task, $contract)) {
                $locked[$contract->id] = $driverName;
                continue;
            }

            foreach (['status_antar', 'status_jemput'] as $field) {
                $value = $task->{$field};
                if ($value === 'selesai' || $value === self::TASK_HOLIDAY || $value === 'abaikan') {
                    continue;
                }
                $legs++;
            }
        }

        return [
            'tasks' => $tasks->count(),
            'contracts' => array_values($contracts),
            'locked' => array_values($locked),
            'legs' => $legs,
        ];
    }

    /**
     * Tandai libur: buat baris kalender LALU tandai task pada tanggal itu.
     * Dipakai jalur UI (admin menambah libur).
     */
    public function markHoliday(string $tanggal, string $keterangan): array
    {
        $dateString = Carbon::parse($tanggal)->format('Y-m-d');

        return DB::transaction(function () use ($dateString, $keterangan) {
            AcademicCalendar::create([
                'tanggal' => $dateString,
                'keterangan' => $keterangan,
                'is_libur' => true,
            ]);

            $result = $this->markHolidayTasks($dateString);

            // Kebijakan: libur = HARI DIGESER, bukan hari hangus. Kontrak
            // aktif yang kehilangan hari layanannya mendapat hari pengganti
            // di ujung (end_date mundur), lalu jadwal penggantinya dibuat.
            $result['shifted'] = $this->shiftEndDates($dateString);

            return $result;
        });
    }

    /**
     * Geser end_date kontrak aktif yang terdampak libur, lalu buat jadwal
     * pengganti di tanggal ujung yang baru.
     *
     * Aturan penting:
     *  - Hanya kontrak `is_active` yang end_date-nya >= tanggal libur.
     *  - Hanya layanan yang benar-benar kehilangan hari kerja: libur di
     *    Jumat tidak menggeser katering (katering Senin-Kamis), begitu juga
     *    sebaliknya.
     *  - Jadwal pengganti tidak dibuat kalau tanggal ujung baru ternyata
     *    juga libur (mis. rentang libur panjang) — kontrak tetap bergeser,
     *    hari pengganinya menunggu libur berikutnya dibuka.
     */
    private function shiftEndDates(string $dateString): array
    {
        $date = Carbon::parse($dateString);
        $shifted = [];

        // --- Katering ---------------------------------------------------
        if (SchedulePattern::servesCatering($date)) {
            $contracts = \App\Models\CateringContract::where('is_active', true)
                ->whereDate('end_date', '>=', $dateString)
                ->get();

            foreach ($contracts as $contract) {
                $newEnd = Carbon::parse($contract->end_date)->addDay();

                $contract->update(['end_date' => $newEnd->format('Y-m-d')]);

                $created = 0;
                if (SchedulePattern::servesCatering($newEnd)
                    && ! $this->isHolidayDate($newEnd->format('Y-m-d'))
                    && ! \App\Models\DailyCateringTask::where('catering_contract_id', $contract->id)
                        ->whereDate('tanggal', $newEnd->format('Y-m-d'))->exists()) {
                    \App\Models\DailyCateringTask::create([
                        'catering_contract_id' => $contract->id,
                        'tanggal' => $newEnd->format('Y-m-d'),
                        'porsi_final' => $contract->porsi_dasar,
                        'status' => 'pending',
                        'status_menu' => 'belum_input',
                    ]);
                    $created = 1;
                }

                $shifted[] = "Katering '{$contract->judul_kontrak}' digeser ke {$newEnd->format('d M Y')}"
                    .($created ? ' (+1 jadwal pengganti)' : ' (hari pengganti menunggu, ujung baru bukan hari layanan / masih libur)');
            }
        }

        // --- Armada -----------------------------------------------------
        if (SchedulePattern::servesTransport($date)) {
            $contracts = \App\Models\TransportContract::where('is_active', true)
                ->whereDate('end_date', '>=', $dateString)
                ->get();

            foreach ($contracts as $contract) {
                $newEnd = Carbon::parse($contract->end_date)->addDay();

                $contract->update(['end_date' => $newEnd->format('Y-m-d')]);

                $created = 0;
                if (SchedulePattern::servesTransport($newEnd)
                    && ! $this->isHolidayDate($newEnd->format('Y-m-d'))
                    && ! \App\Models\DailyTransportTask::where('transport_contract_id', $contract->id)
                        ->whereDate('tanggal', $newEnd->format('Y-m-d'))->exists()) {
                    $defaults = $this->defaultLegStatuses($contract);
                    \App\Models\DailyTransportTask::create([
                        'transport_contract_id' => $contract->id,
                        'tanggal' => $newEnd->format('Y-m-d'),
                        'status_antar' => $defaults['status_antar'],
                        'status_jemput' => $defaults['status_jemput'],
                    ]);
                    $created = 1;
                }

                $shifted[] = "Armada '".($contract->driver?->name ?? ('#'.$contract->id))."' digeser ke {$newEnd->format('d M Y')}"
                    .($created ? ' (+1 jadwal pengganti)' : ' (hari pengganti menunggu, ujung baru bukan hari layanan / masih libur)');
            }
        }

        return $shifted;
    }

    /**
     * Tandai task pada tanggal yang SUDAH terdaftar libur — tanpa membuat
     * baris kalender baru.
     *
     * Dipakai reconciler: barisnya mungkin sudah ada (dimasukkan manual atau
     * dibuat sebelum penandaan otomatis ada), jadi membuat baris lagi justru
     * melanggar unique constraint.
     *
     * Aturan yang tetap berlaku: task yang sudah dibayar / sudah `selesai`
     * tidak disentuh.
     */
    public function markHolidayTasks(string $tanggal): array
    {
        $dateString = Carbon::parse($tanggal)->format('Y-m-d');

        return DB::transaction(function () use ($dateString) {
            $skipped = [];

            // --- Katering ----------------------------------------------
            $cateringCount = 0;
            $cateringTasks = DailyCateringTask::with(['contract.payments'])
                ->whereDate('tanggal', $dateString)
                ->get();

            foreach ($cateringTasks as $task) {
                // Hanya `pending` yang boleh menjadi `libur`.
                //
                // `selesai` berarti porsi sudah benar-benar dimasak dan
                // dikirim; menimpanya jadi `libur` menghapus fakta itu dan
                // langsung memotong tagihan. Ini juga menjaga simetri dengan
                // jalur armada, yang sejak awal melindungi `selesai`.
                if (($task->status ?? null) !== 'pending') {
                    continue;
                }

                if ($task->isPaid()) {
                    $skipped[] = 'Katering '.($task->contract->judul_kontrak ?? '#'.$task->catering_contract_id).' (sudah dibayar)';
                    continue;
                }

                $task->update(['status' => self::TASK_HOLIDAY]);
                $cateringCount++;
            }

            // --- Armada ------------------------------------------------
            $transportCount = 0;
            $transportTasks = DailyTransportTask::with(['contract.payments', 'contract.driver'])
                ->whereDate('tanggal', $dateString)
                ->get();

            foreach ($transportTasks as $task) {
                $contract = $task->contract;

                if ($this->isInPaidPayout($task, $contract)) {
                    $skipped[] = 'Armada '.($contract->driver?->name ?? '#'.$task->transport_contract_id).' (sudah dicairkan)';
                    continue;
                }

                $updates = [];
                foreach (['status_antar', 'status_jemput'] as $field) {
                    $value = $task->{$field};
                    // Hanya `pending` yang boleh diubah menjadi `libur`.
                    //
                    // - `selesai`  : perjalanan sudah benar-benar terjadi.
                    // - `tidak_masuk`: keputusan admin bahwa siswa tidak masuk.
                    //   Menimpanya dengan `libur` menghapus alasan itu, dan saat
                    //   libur dibatalkan leg akan dipulihkan menjadi `pending` —
                    //   artinya driver bisa mengklaimnya lagi dan tagihan naik.
                    // - `abaikan`  : leg ini memang tidak dilayani kontrak.
                    //   Menimpanya membuat `tipe_layanan` tidak lagi tercermin.
                    if (in_array($value, ['selesai', 'tidak_masuk', 'abaikan', self::TASK_HOLIDAY], true)) {
                        continue;
                    }
                    $updates[$field] = self::TASK_HOLIDAY;
                }

                if (! empty($updates)) {
                    $task->update($updates);
                    $transportCount++;
                }
            }

            return [
                'catering' => $cateringCount,
                'transport' => $transportCount,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Batalkan libur: pulihkan task berstatus `libur` ke status normal.
     *
     * Simetris dengan markHoliday karena libur menandai, bukan menghapus.
     * Status normal diturunkan dari `tipe_layanan` kontrak — bukan ditulis
     * mati — supaya armada jemput-saja tidak mendapat leg antar yang salah.
     */
    public function unmarkHoliday(AcademicCalendar $calendar): array
    {
        $dateString = Carbon::parse($calendar->tanggal)->format('Y-m-d');

        return DB::transaction(function () use ($calendar, $dateString) {
            $skipped = [];

            // --- Katering ----------------------------------------------
            $cateringCount = DailyCateringTask::whereDate('tanggal', $dateString)
                ->where('status', self::TASK_HOLIDAY)
                ->update(['status' => 'pending']);

            // --- Armada ------------------------------------------------
            $transportCount = 0;
            $tasks = DailyTransportTask::with(['contract.payments', 'contract.driver'])
                ->whereDate('tanggal', $dateString)
                ->get();

            foreach ($tasks as $task) {
                $contract = $task->contract;

                if ($this->isInPaidPayout($task, $contract)) {
                    $skipped[] = 'Armada '.($contract->driver?->name ?? '#'.$task->transport_contract_id).' (sudah dicairkan)';
                    continue;
                }

                $defaults = $this->defaultLegStatuses($contract);

                $updates = [];
                foreach (['status_antar', 'status_jemput'] as $field) {
                    if ($task->{$field} === self::TASK_HOLIDAY) {
                        $updates[$field] = $defaults[$field];
                    }
                }

                if (! empty($updates)) {
                    $task->update($updates);
                    $transportCount++;
                }
            }

            $calendar->delete();

            return [
                'catering' => $cateringCount,
                'transport' => $transportCount,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Status leg normal untuk sebuah kontrak, diturunkan dari tipe layanan.
     * Sama dengan aturan saat kontrak dibuat (antar_saja / jemput_saja /
     * antar_jemput) sehingga pemulihan libur mengembalikan kondisi semula.
     */
    private function defaultLegStatuses($contract): array
    {
        $tipe = $contract->tipe_layanan ?? 'antar_jemput';

        return [
            'status_antar' => in_array($tipe, ['antar_saja', 'antar_jemput'], true) ? 'pending' : 'abaikan',
            'status_jemput' => in_array($tipe, ['jemput_saja', 'antar_jemput'], true) ? 'pending' : 'abaikan',
        ];
    }

    /**
     * Apakah task ini sudah tercakup pencairan driver.
     *
     * $contract opsional: kalau tidak diberikan, diturunkan dari task. Relasi
     * `payments` dipastikan termuat dulu supaya pemanggil yang malas eager-load
     * tidak mendapat jawaban "belum cair" secara keliru.
     */
    /**
     * Apakah sebuah tanggal tercatat libur akademik.
     *
     * Satu-satunya tempat bertanya soal libur untuk jalur yang hanya punya
     * tanggal (bukan kolom status). Dipakai guard driver, admin, dan vendor
     * supaya ketiganya tidak menjawab berbeda.
     */
    public function isHolidayDate(?string $tanggal): bool
    {
        if (empty($tanggal)) {
            return false;
        }

        return AcademicCalendar::where('is_libur', true)
            ->whereDate('tanggal', Carbon::parse($tanggal)->format('Y-m-d'))
            ->exists();
    }

    public function isInPaidPayout(DailyTransportTask $task, $contract = null): bool
    {
        $contract ??= $task->contract;

        if (! $contract) {
            return false;
        }

        if (! $contract->relationLoaded('payments')) {
            $contract->load('payments');
        }

        $paidIds = $contract->payments
            ->pluck('task_ids')
            ->filter()
            ->flatten()
            ->map(fn ($id) => (int) $id)
            ->all();

        return in_array((int) $task->id, $paidIds, true);
    }
}
