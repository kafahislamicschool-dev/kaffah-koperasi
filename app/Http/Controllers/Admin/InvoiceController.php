<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Refund;
use App\Models\StudentAbsence;
use App\Services\InvoiceGenerator;
use App\Support\SchoolFinance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Tagihan bulanan ke orang tua: terbitkan, catat pembayaran, lihat rincian.
 *
 * Semua penulisan status invoice lewat Invoice::syncStatus(), bukan di-set
 * manual di sini. Kalau status diisi tangan, cepat atau lambat ada invoice
 * 'lunas' yang sebenarnya kurang bayar — dan laporan piutang jadi salah.
 */
class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $periode = $request->get('periode', now('Asia/Jakarta')->format('Y-m'));

        $invoices = Invoice::with(['items', 'payments'])
            ->where('periode', $periode)
            ->orderByDesc('total')
            ->get();

        $ringkasan = SchoolFinance::ringkasan($periode);

        // Rincian per program pada periode ini — dipakai untuk kartu ringkas.
        $perProgram = $invoices->flatMap->items->groupBy('program')->map(function ($rows) {
            return [
                'qty' => (float) $rows->sum('qty'),
                'jual' => (float) $rows->sum('subtotal'),
                'biaya' => (float) $rows->sum('cost_total'),
                'margin' => (float) $rows->sum('subtotal') - (float) $rows->sum('cost_total'),
            ];
        });

        $sudahTerbit = $invoices->isNotEmpty();

        return view('admin.finance.invoices', compact(
            'invoices', 'periode', 'ringkasan', 'perProgram', 'sudahTerbit'
        ));
    }

    public function generate(Request $request, InvoiceGenerator $generator)
    {
        $validated = $request->validate([
            'periode' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $hasil = $generator->generate($validated['periode'], auth()->id());

        if ($hasil['created'] === 0 && $hasil['skipped'] === 0) {
            return back()->withErrors([
                'error' => 'Tidak ada siswa aktif pada periode '.$validated['periode']
                    .'. Daftarkan siswa ke program lebih dulu di halaman Pendaftaran Program.',
            ]);
        }

        $pesan = $hasil['created'].' invoice diterbitkan';
        if ($hasil['skipped'] > 0) {
            $pesan .= ', '.$hasil['skipped'].' dilewati (sudah ada)';
        }
        if (! empty($hasil['tanpa_harga'])) {
            $pesan .= '. Perhatian: harga jual '.implode(' & ', $hasil['tanpa_harga'])
                .' belum diatur, tagihan memakai harga vendor.';
        }

        return back()->with('success', $pesan.'.');
    }

    public function show($id)
    {
        $invoice = Invoice::with(['items', 'payments.recorder', 'student'])->findOrFail($id);

        // Refund yang sudah dihitung untuk siswa & periode ini, sebagai
        // konteks saat admin menagih: kalau ada refund, tagihan bersihnya
        // lebih kecil dan admin perlu tahu sebelum menagih angka penuh.
        $refunds = Refund::where('student_id', $invoice->student_id)
            ->where('periode', $invoice->periode)
            ->get();

        $absences = StudentAbsence::where('student_id', $invoice->student_id)
            ->periode($invoice->periode)
            ->orderBy('tanggal')
            ->get();

        return view('admin.finance.invoice-show', compact('invoice', 'refunds', 'absences'));
    }

    /**
     * Catat uang masuk dari orang tua.
     *
     * Boleh dicicil: setiap baris disimpan terpisah supaya riwayat
     * pembayaran bisa diaudit, lalu status invoice disinkronkan.
     */
    public function storePayment(Request $request, $id)
    {
        $invoice = Invoice::findOrFail($id);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'paid_at' => ['required', 'date'],
            'method' => ['required', 'in:transfer,tunai,wallet'],
            'reference' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $sisa = $invoice->outstanding();

        // Menolak lebih bayar di sini, bukan membiarkannya: kelebihan bayar
        // harus lewat jalur refund supaya tercatat sebagai kewajiban sekolah,
        // bukan diam-diam menempel di invoice.
        if ($validated['amount'] > $sisa + 0.01) {
            return back()->withErrors([
                'error' => 'Nominal Rp'.number_format($validated['amount'], 0, ',', '.')
                    .' melebihi sisa tagihan Rp'.number_format($sisa, 0, ',', '.')
                    .'. Kelebihan bayar harus dicatat sebagai refund.',
            ]);
        }

        DB::transaction(function () use ($invoice, $validated) {
            InvoicePayment::create([
                'invoice_id' => $invoice->id,
                'amount' => $validated['amount'],
                'paid_at' => $validated['paid_at'],
                'method' => $validated['method'],
                'reference' => $validated['reference'] ?? null,
                'recorded_by' => auth()->id(),
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $invoice->syncStatus();
        });

        return back()->with('success', 'Pembayaran Rp'.number_format($validated['amount'], 0, ',', '.')
            .' tercatat. Status invoice: '.$invoice->fresh()->status.'.');
    }

    /**
     * Hitung refund dari absensi yang tercatat, untuk satu siswa & periode.
     * Nominalnya = jumlah absen x harga jual, karena itu yang dibayar ortu.
     */
    public function hitungRefund(Request $request)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
            'periode' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'program' => ['required', 'in:katering,armada'],
        ]);

        return response()->json(SchoolFinance::hitungRefund(
            (int) $validated['student_id'],
            $validated['periode'],
            $validated['program']
        ));
    }
}
