<?php

namespace App\Support;

use App\Models\CateringContract;
use App\Models\Invoice;
use App\Models\Refund;
use App\Models\SellPrice;
use App\Models\StudentAbsence;
use App\Models\StudentProgram;
use App\Models\TransportContract;
use Carbon\Carbon;

/**
 * Satu pintu perhitungan keuangan sekolah (uang MASUK dari orang tua).
 *
 * Kenapa dipisah di Support/ dan bukan ditulis di controller: pola yang sama
 * pernah merusak modul katering — daftar, detail, export, dan penulisan
 * pembayaran masing-masing menghitung ulang dengan cara berbeda, sehingga
 * angka di layar tidak sama dengan angka yang ditagih. Semua pemakai
 * (controller, view, export) WAJIB lewat sini.
 *
 * Asas: yang dibekukan hanya invoice. Semua laporan dihitung ulang dari
 * invoice + pembayaran + pencairan, jadi tidak ada dua sumber kebenaran.
 */
class SchoolFinance
{
    /** Hari efektif sebulan: hari kerja dikurangi libur akademik. */
    public static function hariEfektif(string $periode, array $hariKerja): int
    {
        $awal = Carbon::parse($periode.'-01');
        $akhir = $awal->copy()->endOfMonth();

        $libur = \App\Models\AcademicCalendar::where('is_libur', true)
            ->whereDate('tanggal', '>=', $awal->toDateString())
            ->whereDate('tanggal', '<=', $akhir->toDateString())
            ->pluck('tanggal')
            ->map(fn ($d) => substr((string) $d, 0, 10))
            ->flip();

        $n = 0;
        $d = $awal->copy();
        while ($d->lte($akhir)) {
            if (in_array($d->dayOfWeek, $hariKerja, true) && ! $libur->has($d->toDateString())) {
                $n++;
            }
            $d->addDay();
        }

        return $n;
    }

    /** Hari efektif armada: Senin–Jumat (sesuai generator task). */
    public static function hariEfektifArmada(string $periode): int
    {
        return self::hariEfektif($periode, [1, 2, 3, 4, 5]);
    }

    /** Hari efektif katering: Senin–Kamis (Jumat bekal, bukan porsi harian). */
    public static function hariEfektifKatering(string $periode): int
    {
        return self::hariEfektif($periode, [1, 2, 3, 4]);
    }

    /**
     * Dasar hitung satu program untuk satu siswa pada satu periode.
     *
     * Qty armada = hari efektif x jumlah leg (antar_jemput = 2 leg).
     * Qty katering = hari efektif x porsi per hari.
     * Harga jual diambil dari sell_prices (admin yang atur), harga vendor
     * dari kontrak yang berlaku.
     */
    public static function hitungBaris(StudentProgram $sp, string $periode): ?array
    {
        $awal = Carbon::parse($periode.'-01');

        if ($sp->program === 'armada') {
            $kontrak = $sp->transportContract;
            if (! $kontrak) {
                return null;
            }

            $hari = self::hariEfektifArmada($periode);
            $leg = $kontrak->tipe_layanan === 'antar_jemput' ? 2 : 1;
            $qty = $hari * $leg;

            $jual = SellPrice::forDate('armada', $awal->toDateString());
            $hargaJual = $jual ? (float) $jual->harga_jual : (float) $kontrak->tarif_per_jalan;
            $hargaVendor = (float) $kontrak->tarif_per_jalan;

            return [
                'program' => 'armada',
                'keterangan' => 'Antar jemput '.$hari.' hari x '.$leg.' leg',
                'qty' => $qty,
                'unit_price' => $hargaJual,
                'cost_price' => $hargaVendor,
                'subtotal' => $qty * $hargaJual,
                'cost_total' => $qty * $hargaVendor,
            ];
        }

        $kontrak = $sp->cateringContract;
        if (! $kontrak) {
            return null;
        }

        $hari = self::hariEfektifKatering($periode);
        $porsi = (int) $kontrak->porsi_dasar;
        $qty = $hari * $porsi;

        $jual = SellPrice::forDate('katering', $awal->toDateString());
        $hargaJual = $jual ? (float) $jual->harga_jual : (float) $kontrak->harga_per_porsi;
        $hargaVendor = (float) $kontrak->harga_per_porsi;

        return [
            'program' => 'katering',
            'keterangan' => 'Katering '.$hari.' hari x '.$porsi.' porsi',
            'qty' => $qty,
            'unit_price' => $hargaJual,
            'cost_price' => $hargaVendor,
            'subtotal' => $qty * $hargaJual,
            'cost_total' => $qty * $hargaVendor,
        ];
    }

