<?php

namespace App\Support;

use App\Models\TransportContract;
use Illuminate\Support\Collection;

/**
 * Satu-satunya sumber kebenaran untuk hitungan trip dan rupiah armada jemputan.
 *
 * Kenapa class ini ada: sebelumnya `markAsPaid()` menghitung JUMLAH TASK
 * sementara halaman, export, dan dashboard menghitung JUMLAH LEG (antar + jemput).
 * Untuk layanan antar_jemput satu task menghasilkan 2 leg, jadi server membayar
 * tepat setengah dari yang tampil di layar, lalu pengecekan "lunas" ikut memakai
 * angka setengah itu sehingga kontrak langsung dinobatkan lunas.
 *
 * Aturan yang dikunci di sini:
 *  - Trip = LEG, bukan task. Satu task antar_jemput = 2 leg.
 *  - Leg yang `libur` tidak dihitung (hari libur = tidak ada perjalanan).
 *  - Leg `tidak_masuk` / `abaikan` / `pending` tidak dihitung.
 *  - Tarif berlaku per leg (`tarif_per_jalan`).
 *
 * Jangan hitung trip di tempat lain. Kalau butuh angka berbeda, tambahkan method
 * di sini supaya seluruh aplikasi ikut bergerak bersama.
 */
class TransportBilling
{
    /** Status task yang berarti perjalanan benar-benar terjadi. */
    public const LEG_DONE = 'selesai';

    /** Status task yang berarti jadwal dikecualikan karena hari libur. */
    public const LEG_HOLIDAY = 'libur';

    /**
     * Rincian leg per kontrak: berapa leg antar, berapa leg jemput, totalnya.
     *
     * @return array{antar:int, jemput:int, total:int}
     */
    public static function breakdown(TransportContract $contract): array
    {
        $tasks = self::tasks($contract);

        $antar = $tasks->filter(fn ($t) => $t->status_antar === self::LEG_DONE)->count();
        $jemput = $tasks->filter(fn ($t) => $t->status_jemput === self::LEG_DONE)->count();

        return ['antar' => $antar, 'jemput' => $jemput, 'total' => $antar + $jemput];
    }

    /** Jumlah trip (leg) selesai. */
    public static function trips(TransportContract $contract): int
    {
        return self::breakdown($contract)['total'];
    }

    /** Nilai rupiah seluruh trip selesai. */
    public static function amount(TransportContract $contract): float
    {
        return self::trips($contract) * (float) $contract->tarif_per_jalan;
    }

    /** ID task yang sudah tercakup pencairan sebelumnya. */
    public static function paidTaskIds(TransportContract $contract): array
    {
        return $contract->payments
            ->pluck('task_ids')
            ->filter()
            ->flatten()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Leg selesai yang BELUM pernah dicairkan — dasar nominal server-side
     * saat admin menekan "Bayarkan". Tidak bisa dimanipulasi dari client.
     */
    public static function unpaidBreakdown(TransportContract $contract): array
    {
        $paidIds = self::paidTaskIds($contract);
        $tasks = self::tasks($contract)
            ->reject(fn ($t) => in_array((int) $t->id, $paidIds, true));

        $antar = $tasks->filter(fn ($t) => $t->status_antar === self::LEG_DONE)->count();
        $jemput = $tasks->filter(fn ($t) => $t->status_jemput === self::LEG_DONE)->count();

        return ['antar' => $antar, 'jemput' => $jemput, 'total' => $antar + $jemput];
    }

    /** Nilai rupiah trip selesai yang belum dicairkan. */
    public static function unpaidAmount(TransportContract $contract): float
    {
        return self::unpaidBreakdown($contract)['total'] * (float) $contract->tarif_per_jalan;
    }

    /** Task yang menjadi dasar pencairan berikutnya. */
    public static function unpaidTasks(TransportContract $contract): Collection
    {
        $paidIds = self::paidTaskIds($contract);

        return self::tasks($contract)
            ->reject(fn ($t) => in_array((int) $t->id, $paidIds, true))
            ->filter(fn ($t) => $t->status_antar === self::LEG_DONE || $t->status_jemput === self::LEG_DONE)
            ->values();
    }

    /** Total yang sudah ditransfer ke driver. */
    public static function paidAmount(TransportContract $contract): float
    {
        return (float) $contract->payments->sum('amount');
    }

    /** Sisa kewajiban koperasi ke driver. */
    public static function outstanding(TransportContract $contract): float
    {
        return max(0, self::amount($contract) - self::paidAmount($contract));
    }

    /**
     * Kontrak dianggap lunas hanya bila seluruh leg selesai sudah tercakup
     * pembayaran DAN nominalnya menutup total tagihan.
     */
    public static function isSettled(TransportContract $contract): bool
    {
        $total = self::amount($contract);

        if ($total <= 0) {
            return false;
        }

        return self::paidAmount($contract) + 0.01 >= $total;
    }

    /**
     * Nilai tagihan yang masih bisa dicairkan berikutnya. Dipakai UI untuk
     * menampilkan tombol aktif/tidak dan untuk konfirmasi nominal di modal.
     */
    public static function nextPayout(TransportContract $contract): array
    {
        $breakdown = self::unpaidBreakdown($contract);

        return [
            'antar' => $breakdown['antar'],
            'jemput' => $breakdown['jemput'],
            'trips' => $breakdown['total'],
            'amount' => $breakdown['total'] * (float) $contract->tarif_per_jalan,
        ];
    }

    /** Task kontrak, di-load sekali bila relasinya belum ada. */
    private static function tasks(TransportContract $contract): Collection
    {
        if (! $contract->relationLoaded('tasks')) {
            $contract->load('tasks');
        }

        return $contract->tasks;
    }
}
