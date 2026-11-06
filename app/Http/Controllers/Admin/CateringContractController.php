<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicCalendar;
use App\Models\CateringContract;
use App\Models\DailyCateringTask;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Support\CateringBilling;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CateringContractController extends Controller
{
    public function index()
    {
        $contracts = CateringContract::with(['vendor.vendor', 'tasks', 'payments'])->orderBy('created_at', 'desc')->get();
        $vendors = User::where('role', 'vendor')->get();

        $grandTotalTagihan = 0;
        $grandTotalDibayar = 0;

        foreach ($contracts as $contract) {
            // Satu pintu: porsi & rupiah dihitung CateringBilling (hari libur dikecualikan).
            $totalTagihan = CateringBilling::amount($contract);
            $totalDibayar = CateringBilling::paidAmount($contract);
            $grandTotalTagihan += $totalTagihan;
            $grandTotalDibayar += $totalDibayar;
        }

        $grandTotalSisa = max(0, $grandTotalTagihan - $grandTotalDibayar);

        return view('admin.contracts.index', compact('contracts', 'vendors', 'grandTotalTagihan', 'grandTotalDibayar', 'grandTotalSisa'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'vendor_id' => [
                'required',
                Rule::exists('users', 'id')->where('role', 'vendor'),
            ],
            'judul_kontrak' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'porsi_dasar' => ['required', 'integer', 'min:1'],
            'harga_per_porsi' => ['required', 'numeric', 'min:0'],
        ]);

        DB::beginTransaction();

        try {
            $contract = CateringContract::create([
                'vendor_id' => $request->vendor_id,
                'judul_kontrak' => $request->judul_kontrak,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'porsi_dasar' => $request->porsi_dasar,
                'harga_per_porsi' => $request->harga_per_porsi,
                'is_active' => true,
            ]);

            $generatedTasksCount = $this->generateTasksForContract($contract);

            DB::commit();

            return redirect()->route('admin.contracts.index')
                ->with('success', "Kontrak berhasil dibuat! Sistem otomatis membuat {$generatedTasksCount} jadwal pengiriman (Senin - Kamis).");

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Terjadi kesalahan saat generate jadwal: '.$e->getMessage()]);
        }
    }

    /**
     * Helper untuk generate jadwal tugas Senin s.d. Kamis (Jumat bekal, lewati libur akademik)
     */
    private function generateTasksForContract(CateringContract $contract): int
    {
        // Hanya baris yang benar-benar libur yang boleh melewati hari.
        //
        // Dulu semua baris AcademicCalendar dianggap libur, sehingga catatan
        // seperti "Ujian Semester" atau "Hari Besar" (is_libur = false) ikut
        // menghapus hari tagihan tanpa terlihat di layar mana pun. Jalur
        // armada sudah memfilter `is_libur`; sekarang keduanya sama.
        $holidays = AcademicCalendar::where('is_libur', true)
            ->where('tanggal', '>=', $contract->start_date)
            ->where('tanggal', '<=', $contract->end_date)
            ->get()
            ->map(fn ($libur) => Carbon::parse($libur->tanggal)->format('Y-m-d'))
            ->toArray();

        $currentDate = Carbon::parse($contract->start_date);
        $endDate = Carbon::parse($contract->end_date);
        $generatedTasksCount = 0;

        while ($currentDate->lte($endDate)) {
            if (in_array($currentDate->dayOfWeek, [1, 2, 3, 4])) {
                $dateString = $currentDate->format('Y-m-d');
                if (! in_array($dateString, $holidays)) {
                    DailyCateringTask::create([
                        'catering_contract_id' => $contract->id,
                        'tanggal' => $dateString,
                        'porsi_final' => $contract->porsi_dasar,
                        'status' => 'pending',
                        'status_menu' => 'belum_input',
                    ]);
                    $generatedTasksCount++;
                }
            }
            $currentDate->addDay();
        }

        return $generatedTasksCount;
    }

    public function show($id)
    {
        $contract = CateringContract::with(['vendor.vendor', 'payments', 'tasks' => function ($query) {
            $query->orderBy('tanggal', 'asc');
        }])->findOrFail($id);

        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');

        // Otomatis tandai tugas yang sudah lewat harinya menjadi 'selesai'.
        //
        // `libur` WAJIB dikecualikan. Sebelumnya filter hanya `!= 'selesai'`,
        // sehingga task libur ikut disapu menjadi `selesai` — dan karena
        // CateringBilling menghitung `selesai` sebagai ditagihkan, membuka
        // halaman ini setelah menandai libur justru menaikkan tagihan lagi
        // tanpa ada yang mengubah apa pun secara sengaja.
        DailyCateringTask::where('catering_contract_id', $contract->id)
            ->whereDate('tanggal', '<', $today)
            ->whereNotIn('status', ['selesai', 'libur'])
            ->update(['status' => 'selesai']);

        // Refresh relasi tugas agar status terkini tampil
        $contract->load(['tasks' => fn ($q) => $q->orderBy('tanggal', 'asc')]);

        $totalTagihan = CateringBilling::amount($contract);
        $totalDibayar = CateringBilling::paidAmount($contract);
        $sisaTagihan = max(0, $totalTagihan - $totalDibayar);

        // Sinkronisasi status pelunasan kontrak — definisi lunas ikut CateringBilling
        // supaya status tidak pernah dihitung dengan rumus berbeda dari tagihannya.
        $contract->syncPaymentStatus();

        return view('admin.contracts.show', compact('contract', 'totalTagihan', 'totalDibayar', 'sisaTagihan', 'today'));
    }

    public function updateTask(Request $request, $taskId)
    {
        $request->validate(['porsi_final' => ['required', 'integer', 'min:0']]);

        $task = DailyCateringTask::with(['contract.payments'])->findOrFail($taskId);

        // Validasi Bisnis: Jika minggu ini sudah dibayarkan lunas ke vendor, porsi TERKUNCI PERMANEN
        if ($task->isPaid()) {
            return back()->withErrors(['error' => 'Gagal: Tagihan untuk minggu ini sudah dibayarkan kepada Vendor. Porsi terkunci untuk menjaga keakuratan laporan keuangan.']);
        }

        // Hari libur: porsi tidak relevan dan penandanya tidak boleh hilang.
        if ($task->status === 'libur'
            || app(\App\Services\AcademicCalendarService::class)->isHolidayDate($task->tanggal)) {
            return back()->withErrors(['error' => 'Tanggal ini ditandai libur akademik oleh Koperasi. Porsi tidak dapat disesuaikan; batalkan libur lewat halaman Kalender Akademik bila perlu.']);
        }

        $taskDateStr = Carbon::parse($task->tanggal)->format('Y-m-d');
        $todayStr = Carbon::now('Asia/Jakarta')->format('Y-m-d');
        $nowTime = Carbon::now('Asia/Jakarta')->format('H:i');

        if ($taskDateStr < $todayStr) {
            return back()->withErrors(['error' => 'Gagal: Tidak dapat mengubah porsi untuk hari yang sudah lewat.']);
        }
        if ($taskDateStr === $todayStr && $nowTime >= '09:00') {
            return back()->withErrors(['error' => 'Gagal: Batas waktu penyesuaian absen hari ini (09:00 WIB) sudah ditutup.']);
        }

        $task->update(['porsi_final' => $request->porsi_final]);

        return back()->with('success', 'Porsi harian berhasil disesuaikan. Tagihan telah dikalkulasi ulang.');
    }

    public function reviewMenu(Request $request, $taskId)
    {
        $request->validate([
            'status_menu' => ['required', 'in:disetujui,revisi'],
            'catatan_admin' => ['required_if:status_menu,revisi', 'nullable', 'string', 'max:500'],
        ], [
            'catatan_admin.required_if' => 'Mohon isi catatan/alasan revisi agar vendor dapat memperbaiki menu.',
        ]);

        $task = DailyCateringTask::findOrFail($taskId);
        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');
        $taskDate = Carbon::parse($task->tanggal)->format('Y-m-d');

        // Hari libur akademik: status operasional TIDAK boleh disentuh.
        //
        // `status => 'siap_dikirim'` / `'pending'` di bawah akan menghapus
        // penanda `libur`, dan karena CateringBilling menagih semua status
        // selain `libur`, review menu pada tanggal libur langsung menaikkan
        // tagihan. Menu tetap bisa direview; hanya status tagihannya dijaga.
        $isHoliday = $task->status === 'libur'
            || app(\App\Services\AcademicCalendarService::class)->isHolidayDate($task->tanggal);

        // Jika hari sudah lewat, status tugas tetap selesai. Jika hari ini/mendatang, ikuti status review
        $operationalStatus = ($taskDate < $today)
            ? 'selesai'
            : ($request->status_menu === 'disetujui' ? 'siap_dikirim' : 'pending');

        $task->update($isHoliday
            ? [
                'status_menu' => $request->status_menu,
                'catatan_admin' => $request->status_menu === 'revisi' ? $request->catatan_admin : null,
                // status sengaja dipertahankan `libur`
            ]
            : [
                'status_menu' => $request->status_menu,
                'catatan_admin' => $request->status_menu === 'revisi' ? $request->catatan_admin : null,
                'status' => $operationalStatus,
            ]);

        $pesan = $request->status_menu === 'disetujui' ? 'Menu berhasil disetujui.' : 'Catatan revisi berhasil dikirim ke Vendor.';

        return back()->with('success', $pesan);
    }

    public function markAsPaid(Request $request, $id)
    {
        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'week_label' => ['required', 'string'],
        ]);

        $contract = CateringContract::with(['vendor', 'tasks', 'payments'])->findOrFail($id);

        // 0. Validasi Rekening Bank Vendor: DILARANG transfer jika rekening belum diisi
        if (empty($contract->vendor->bank_name) || empty($contract->vendor->bank_account)) {
            return back()->withErrors(['error' => 'Gagal: Pembayaran tidak dapat diproses karena Vendor belum melengkapi informasi nomor rekening bank di profilnya.']);
        }

        // 1. Cek pencegahan duplikasi pembayaran termin mingguan
        if ($contract->payments()->where('week_label', $request->week_label)->exists()) {
            return back()->withErrors(['error' => "Gagal: Tagihan untuk {$request->week_label} sudah pernah dibayarkan sebelumnya."]);
        }

        // 2. Ambil task yang masuk dalam minggu ini dan kalkulasi nominal di sisi SERVER (Bebas manipulasi)
        $tasksInWeek = $contract->tasks->filter(function ($task) use ($contract, $request) {
            return $contract->getWeekLabelForDate($task->tanggal) === $request->week_label;
        });

        if ($tasksInWeek->isEmpty()) {
            return back()->withErrors(['error' => 'Gagal: Minggu tagihan tidak valid atau tidak memiliki penugasan.']);
        }

        // Nominal dihitung server-side lewat CateringBilling. Task hari libur
        // di dalam minggu ini tidak ikut ditagihkan.
        $calculatedAmount = CateringBilling::weekAmount($contract, $request->week_label);

        if ($calculatedAmount <= 0) {
            return back()->withErrors(['error' => 'Gagal: Total tagihan untuk minggu ini adalah Rp 0. Tidak ada yang perlu dibayarkan.']);
        }

        DB::beginTransaction();

        try {
            // Disk privat: bukti transfer berisi gambar rekening — tidak boleh
            // diakses tanpa auth + cek kepemilikan lewat route payments.proof.
            $path = $request->file('payment_proof')->store('payments', 'local');

            // Jangan pernah menyimpan bukti yang gagal ditulis (lihat catatan
            // di TransportContractController::markAsPaid — insiden path '0').
            if (empty($path) || $path === '0') {
                DB::rollBack();

                return back()->withErrors(['error' => 'Gagal menyimpan bukti transfer ke penyimpanan. Pencairan DIBATALKAN — silakan coba lagi atau hubungi operator server.']);
            }

            $contract->payments()->create([
                'week_label' => $request->week_label,
                'amount' => $calculatedAmount,
                'payment_proof_path' => $path,
            ]);

            // Cek apakah seluruh kontrak sudah lunas — pakai definisi yang sama
            // dengan halaman tagihan & export.
            $contract->load('tasks', 'payments');
            $contract->syncPaymentStatus();

            DB::commit();

            return back()->with('success', "Pembayaran untuk {$request->week_label} sebesar Rp ".number_format($calculatedAmount, 0, ',', '.').' berhasil dikonfirmasi.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Gagal menyimpan pembayaran: '.$e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $contract = CateringContract::with('payments')->findOrFail($id);

            // Hapus file gambar cicilan dari disk
            foreach ($contract->payments as $payment) {
                if ($payment->payment_proof_path) {
                    Storage::disk('local')->delete($payment->payment_proof_path);
                }
            }

            DailyCateringTask::where('catering_contract_id', $contract->id)->delete();
            $contract->payments()->delete();
            $contract->delete();

            DB::commit();

            return redirect()->route('admin.contracts.index')->with('success', 'Kontrak beserta seluruh jadwal dan pembayaran berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Gagal menghapus kontrak: '.$e->getMessage()]);
        }
    }

    /**
     * Export Master Seluruh Kontrak Katering ke Format Excel (.xlsx)
     */
    public function exportAllXlsx()
    {
        $contracts = CateringContract::with(['vendor.vendor', 'tasks', 'payments'])->orderBy('start_date', 'desc')->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Master Kontrak');

        $sheet->setCellValue('A1', 'REKAP MASTER KONTRAK KERJASAMA KATERING');
        $sheet->setCellValue('A2', 'Koperasi Sekolah Kaffah - Tanggal Cetak: '.Carbon::now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB');
        $sheet->mergeCells('A1:L1');
        $sheet->mergeCells('A2:L2');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(13);

        $row = 4;
        $headers = [
            'No', 'Judul Kontrak', 'Vendor Mitra', 'Dapur / PIC (WA)', 'Rekening Bank',
            'Periode Kontrak', 'Porsi/Hari', 'Harga/Porsi (Rp)', 'Total Porsi',
            'Total Tagihan (Rp)', 'Sudah Dibayar (Rp)', 'Sisa Tagihan (Rp)', 'Status',
        ];

        $sheet->fromArray([$headers], null, "A{$row}");

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '138ECB']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ];
        $sheet->getStyle("A{$row}:M{$row}")->applyFromArray($headerStyle);

        $no = 1;
        $totalAllTagihan = 0;
        $totalAllDibayar = 0;
        $totalAllSisa = 0;

        foreach ($contracts as $contract) {
            $row++;
            $totalPorsi = CateringBilling::portions($contract);
            $tagihan = CateringBilling::amount($contract);
            $dibayar = CateringBilling::paidAmount($contract);
            $sisa = max(0, $tagihan - $dibayar);

            $statusText = ($tagihan > 0 && $sisa <= 0) ? 'LUNAS' : ($dibayar > 0 ? 'SEBAGIAN (NYICIL)' : 'BELUM LUNAS');
            $vendorDetail = $contract->vendor->vendor;
            $vendorKitchen = ($contract->vendor->name ?? '-').($vendorDetail?->nama_katering ? " ({$vendorDetail->nama_katering})" : '');
            $kontakPic = $vendorDetail?->kontak_pic ?? '-';
            $bankInfo = $contract->vendor->bank_name ? "{$contract->vendor->bank_name} - {$contract->vendor->bank_account}" : 'Belum diisi';
            $periode = Carbon::parse($contract->start_date)->format('d/m/Y').' - '.Carbon::parse($contract->end_date)->format('d/m/Y');

            $sheet->setCellValue("A{$row}", $no++);
            $sheet->setCellValue("B{$row}", $contract->judul_kontrak);
            $sheet->setCellValue("C{$row}", $vendorKitchen);
            $sheet->setCellValue("D{$row}", $kontakPic);
            $sheet->setCellValue("E{$row}", $bankInfo);
            $sheet->setCellValue("F{$row}", $periode);
            $sheet->setCellValue("G{$row}", $contract->porsi_dasar);
            $sheet->setCellValue("H{$row}", $contract->harga_per_porsi);
            $sheet->setCellValue("I{$row}", $totalPorsi);
            $sheet->setCellValue("J{$row}", $tagihan);
            $sheet->setCellValue("K{$row}", $dibayar);
            $sheet->setCellValue("L{$row}", $sisa);
            $sheet->setCellValue("M{$row}", $statusText);

            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("M{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("J{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("K{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("L{$row}")->getNumberFormat()->setFormatCode('#,##0');

            $totalAllTagihan += $tagihan;
            $totalAllDibayar += $dibayar;
            $totalAllSisa += $sisa;
        }

        // Baris Total Akumulasi
        $row++;
        $sheet->setCellValue("A{$row}", 'TOTAL KESELURUHAN');
        $sheet->mergeCells("A{$row}:I{$row}");
        $sheet->setCellValue("J{$row}", $totalAllTagihan);
        $sheet->setCellValue("K{$row}", $totalAllDibayar);
        $sheet->setCellValue("L{$row}", $totalAllSisa);
        $sheet->setCellValue("M{$row}", '');

        $sheet->getStyle("A{$row}:M{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}:M{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EBF8FF');
        $sheet->getStyle("J{$row}:L{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("A4:M{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Rekap_Master_Kontrak_Katering_'.date('Ymd_His').'.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Export Master Seluruh Kontrak Katering ke Format CSV (.csv)
     */
    public function exportAllCsv()
    {
        $contracts = CateringContract::with(['vendor.vendor', 'tasks', 'payments'])->orderBy('start_date', 'desc')->get();

        $fileName = 'Rekap_Master_Kontrak_Katering_'.date('Ymd_His').'.csv';

        return new StreamedResponse(function () use ($contracts) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

            fputcsv($handle, ['REKAP MASTER SELURUH KONTRAK KATERING']);
            fputcsv($handle, ['Koperasi Sekolah Kaffah - Tanggal: '.Carbon::now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB']);
            fputcsv($handle, []);

            fputcsv($handle, [
                'No', 'Judul Kontrak', 'Vendor Mitra', 'Dapur / PIC', 'Kontak WhatsApp',
                'Rekening Bank', 'Periode Mulai', 'Periode Selesai', 'Porsi/Hari',
                'Harga Satuan (Rp)', 'Total Porsi', 'Total Tagihan (Rp)', 'Sudah Dibayar (Rp)', 'Sisa Tagihan (Rp)', 'Status',
            ]);

            $no = 1;
            $totalTagihan = 0;
            $totalDibayar = 0;

            foreach ($contracts as $contract) {
                $subPorsi = CateringBilling::portions($contract);
                $subTagihan = CateringBilling::amount($contract);
                $subDibayar = CateringBilling::paidAmount($contract);
                $subSisa = max(0, $subTagihan - $subDibayar);
                $statusText = ($subTagihan > 0 && $subSisa <= 0) ? 'LUNAS' : ($subDibayar > 0 ? 'NYICIL' : 'BELUM LUNAS');

                $vendorDetail = $contract->vendor->vendor;

                fputcsv($handle, [
                    $no++,
                    $contract->judul_kontrak,
                    $contract->vendor->name ?? '-',
                    $vendorDetail?->nama_katering ?? '-',
                    $vendorDetail?->kontak_pic ?? '-',
                    $contract->vendor->bank_name ? "{$contract->vendor->bank_name} - {$contract->vendor->bank_account}" : 'Belum diisi',
                    Carbon::parse($contract->start_date)->format('d/m/Y'),
                    Carbon::parse($contract->end_date)->format('d/m/Y'),
                    $contract->porsi_dasar,
                    $contract->harga_per_porsi,
                    $subPorsi,
                    $subTagihan,
                    $subDibayar,
                    $subSisa,
                    $statusText,
                ]);

                $totalTagihan += $subTagihan;
                $totalDibayar += $subDibayar;
            }

            fputcsv($handle, ['TOTAL KESELURUHAN', '', '', '', '', '', '', '', '', '', '', $totalTagihan, $totalDibayar, max(0, $totalTagihan - $totalDibayar), '']);

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Export Rekap Kontrak Katering Tunggal ke Format Excel (.xlsx)
     */
    public function exportXlsx($id)
    {
        $contract = CateringContract::with(['vendor.vendor', 'payments', 'tasks' => fn ($q) => $q->orderBy('tanggal', 'asc')])->findOrFail($id);

        $spreadsheet = new Spreadsheet;

        // ----------------------------------------------------
        // SHEET 1: REKAP TERMIN MINGGUAN & KONTRAK
        // ----------------------------------------------------
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Rekap Mingguan');

        // Header Info Kontrak
        $sheet1->setCellValue('A1', 'REKAP PEMBAYARAN KONTRAK KATERING');
        $sheet1->setCellValue('A2', 'Koperasi Sekolah Kaffah');
        $sheet1->mergeCells('A1:E1');
        $sheet1->mergeCells('A2:E2');
        $sheet1->getStyle('A1:A2')->getFont()->setBold(true)->setSize(14);

        $vendorNameWithKitchen = ($contract->vendor->name ?? '-').($contract->vendor->vendor?->nama_katering ? ' ('.$contract->vendor->vendor->nama_katering.')' : '');
        $rekeningText = $contract->vendor->bank_name ? "{$contract->vendor->bank_name} - {$contract->vendor->bank_account} a.n. {$contract->vendor->bank_account_name}" : 'Belum dilengkapi';

        $sheet1->setCellValue('A4', 'Judul Kontrak:');
        $sheet1->setCellValue('B4', $contract->judul_kontrak);
        $sheet1->setCellValue('A5', 'Vendor Mitra:');
        $sheet1->setCellValue('B5', $vendorNameWithKitchen);
        $sheet1->setCellValue('A6', 'Kontak WhatsApp:');
        $sheet1->setCellValue('B6', $contract->vendor->vendor?->kontak_pic ?? '-');
        $sheet1->setCellValue('A7', 'Rekening Bank:');
        $sheet1->setCellValue('B7', $rekeningText);
        $sheet1->setCellValue('A8', 'Periode:');
        $sheet1->setCellValue('B8', Carbon::parse($contract->start_date)->format('d/m/Y').' - '.Carbon::parse($contract->end_date)->format('d/m/Y'));
        $sheet1->setCellValue('A9', 'Harga Satuan:');
        $sheet1->setCellValue('B9', 'Rp '.number_format($contract->harga_per_porsi, 0, ',', '.'));
        $sheet1->getStyle('A4:A9')->getFont()->setBold(true);

        // Tabel Rekap Mingguan
        $row = 11;
        $sheet1->setCellValue("A{$row}", 'No');
        $sheet1->setCellValue("B{$row}", 'Termin / Minggu');
        $sheet1->setCellValue("C{$row}", 'Total Porsi');
        $sheet1->setCellValue("D{$row}", 'Total Tagihan (Rp)');
        $sheet1->setCellValue("E{$row}", 'Status Pembayaran');
        $sheet1->setCellValue("F{$row}", 'Tanggal Pembayaran');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '138ECB']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ];
        $sheet1->getStyle("A{$row}:F{$row}")->applyFromArray($headerStyle);

        $groupedTasks = $contract->getWeeklyTasks();
        $no = 1;
        $totalAllPorsi = 0;
        $totalAllTagihan = 0;
        $totalAllDibayar = 0;

        foreach ($groupedTasks as $weekLabel => $tasksInWeek) {
            $row++;
            // Task hari libur tidak ditagihkan: porsi & subtotal dihitung
            // dari task yang boleh ditagih saja.
            $tasksBillable = $tasksInWeek->reject(fn ($t) => CateringBilling::isHoliday($t));
            $subTotalPorsi = $tasksBillable->sum('porsi_final');
            $subTotalTagihan = $subTotalPorsi * $contract->harga_per_porsi;
            $payment = $contract->payments->firstWhere('week_label', $weekLabel);

            $statusText = $payment ? 'LUNAS' : 'BELUM DIBAYAR';
            $paidDate = $payment ? Carbon::parse($payment->created_at)->format('d/m/Y H:i') : '-';

            $sheet1->setCellValue("A{$row}", $no++);
            $sheet1->setCellValue("B{$row}", $weekLabel);
            $sheet1->setCellValue("C{$row}", $subTotalPorsi);
            $sheet1->setCellValue("D{$row}", $subTotalTagihan);
            $sheet1->setCellValue("E{$row}", $statusText);
            $sheet1->setCellValue("F{$row}", $paidDate);

            $sheet1->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet1->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $totalAllPorsi += $subTotalPorsi;
            $totalAllTagihan += $subTotalTagihan;
            if ($payment) {
                $totalAllDibayar += $payment->amount;
            }
        }

        // Total Baris
        $row++;
        $sheet1->setCellValue("A{$row}", 'TOTAL');
        $sheet1->mergeCells("A{$row}:B{$row}");
        $sheet1->setCellValue("C{$row}", $totalAllPorsi);
        $sheet1->setCellValue("D{$row}", $totalAllTagihan);
        $sheet1->setCellValue("E{$row}", 'Dibayar: Rp '.number_format($totalAllDibayar, 0, ',', '.'));
        $sheet1->setCellValue("F{$row}", 'Sisa: Rp '.number_format($totalAllTagihan - $totalAllDibayar, 0, ',', '.'));

        $sheet1->getStyle("A{$row}:F{$row}")->getFont()->setBold(true);
        $sheet1->getStyle("A{$row}:F{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EBF8FF');
        $sheet1->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet1->getStyle("A11:F{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (range('A', 'F') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        // ----------------------------------------------------
        // SHEET 2: RINCIAN JADWAL & MENU HARIAN
        // ----------------------------------------------------
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rincian Harian');

        $sheet2->setCellValue('A1', 'RINCIAN HARIAN PENUGASAN & MENU KATERING');
        $sheet2->mergeCells('A1:J1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $rRow = 3;
        $sheet2->setCellValue("A{$rRow}", 'No');
        $sheet2->setCellValue("B{$rRow}", 'Hari & Tanggal');
        $sheet2->setCellValue("C{$rRow}", 'Porsi Final');
        $sheet2->setCellValue("D{$rRow}", 'Menu 1 (Utama)');
        $sheet2->setCellValue("E{$rRow}", 'Menu 2');
        $sheet2->setCellValue("F{$rRow}", 'Menu 3');
        $sheet2->setCellValue("G{$rRow}", 'Menu 4');
        $sheet2->setCellValue("H{$rRow}", 'Menu 5');
        $sheet2->setCellValue("I{$rRow}", 'Status Menu (QC)');
        $sheet2->setCellValue("J{$rRow}", 'Status Tugas');

        $sheet2->getStyle("A{$rRow}:J{$rRow}")->applyFromArray($headerStyle);

        $rNo = 1;
        foreach ($contract->tasks as $task) {
            $rRow++;
            $hariTanggal = Carbon::parse($task->tanggal)->translatedFormat('l, d M Y');

            $sheet2->setCellValue("A{$rRow}", $rNo++);
            $sheet2->setCellValue("B{$rRow}", $hariTanggal);
            $sheet2->setCellValue("C{$rRow}", $task->porsi_final);
            $sheet2->setCellValue("D{$rRow}", $task->menu_1 ?? '-');
            $sheet2->setCellValue("E{$rRow}", $task->menu_2 ?? '-');
            $sheet2->setCellValue("F{$rRow}", $task->menu_3 ?? '-');
            $sheet2->setCellValue("G{$rRow}", $task->menu_4 ?? '-');
            $sheet2->setCellValue("H{$rRow}", $task->menu_5 ?? '-');
            $sheet2->setCellValue("I{$rRow}", strtoupper(str_replace('_', ' ', $task->status_menu)));
            $sheet2->setCellValue("J{$rRow}", strtoupper(str_replace('_', ' ', $task->status)));

            $sheet2->getStyle("A{$rRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle("C{$rRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle("I{$rRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle("J{$rRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet2->getStyle("A3:J{$rRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (range('A', 'J') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $safeTitle = preg_replace('/[^A-Za-z0-9_\-]/', '_', $contract->judul_kontrak);
        $fileName = "Rekap_Katering_{$safeTitle}_".date('Ymd_His').'.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Export Rekap Kontrak Katering ke Format CSV (.csv)
     */
    public function exportCsv($id)
    {
        $contract = CateringContract::with(['vendor.vendor', 'payments', 'tasks' => fn ($q) => $q->orderBy('tanggal', 'asc')])->findOrFail($id);

        $safeTitle = preg_replace('/[^A-Za-z0-9_\-]/', '_', $contract->judul_kontrak);
        $fileName = "Rekap_Katering_{$safeTitle}_".date('Ymd_His').'.csv';

        return new StreamedResponse(function () use ($contract) {
            $handle = fopen('php://output', 'w');

            // Tulis UTF-8 BOM agar terbaca sempurna di Microsoft Excel (khusus format Indonesia)
            fwrite($handle, "\xEF\xBB\xBF");

            $vendorNameWithKitchen = ($contract->vendor->name ?? '-').($contract->vendor->vendor?->nama_katering ? ' ('.$contract->vendor->vendor->nama_katering.')' : '');
            $rekeningText = $contract->vendor->bank_name ? "{$contract->vendor->bank_name} - {$contract->vendor->bank_account} a.n. {$contract->vendor->bank_account_name}" : 'Belum dilengkapi';

            // Bagian 1: Header Kontrak
            fputcsv($handle, ['INFORMASI KONTRAK KATERING']);
            fputcsv($handle, ['Judul Kontrak', $contract->judul_kontrak]);
            fputcsv($handle, ['Vendor Mitra', $vendorNameWithKitchen]);
            fputcsv($handle, ['Kontak WhatsApp', $contract->vendor->vendor?->kontak_pic ?? '-']);
            fputcsv($handle, ['Rekening Bank', $rekeningText]);
            fputcsv($handle, ['Periode', Carbon::parse($contract->start_date)->format('d/m/Y').' - '.Carbon::parse($contract->end_date)->format('d/m/Y')]);
            fputcsv($handle, ['Harga Satuan (Rp)', $contract->harga_per_porsi]);
            fputcsv($handle, []);

            // Bagian 2: Rekap Mingguan
            fputcsv($handle, ['REKAP PEMBAYARAN PER MINGGU']);
            fputcsv($handle, ['No', 'Termin / Minggu', 'Total Porsi', 'Nominal Tagihan (Rp)', 'Status Pembayaran', 'Tanggal Pelunasan']);

            $groupedTasks = $contract->getWeeklyTasks();
            $no = 1;
            $totalPorsi = 0;
            $totalTagihan = 0;
            $totalDibayar = 0;

            foreach ($groupedTasks as $weekLabel => $tasksInWeek) {
                $tasksBillable = $tasksInWeek->reject(fn ($t) => CateringBilling::isHoliday($t));
                $subPorsi = $tasksBillable->sum('porsi_final');
                $subTagihan = $subPorsi * $contract->harga_per_porsi;
                $payment = $contract->payments->firstWhere('week_label', $weekLabel);

                $statusText = $payment ? 'LUNAS' : 'BELUM DIBAYAR';
                $paidDate = $payment ? Carbon::parse($payment->created_at)->format('d/m/Y H:i') : '-';

                fputcsv($handle, [
                    $no++,
                    $weekLabel,
                    $subPorsi,
                    $subTagihan,
                    $statusText,
                    $paidDate,
                ]);

                $totalPorsi += $subPorsi;
                $totalTagihan += $subTagihan;
                if ($payment) {
                    $totalDibayar += $payment->amount;
                }
            }

            fputcsv($handle, ['TOTAL', '', $totalPorsi, $totalTagihan, 'Sudah Dibayar: '.$totalDibayar, 'Sisa: '.($totalTagihan - $totalDibayar)]);
            fputcsv($handle, []);

            // Bagian 3: Rincian Jadwal Harian
            fputcsv($handle, ['RINCIAN HARIAN PENUGASAN']);
            fputcsv($handle, ['No', 'Hari & Tanggal', 'Porsi Final', 'Subtotal (Rp)', 'Menu 1', 'Menu 2', 'Menu 3', 'Menu 4', 'Menu 5', 'Status QC Menu', 'Status Pengiriman']);

            $rNo = 1;
            foreach ($contract->tasks as $task) {
                fputcsv($handle, [
                    $rNo++,
                    Carbon::parse($task->tanggal)->translatedFormat('l, d M Y'),
                    CateringBilling::isHoliday($task) ? 0 : $task->porsi_final,
                    CateringBilling::taskAmount($contract, $task),
                    $task->menu_1 ?? '-',
                    $task->menu_2 ?? '-',
                    $task->menu_3 ?? '-',
                    $task->menu_4 ?? '-',
                    $task->menu_5 ?? '-',
                    strtoupper(str_replace('_', ' ', $task->status_menu)),
                    strtoupper(str_replace('_', ' ', $task->status)),
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
