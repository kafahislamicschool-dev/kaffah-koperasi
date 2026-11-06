<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Refund;
use App\Models\StudentProgram;
use App\Support\SchoolFinance;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Dashboard pendapatan sekolah.
 *
 * Prinsipnya sama dengan SchoolFinance: TIDAK menyimpan angka laporan.
 * Semua yang tampil di sini dihitung ulang dari invoice + pembayaran +
 * refund setiap kali halaman dibuka. Kalau ada angka yang disimpan, cepat
 * atau lambat angka itu akan berbeda dari invoice aslinya dan admin tidak
 * tahu mana yang benar.
 *
 * Laba-rugi dipisah dua lapis supaya tidak menyesatkan:
 *  - margin tagihan  = yang ditagihkan ke ortu - biaya vendor (hak sekolah)
 *  - uang keluar     = yang benar-benar sudah dicairkan ke vendor/driver
 * Margin boleh ada di atas kertas walau uangnya belum cair; menyamakan
 * keduanya membuat laporan terlihat untung padahal kas masih tertahan.
 */
class RevenueController extends Controller
{
    public function index(Request $request)
    {
        $periode = $request->get('periode', now('Asia/Jakarta')->format('Y-m'));

        // ==== 1. Ringkasan periode terpilih ====
        $ringkasan = SchoolFinance::ringkasan($periode);

        // ==== 2. Per program (katering / armada) ====
        // Diambil dari invoice_items, bukan dari kontrak: yang menentukan
        // pendapatan adalah apa yang benar-benar DITERBITKAN, bukan apa
        // yang seharusnya ada.
        $perProgram = InvoiceItem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.periode', $periode)
            ->whereIn('invoices.status', ['posted', 'partial', 'paid'])
            ->groupBy('invoice_items.program')
            ->selectRaw('invoice_items.program as program')
            ->selectRaw('COUNT(DISTINCT invoice_items.invoice_id) as jumlah_invoice')
            ->selectRaw('SUM(invoice_items.qty) as qty')
            ->selectRaw('SUM(invoice_items.subtotal) as jual')
            ->selectRaw('SUM(invoice_items.cost_total) as biaya')
            ->get()
            ->map(function ($r) {
                $jual = (float) $r->jual;
                $biaya = (float) $r->biaya;

                return [
                    'program' => $r->program,
                    'jumlah_invoice' => (int) $r->jumlah_invoice,
                    'qty' => (float) $r->qty,
                    'jual' => $jual,
                    'biaya' => $biaya,
                    'margin' => $jual - $biaya,
                ];
            });

        // ==== 3. Tren 6 bulan terakhir ====
        // Enam bulan dipilih karena cukup untuk melihat pola, tanpa membuat
        // grafiknya jadi tidak terbaca di layar HP.
        $tren = collect(range(5, 0))->map(function ($mundur) use ($periode) {
            $bulan = Carbon::parse($periode.'-01')->subMonths($mundur);
            $p = $bulan->format('Y-m');
            $r = SchoolFinance::ringkasan($p);

            return [
                'periode' => $p,
                'label' => $bulan->translatedFormat('M y'),
                'masuk' => $r['masuk'],
                'diterbitkan' => $r['diterbitkan'],
                'margin' => $r['margin'],
            ];
        });

        $trenMaks = max(1, $tren->max('diterbitkan'));

        // ==== 4. Status bayar per siswa ====
        $invoices = Invoice::with('payments')
            ->where('periode', $periode)
            ->orderBy('class_name')
            ->orderBy('student_name')
            ->get();

        $perSiswa = $invoices->map(function ($inv) {
            return [
                'invoice_number' => $inv->invoice_number,
                'student_id' => $inv->student_id,
                'student_name' => $inv->student_name,
                'class_name' => $inv->class_name,
                'total' => (float) $inv->total,
                'dibayar' => $inv->paidAmount(),
                'sisa' => $inv->outstanding(),
                'status' => $inv->status,
                'id' => $inv->id,
            ];
        });

        // Rekap per kelas: dipakai kepala sekolah untuk melihat kelas mana
        // yang paling banyak nunggak.
        $perKelas = $perSiswa->groupBy(fn ($r) => $r['class_name'] ?: 'Tanpa Kelas')
            ->map(function ($rows, $kelas) {
                return [
                    'kelas' => $kelas,
                    'siswa' => $rows->count(),
                    'total' => (float) $rows->sum('total'),
                    'dibayar' => (float) $rows->sum('dibayar'),
                    'sisa' => (float) $rows->sum('sisa'),
                ];
            })->sortByDesc('sisa')->values();

        // ==== 5. Aging piutang & kandidat suspend ====
        $aging = SchoolFinance::aging();
        $kandidatSuspend = SchoolFinance::kandidatSuspend(30);

        // ==== 6. Laba-rugi ====
        // Dua blok terpisah, dan pemisahan ini disengaja:
        //
        //   (a) LABA RUGI PERIODE  -> hanya menyangkut invoice periode ini.
        //       Menjawab "bulan ini kita untung berapa dari tagihan".
        //
        //   (b) ARUS KAS SEPANJANG WAKTU -> semua uang masuk vs semua uang
        //       keluar, tanpa batas periode.
        //       Menjawab "kas sekolah sekarang sehat atau tidak".
        //
        // Kenapa tidak digabung: tabel pembayaran vendor hanya punya
        // created_at, tidak punya kolom periode tagihan. Kalau "masuk bulan
        // ini" dikurangi "keluar sepanjang waktu", hasilnya SELALU minus
        // selama sekolah masih menyimpan saldo bulan-bulan sebelumnya.
        // Angka seperti itu bukan informasi, tapi alarm palsu.
        $refundPeriode = (float) Refund::where('periode', $periode)
            ->where('status', '!=', 'void')
            ->sum('amount');

        $labaRugi = [
            'masuk' => $ringkasan['masuk'],
            'biaya_tagihan' => $ringkasan['biaya'],
            'margin_tagihan' => $ringkasan['margin'],
            'refund' => $refundPeriode,
            'margin_bersih' => $ringkasan['margin'] - $refundPeriode,
        ];

        $kas = [
            'masuk_total' => SchoolFinance::uangMasuk(),
            'refund_total' => SchoolFinance::refundTotal(),
            'keluar_total' => SchoolFinance::uangKeluar(),
        ];
        $kas['saldo'] = $kas['masuk_total'] - $kas['keluar_total'] - $kas['refund_total'];

        // ==== 7. Daftar siswa aktif (untuk konteks suspend) ====
        $programAktif = StudentProgram::where('status', 'aktif')
            ->selectRaw('program, COUNT(*) as jumlah')
            ->groupBy('program')
            ->pluck('jumlah', 'program');

        return view('admin.finance.revenue', compact(
            'periode', 'ringkasan', 'perProgram', 'tren', 'trenMaks',
            'perSiswa', 'perKelas', 'aging', 'kandidatSuspend',
            'labaRugi', 'kas', 'programAktif'
        ));
    }
}