    /** Ringkasan uang masuk satu periode. */
    public static function ringkasan(string $periode): array
    {
        $invoices = Invoice::where('periode', $periode)->with('payments')->get();

        $diterbitkan = (float) $invoices->whereIn('status', ['posted', 'partial', 'paid'])->sum('total');
        $masuk = (float) $invoices->sum(fn ($i) => $i->paidAmount());
        $piutang = (float) $invoices->whereIn('status', ['posted', 'partial'])
            ->sum(fn ($i) => $i->outstanding());
        $biaya = (float) $invoices->whereIn('status', ['posted', 'partial', 'paid'])->sum('total_cost');

        return [
            'jumlah_invoice' => $invoices->count(),
            'diterbitkan' => $diterbitkan,
            'masuk' => $masuk,
            'piutang' => $piutang,
            'biaya' => $biaya,
            'margin' => $diterbitkan - $biaya,
            'refund' => (float) Refund::where('periode', $periode)->where('status', '!=', 'void')->sum('amount'),
        ];
    }

    /**
     * Uang keluar yang benar-benar sudah dicairkan ke vendor/driver.
     * Ini "cicilan pihak sekolah" pada pembukuan: biaya riil, bukan tagihan.
     */
    /**
     * Total uang yang benar-benar MASUK dari orang tua, sepanjang waktu.
     *
     * Dipakai berpasangan dengan uangKeluar() supaya kas bersih membandingkan
     * dua angka dengan rentang waktu yang sama. Mencampur "masuk bulan ini"
     * dengan "keluar sepanjang waktu" pernah membuat dashboard menampilkan
     * kas minus padahal uangnya belum tentu hilang.
     */
    public static function uangMasuk(): float
    {
        return (float) \App\Models\InvoicePayment::sum('amount');
    }

    /** Total refund yang sudah menjadi kewajiban (bukan void), sepanjang waktu. */
    public static function refundTotal(): float
    {
        return (float) Refund::where('status', '!=', 'void')->sum('amount');
    }

    public static function uangKeluar(): float
    {
        return (float) \App\Models\ContractPayment::sum('amount')
            + (float) \App\Models\TransportPayment::sum('amount');
    }

    /** Aging piutang: 0-30, 31-60, >60 hari sejak jatuh tempo. */
    public static function aging(): array
    {
        $rows = ['0-30' => 0.0, '31-60' => 0.0, '>60' => 0.0, 'belum_jatuh_tempo' => 0.0];

        foreach (Invoice::belumLunas()->with('payments')->get() as $inv) {
            $sisa = $inv->outstanding();
            if ($sisa <= 0) {
                continue;
            }

            $jatuhTempo = $inv->due_date ?? Carbon::parse($inv->periode.'-01')->endOfMonth();
            $hari = (int) $jatuhTempo->diffInDays(now(), false);

            if ($hari <= 0) {
                $rows['belum_jatuh_tempo'] += $sisa;
            } elseif ($hari <= 30) {
                $rows['0-30'] += $sisa;
            } elseif ($hari <= 60) {
                $rows['31-60'] += $sisa;
            } else {
                $rows['>60'] += $sisa;
            }
        }

        return $rows;
    }

    /**
     * Siswa yang nunggak lebih dari satu bulan — kandidat suspend.
     * Ambang dipilih 30 hari karena keputusan bisnisnya memang bulanan.
     */
    public static function kandidatSuspend(int $minHari = 30): array
    {
        $hasil = [];

        $invoices = Invoice::belumLunas()->with('payments')->get();

        foreach ($invoices->groupBy('student_id') as $studentId => $rows) {
            $lewat = 0.0;
            $tertua = null;

            foreach ($rows as $inv) {
                $sisa = $inv->outstanding();
                if ($sisa <= 0) {
                    continue;
                }
                $jatuhTempo = $inv->due_date ?? Carbon::parse($inv->periode.'-01')->endOfMonth();
                if ($jatuhTempo->diffInDays(now(), false) >= $minHari) {
                    $lewat += $sisa;
                    if ($tertua === null || $jatuhTempo->lt($tertua)) {
                        $tertua = $jatuhTempo;
                    }
                }
            }

            if ($lewat > 0) {
                $hasil[] = [
                    'student_id' => (int) $studentId,
                    'student_name' => $rows->first()->student_name,
                    'class_name' => $rows->first()->class_name,
                    'total_nunggak' => $lewat,
                    'jatuh_tempo_tertua' => $tertua,
                    'hari' => $tertua ? (int) $tertua->diffInDays(now(), false) : 0,
                ];
            }
        }

        usort($hasil, fn ($a, $b) => $b['total_nunggak'] <=> $a['total_nunggak']);

        return $hasil;
    }

    /**
     * Refund yang seharusnya diberikan: absensi x harga jual.
     * Memakai harga JUAL karena itu yang dibayar ortu.
     */
    public static function hitungRefund(int $studentId, string $periode, string $program): array
    {
        $absen = StudentAbsence::where('student_id', $studentId)
            ->where('program', $program)
            ->periode($periode)
            ->count();

        $jual = SellPrice::forDate($program, Carbon::parse($periode.'-01')->toDateString());
        $hargaJual = $jual ? (float) $jual->harga_jual : 0.0;

        return [
            'absent_days' => $absen,
            'unit_price' => $hargaJual,
            'amount' => $absen * $hargaJual,
        ];
    }
}
