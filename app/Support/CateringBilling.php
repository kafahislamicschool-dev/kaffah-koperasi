<?php

namespace App\Support;

use App\Models\CateringContract;
use Illuminate\Support\Collection;

/**
 * Satu-satunya sumber kebenaran untuk hitungan porsi dan rupiah katering.
 *
 * Kenapa class ini ada: rumus `tasks->sum(porsi_final * harga_per_porsi)`
 * sebelumnya ditulis ulang di 6+ tempat (list, detail, pencairan, export xlsx,
 * export csv, dashboard, dashboard vendor). Begitu aturan "hari libur tidak
 * ditagihkan" masuk, satu tempat yang terlewat langsung membuat angka halaman
 * beda dengan angka export dan beda lagi dengan angka yang dibayar.
 *
 * Aturan yang dikunci di sini:
 *  - Task berstatus `libur` TIDAK ditagihkan (tidak ada porsi dimasak).
 *  - Selain itu seluruh task dalam kontrak dihitung, termasuk `pending`,
 *    karena porsi sudah dipesan ke vendor dan tetap harus dibayar.
 *  - Nilai per task = porsi_final x harga_per_porsi kontrak.
 *
 * Jangan hitung porsi/rupiah di tempat lain. Kalau butuh angka berbeda,
 * tambahkan method di sini supaya seluruh aplikasi ikut bergerak bersama.
 */
class CateringBilling
{
    /** Status task yang berarti jadwal dikecualikan karena hari libur. */
    public const TASK_HOLIDAY = 'libur';

    /**
     * Task kontrak yang boleh ditagihkan (semua kecuali hari libur).
     *
     * @return Collection<int, \App\Models\DailyCateringTask>
     */
    public static function billableTasks(CateringContract $contract): Collection
    {
        return self::tasks($contract)
            ->reject(fn ($t) => self::isHoliday($t))
            ->values();
    }

    /** Apakah task ini jatuh pada hari libur (tidak dimasak, tidak ditagih). */
    public static function isHoliday($task): bool
    {
        return ($task->status ?? null) === self::TASK_HOLIDAY;
    }

    /** Total porsi yang ditagihkan. */
    public static function portions(CateringContract $contract): int
    {
        return (int) self::billableTasks($contract)->sum('porsi_final');
    }

    /** Nilai rupiah seluruh task yang boleh ditagihkan. */
    public static function amount(CateringContract $contract): float
    {
        $rate = (float) $contract->harga_per_porsi;

        return (float) self::billableTasks($contract)
            ->sum(fn ($t) => (int) $t->porsi_final * $rate);
    }

    /**
     * Saring kumpulan task menjadi hanya yang boleh ditagihkan.
     * Dipakai blade yang sudah memegang koleksi task satu minggu.
     */
    public static function billable(Collection $tasks): Collection
    {
        return $tasks->reject(fn ($t) => self::isHoliday($t))->values();
    }

    /** Total porsi dari sekumpulan task yang boleh ditagihkan. */
    public static function portionsOf(Collection $tasks): int
    {
        return (int) self::billable($tasks)->sum('porsi_final');
    }

    /** Nilai rupiah satu task. */
    public static function taskAmount(CateringContract $contract, $task): float
    {
        if (self::isHoliday($task)) {
            return 0.0;
        }

        return (int) $task->porsi_final * (float) $contract->harga_per_porsi;
    }

    /** Total yang sudah ditransfer ke vendor. */
    public static function paidAmount(CateringContract $contract): float
    {
        return (float) self::payments($contract)->sum('amount');
    }

    /** Sisa kewajiban koperasi ke vendor. */
    public static function outstanding(CateringContract $contract): float
    {
        return max(0, self::amount($contract) - self::paidAmount($contract));
    }

    /** Apakah seluruh tagihan kontrak sudah tertutup pembayaran. */
    public static function isSettled(CateringContract $contract): bool
    {
        $total = self::amount($contract);

        if ($total <= 0) {
            return false;
        }

        return self::paidAmount($contract) + 0.01 >= $total;
    }

    /**
     * Nilai tagihan satu minggu tertentu (dasar nominal pencairan).
     * Task hari libur di dalam minggu itu ikut dikecualikan.
     */
    public static function weekAmount(CateringContract $contract, string $weekLabel): float
    {
        $rate = (float) $contract->harga_per_porsi;
        $tasks = $contract->tasks->filter(
            fn ($t) => $contract->getWeekLabelForDate($t->tanggal) === $weekLabel
        );

        return (float) $tasks
            ->reject(fn ($t) => self::isHoliday($t))
            ->sum(fn ($t) => (int) $t->porsi_final * $rate);
    }

    /** Task kontrak, di-load sekali bila relasinya belum ada. */
    private static function tasks(CateringContract $contract): Collection
    {
        if (! $contract->relationLoaded('tasks')) {
            $contract->load('tasks');
        }

        return $contract->tasks;
    }

    /** Riwayat pembayaran, di-load sekali bila relasinya belum ada. */
    private static function payments(CateringContract $contract): Collection
    {
        if (! $contract->relationLoaded('payments')) {
            $contract->load('payments');
        }

        return $contract->payments;
    }
}
