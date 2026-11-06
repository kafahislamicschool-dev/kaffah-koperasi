<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicCalendar;
use App\Models\DailyTransportTask;
use App\Models\Student;
use App\Models\TransportContract;
use App\Models\TransportPayment;
use App\Models\User;
use App\Support\TransportBilling;
use App\Services\TaskAdjustmentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransportContractController extends Controller
{
    public function index()
    {
        // Ambil data kontrak transport, urutkan dari yang terbaru
        $contracts = TransportContract::with(['driver', 'student', 'tasks'])->orderBy('created_at', 'desc')->get();

        // Ambil daftar driver
        $drivers = User::where('role', 'driver')->get();

        // Hitung akumulasi tagihan kas armada jemputan
        $grandTotalTagihan = 0;
        $grandTotalDibayar = 0;
        $grandTotalSisa = 0;

        foreach ($contracts as $contract) {
            // Satu pintu: hitungan trip & rupiah tidak boleh ditulis ulang di sini.
            $nilaiTagihan = TransportBilling::amount($contract);

            $grandTotalTagihan += $nilaiTagihan;
            if ($contract->payment_status === 'lunas') {
                $grandTotalDibayar += $nilaiTagihan;
            } else {
                $grandTotalSisa += $nilaiTagihan;
            }
        }

        // Daftar siswa dibaca dari DB kantin (read-only).
        // Tidak ada fallback data dummy: jika koneksi gagal, lebih baik
        // halaman error daripada admin membuat kontrak ke siswa palsu.
        $students = Student::query()
            ->select('s.id', 's.nis', 's.name', 's.status', 's.class_id', 'c.name as class_name')
            ->from('students as s')
            ->leftJoin('classes as c', 's.class_id', '=', 'c.id')
            ->where('s.status', 'active')
            ->orderBy('c.name', 'asc')
            ->orderBy('s.name', 'asc')
            ->get();

        // Daftar kelas untuk dropdown bertingkat (Kelas -> Nama).
        // Tanpa ini, satu select berisi seluruh siswa sekolah (bisa 2000+ baris)
        // dan praktis tidak bisa dipakai.
        $classes = $students
            ->filter(fn ($s) => ! empty($s->class_id))
            ->groupBy('class_id')
            ->map(fn ($group) => (object) [
                'id' => $group->first()->class_id,
                'name' => $group->first()->class_name ?? 'Tanpa Kelas',
                'total' => $group->count(),
            ])
            ->sortBy('name')
            ->values();

        return view('admin.transports.index', compact(
            'contracts',
            'drivers',
            'students',
            'classes',
            'grandTotalTagihan',
            'grandTotalDibayar',
            'grandTotalSisa'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'driver_id' => ['required', 'exists:users,id'],
            'student_id' => ['required'],
            'tipe_layanan' => ['required', 'in:antar_saja,jemput_saja,antar_jemput'],
            'tarif_per_jalan' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            // Kolom DB transport_contracts.maps_link = varchar(255).
            // Batas validasi HARUS sama dengan batas kolom, kalau tidak MySQL
            // memotong insert (1406) dan seluruh transaksi ikut rollback.
            'maps_link' => ['nullable', 'string', 'max:255'],
            'no_wa_ortu' => ['nullable', 'string', 'max:20'],
        ], [
            'maps_link.max' => 'Link Google Maps kepanjangan (maksimal 255 karakter). Pakai link pendek dari tombol Share di Google Maps, atau kosongkan saja.',
        ]);

        DB::beginTransaction();

        try {
            // 1. Buat Kontrak Transport
            $contract = TransportContract::create([
                'driver_id' => $request->driver_id,
                'student_id' => $request->student_id,
                'maps_link' => $request->maps_link,
                'no_wa_ortu' => $request->no_wa_ortu,
                'tipe_layanan' => $request->tipe_layanan,
                'tarif_per_jalan' => $request->tarif_per_jalan,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'is_active' => true,
                'payment_status' => 'belum_lunas',
            ]);

            // 2. Ambil hari libur dari Kalender Akademik (hanya yang is_libur = true)
            $holidays = AcademicCalendar::where('is_libur', true)
                ->where('tanggal', '>=', $request->start_date)
                ->where('tanggal', '<=', $request->end_date)
                ->pluck('tanggal')
                ->map(fn ($date) => Carbon::parse($date)->format('Y-m-d'))
                ->toArray();

            // 3. Tentukan status awal berdasarkan tipe layanan
            $statusAntar = in_array($request->tipe_layanan, ['antar_saja', 'antar_jemput']) ? 'pending' : 'abaikan';
            $statusJemput = in_array($request->tipe_layanan, ['jemput_saja', 'antar_jemput']) ? 'pending' : 'abaikan';

            // 4. Generate Jadwal Harian Senin–Jumat (lewati hari libur akademik)
            $currentDate = Carbon::parse($request->start_date);
            $endDate = Carbon::parse($request->end_date);
            $generatedTasksCount = 0;

            while ($currentDate->lte($endDate)) {
                // Jadwal driver: Senin–Jumat (dayOfWeek 1–5)
                if ($currentDate->isWeekday()) {
                    $dateString = $currentDate->format('Y-m-d');

                    if (! in_array($dateString, $holidays)) {
                        DailyTransportTask::create([
                            'transport_contract_id' => $contract->id,
                            'tanggal' => $dateString,
                            'status_antar' => $statusAntar,
                            'status_jemput' => $statusJemput,
                        ]);
                        $generatedTasksCount++;
                    }
                }
                $currentDate->addDay();
            }

            DB::commit();

            return redirect()->route('admin.transports.index')
                ->with('success', "Kontrak jemputan berhasil dibuat! Sistem men-generate {$generatedTasksCount} jadwal aktif.");
        } catch (\Exception $e) {
            DB::rollBack();

            // Tanpa ini kegagalan simpan tidak meninggalkan jejak apa pun:
            // storage/logs kosong, admin hanya melihat daftar yang tetap kosong.
            \Log::error('Gagal membuat kontrak transport', [
                'driver_id' => $request->driver_id,
                'student_id' => $request->student_id,
                'maps_link_length' => strlen((string) $request->maps_link),
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors(['error' => 'Gagal menyimpan kontrak transport: '.$e->getMessage()]);
        }
    }

    public function show($id)
    {
        $contract = TransportContract::with(['driver', 'driver.driver', 'student'])->findOrFail($id);

        $tasks = DailyTransportTask::where('transport_contract_id', $id)
            ->orderBy('tanggal', 'asc')
            ->get();

        // Kalkulasi Total Tagihan/Gaji Driver berdasarkan leg yang benar-benar 'selesai'.
        // Angka ini WAJIB berasal dari TransportBilling supaya identik dengan nominal
        // yang nanti dihitung server di markAsPaid().
        $contract->load('tasks', 'payments');

        $breakdown = TransportBilling::breakdown($contract);
        $totalTripSelesai = $breakdown['total'];
        $totalTagihan = TransportBilling::amount($contract);

        // Rincian pencairan berikutnya: dipakai tombol & modal konfirmasi supaya
        // admin melihat angka yang sama persis dengan yang akan dieksekusi server.
        $nextPayout = TransportBilling::nextPayout($contract);
        $totalDibayar = TransportBilling::paidAmount($contract);
        $sisaTagihan = TransportBilling::outstanding($contract);

        // Badge "dikoreksi admin": satu query untuk seluruh halaman, bukan
        // query per baris tabel (N+1 pada kontrak berisi ~20 task).
        $adjustmentCounts = app(TaskAdjustmentService::class)
            ->adjustmentCounts('transport', $tasks->pluck('id')->all());

        return view('admin.transports.show', compact(
            'contract',
            'tasks',
            'totalTagihan',
            'totalTripSelesai',
            'nextPayout',
            'totalDibayar',
            'sisaTagihan',
            'adjustmentCounts'
        ));
    }

    public function updateTask(Request $request, $taskId)
    {
        $task = DailyTransportTask::findOrFail($taskId);

        // Hari libur akademik: jangan sampai aksi admin menghapus penandanya.
        //
        // Dulu `reset_status` / `mark_absent` menulis apa adanya, sehingga
        // task pada tanggal libur berubah menjadi `pending` / `tidak_masuk`
        // padahal kalender masih menyatakan libur. Akibatnya driver bisa
        // mengklaimnya lagi. Untuk membatalkan libur, jalurnya adalah halaman
        // Kalender Akademik — bukan tombol per-task di sini.
        $calendar = app(\App\Services\AcademicCalendarService::class);

        if (($request->has('mark_absent') || $request->has('reset_status'))
            && $calendar->isHolidayDate($task->tanggal)) {
            return back()->withErrors([
                'error' => 'Tanggal ini tercatat libur akademik. Batalkan libur lewat halaman Kalender Akademik terlebih dahulu.',
            ]);
        }

        // Aksi: Admin menandai Siswa Tidak Masuk
        if ($request->has('mark_absent')) {
            if ($task->status_antar !== 'abaikan') {
                $task->status_antar = 'tidak_masuk';
            }
            if ($task->status_jemput !== 'abaikan') {
                $task->status_jemput = 'tidak_masuk';
            }
            $task->save();

            return back()->with('success', 'Jadwal dikunci! Siswa ditandai tidak masuk.');
        }

        // Aksi: Reset kembali ke Pending (Jika Admin salah klik)
        if ($request->has('reset_status')) {
            if ($task->status_antar !== 'abaikan') {
                $task->status_antar = 'pending';
            }
            if ($task->status_jemput !== 'abaikan') {
                $task->status_jemput = 'pending';
            }
            $task->save();

            return back()->with('success', 'Status jadwal berhasil di-reset.');
        }

        // Aksi: KOREKSI MANUAL ber-audit ---------------------------------
        // Dipakai untuk memperbaiki jadwal lampau yang tidak bisa disentuh
        // driver. Wajib alasan, ditolak bila sudah masuk pencairan, dan
        // setiap perubahan tercatat di task_adjustments.
        if ($request->has('adjust_leg')) {
            $request->validate([
                'adjust_leg' => ['required', 'in:status_antar,status_jemput'],
                'adjust_to' => ['required', 'string'],
                'adjust_reason' => ['required', 'string', 'min:5', 'max:500'],
            ], [
                'adjust_reason.required' => 'Alasan koreksi wajib diisi.',
                'adjust_reason.min' => 'Alasan koreksi minimal 5 karakter agar bisa dipertanggungjawabkan.',
            ]);

            try {
                $result = app(TaskAdjustmentService::class)->adjustTransportLeg(
                    $task,
                    $request->input('adjust_leg'),
                    $request->input('adjust_to'),
                    $request->input('adjust_reason'),
                    Auth::id()
                );
            } catch (\RuntimeException $e) {
                return back()->withErrors(['error' => $e->getMessage()]);
            }

            if (! $result['changed']) {
                return back()->with('success', 'Status sudah sama, tidak ada yang perlu diubah.');
            }

            $label = $request->input('adjust_leg') === 'status_antar' ? 'Antar' : 'Jemput';

            return back()->with('success', "Koreksi tersimpan: leg {$label} {$result['from']} → {$result['to']}. Tagihan kontrak diperbarui.");
        }

        return back();
    }

    public function destroy($id)
    {
        try {
            $contract = TransportContract::findOrFail($id);
            // Task harian otomatis terhapus karena onDelete('cascade') di migration
            $contract->delete();

            return back()->with('success', 'Kontrak jemputan beserta jadwalnya berhasil dihapus.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Gagal menghapus kontrak transport.']);
        }
    }

    public function markAsPaid(Request $request, $id)
    {
        // Pola sama dengan pencairan katering (CateringContractController::markAsPaid):
        // bukti transfer wajib, nominal dihitung server-side, riwayat per termin
        // tersimpan di transport_payments. Sebelumnya method ini hanya
        // "tandai lunas" tanpa bukti, nominal, atau jejak — berisiko saat sengketa.
        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'period_label' => ['required', 'string', 'max:100'],
        ]);

        $contract = TransportContract::with(['driver', 'tasks', 'payments'])->findOrFail($id);

        // 0. Guard: rekening driver wajib terisi sebelum pencairan
        if (empty($contract->driver->bank_name) || empty($contract->driver->bank_account)) {
            return back()->withErrors(['error' => 'Tidak dapat memproses pencairan. Driver belum melengkapi data rekening bank di profilnya.']);
        }

        // 1. Cegah duplikasi pencairan untuk termin yang sama
        if ($contract->payments()->where('period_label', $request->period_label)->exists()) {
            return back()->withErrors(['error' => "Gagal: Pencairan untuk {$request->period_label} sudah pernah diproses sebelumnya."]);
        }

        // 2. Nominal dihitung server-side dari LEG yang selesai dan belum tercakup
        //    pencairan sebelumnya — tidak bisa dimanipulasi dari client.
        //
        //    Sebelumnya di sini dipakai $tripSelesai->count(), yaitu JUMLAH TASK.
        //    Untuk layanan antar_jemput satu task berisi 2 leg, sehingga server
        //    mentransfer tepat setengah dari angka yang tampil di halaman, lalu
        //    pengecekan lunas memakai angka setengah itu juga dan kontrak langsung
        //    dinobatkan lunas padahal sisa kewajiban masih ada.
        //    Hitungan sekarang lewat TransportBilling (leg, bukan task) supaya
        //    halaman, export, dashboard driver, dan pencairan memakai angka yang sama.
        $tripSelesai = TransportBilling::unpaidTasks($contract);
        $breakdown = TransportBilling::unpaidBreakdown($contract);

        if ($tripSelesai->isEmpty() || $breakdown['total'] <= 0) {
            return back()->withErrors(['error' => 'Gagal: Tidak ada trip selesai yang belum dicairkan untuk termin ini.']);
        }

        $calculatedAmount = $breakdown['total'] * (float) $contract->tarif_per_jalan;

        if ($calculatedAmount <= 0) {
            return back()->withErrors(['error' => 'Gagal: Total pencairan untuk termin ini Rp 0.']);
        }

        DB::beginTransaction();

        try {
            // Disk privat: bukti transfer berisi gambar rekening — tidak boleh
            // diakses tanpa auth + cek kepemilikan lewat route payments.proof.
            $path = $request->file('payment_proof')->store('payments', 'local');

            // Jangan pernah menyimpan bukti yang gagal ditulis.
            //
            // Insiden 2026-11-06: direktori disk privat dimiliki root, PHP-FPM
            // jalan sebagai www-data, `store()` mengembalikan false, dan baris
            // pembayaran tersimpan dengan path '0'. Pencairan tercatat lunas
            // tanpa bukti yang bisa dibuka siapa pun.
            if (empty($path) || $path === '0') {
                DB::rollBack();

                return back()->withErrors(['error' => 'Gagal menyimpan bukti transfer ke penyimpanan. Pencairan DIBATALKAN — silakan coba lagi atau hubungi operator server.']);
            }

            $contract->payments()->create([
                'period_label' => $request->period_label,
                'task_ids' => $tripSelesai->pluck('id')->values()->all(),
                'amount' => $calculatedAmount,
                'payment_proof_path' => $path,
            ]);

            // Cek apakah seluruh kontrak sudah lunas — pakai definisi tagihan yang
            // sama dengan halaman (leg selesai x tarif), bukan jumlah task.
            $contract->load('tasks', 'payments');
            $contract->syncPaymentStatus();

            DB::commit();

            return back()->with('success', 'Pencairan untuk '.$request->period_label.' sebesar Rp '.number_format($calculatedAmount, 0, ',', '.').' berhasil dikonfirmasi.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Gagal menyimpan pencairan: '.$e->getMessage()]);
        }
    }

    /**
     * Export seluruh data kontrak transport ke file Excel (.xlsx)
     */
    /**
     * Lampirkan (ulang) bukti transfer pada pencairan yang sudah tercatat.
     *
     * Dibutuhkan karena baris lama bisa tersimpan tanpa file nyata — pernah
     * terjadi path berisi '0' akibat upload gagal yang tidak dilaporkan,
     * sehingga driver melihat pencairan tanpa bukti apa pun.
     */
    public function attachProof(Request $request, $paymentId)
    {
        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ]);

        $payment = TransportPayment::with('contract')->findOrFail($paymentId);

        $path = $request->file('payment_proof')->store('payments', 'local');

        if (empty($path) || $path === '0') {
            return back()->withErrors(['error' => 'Gagal menyimpan bukti transfer ke penyimpanan. Hubungi operator server.']);
        }

        // Hapus file lama hanya kalau benar-benar ada (jangan hapus path '0').
        if ($payment->hasProof()) {
            Storage::disk('local')->delete($payment->payment_proof_path);
        }

        $payment->update(['payment_proof_path' => $path]);

        return back()->with('success', 'Bukti transfer untuk '.$payment->period_label.' berhasil dilampirkan.');
    }

    public function exportAllXlsx()
    {
        $contracts = TransportContract::with(['driver.driver', 'student', 'tasks'])->orderBy('created_at', 'desc')->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Armada Jemputan');

        $sheet->setCellValue('A1', 'REKAP MASTER KONTRAK ARMADA JEMPUTAN SISWA');
        $sheet->setCellValue('A2', 'Koperasi Sekolah Kaffah - Tanggal Cetak: '.Carbon::now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB');
        $sheet->mergeCells('A1:N1');
        $sheet->mergeCells('A2:N2');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(13);

        $row = 4;
        $headers = [
            'No', 'Nama Siswa', 'Kelas', 'Driver Armada', 'Kontak Driver', 'Rekening Bank',
            'Layanan', 'Periode Mulai', 'Periode Selesai', 'Tarif/Jalan (Rp)',
            'Trip Antar', 'Trip Jemput', 'Total Trip', 'Total Tagihan (Rp)', 'Status Pembayaran',
        ];

        $sheet->fromArray([$headers], null, "A{$row}");

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']], // Emerald 600
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ];
        $sheet->getStyle("A{$row}:O{$row}")->applyFromArray($headerStyle);
        $sheet->getRowDimension($row)->setRowHeight(26);

        $no = 1;
        $totalAllTrip = 0;
        $totalAllTagihan = 0;

        foreach ($contracts as $contract) {
            $row++;
            // Export memakai hitungan yang sama dengan halaman & server.
            $breakdown = TransportBilling::breakdown($contract);
            $tripAntar = $breakdown['antar'];
            $tripJemput = $breakdown['jemput'];
            $totalTrip = $breakdown['total'];
            $tagihan = TransportBilling::amount($contract);

            $driverDetail = $contract->driver?->driver;
            $driverPhone = $driverDetail?->no_telepon ?? '-';
            $bankInfo = $contract->driver?->bank_name ? "{$contract->driver->bank_name} - {$contract->driver->bank_account} ({$contract->driver->bank_account_name})" : 'Belum diisi';
            $statusText = $contract->payment_status === 'lunas' ? 'LUNAS' : 'BELUM LUNAS';
            $layananText = str_replace('_', ' ', strtoupper($contract->tipe_layanan));

            $sheet->setCellValue("A{$row}", $no++);
            $sheet->setCellValue("B{$row}", $contract->student->nama_lengkap ?? '(Siswa)');
            $sheet->setCellValue("C{$row}", $contract->student->kelas ?? '-');
            $sheet->setCellValue("D{$row}", $contract->driver->name ?? '-');
            $sheet->setCellValue("E{$row}", $driverPhone);
            $sheet->setCellValue("F{$row}", $bankInfo);
            $sheet->setCellValue("G{$row}", $layananText);
            $sheet->setCellValue("H{$row}", Carbon::parse($contract->start_date)->format('d/m/Y'));
            $sheet->setCellValue("I{$row}", Carbon::parse($contract->end_date)->format('d/m/Y'));
            $sheet->setCellValue("J{$row}", $contract->tarif_per_jalan);
            $sheet->setCellValue("K{$row}", $tripAntar);
            $sheet->setCellValue("L{$row}", $tripJemput);
            $sheet->setCellValue("M{$row}", $totalTrip);
            $sheet->setCellValue("N{$row}", $tagihan);
            $sheet->setCellValue("O{$row}", $statusText);

            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H{$row}:I{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("K{$row}:M{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("O{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->getStyle("J{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("N{$row}")->getNumberFormat()->setFormatCode('#,##0');

            $totalAllTrip += $totalTrip;
            $totalAllTagihan += $tagihan;
        }

        // Baris Total Akumulasi
        $row++;
        $sheet->setCellValue("A{$row}", 'TOTAL KESELURUHAN');
        $sheet->mergeCells("A{$row}:L{$row}");
        $sheet->setCellValue("M{$row}", $totalAllTrip);
        $sheet->setCellValue("N{$row}", $totalAllTagihan);
        $sheet->setCellValue("O{$row}", '-');

        $sheet->getStyle("A{$row}:O{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("M{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("O{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("N{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("A{$row}:O{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6F4EA');

        // Border Tabel
        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D1D5DB'],
                ],
            ],
        ];
        $sheet->getStyle("A4:O{$row}")->applyFromArray($borderStyle);

        foreach (range('A', 'O') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Rekap_Master_Armada_Jemputan_'.date('Ymd_His').'.xlsx';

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
     * Export seluruh data kontrak transport ke file CSV (.csv)
     */
    public function exportAllCsv()
    {
        $contracts = TransportContract::with(['driver.driver', 'student', 'tasks'])->orderBy('created_at', 'desc')->get();
        $fileName = 'Rekap_Master_Armada_Jemputan_'.date('Ymd_His').'.csv';

        return new StreamedResponse(function () use ($contracts) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

            fputcsv($handle, ['REKAP MASTER SELURUH KONTRAK ARMADA JEMPUTAN']);
            fputcsv($handle, ['Koperasi Sekolah Kaffah - Tanggal: '.Carbon::now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB']);
            fputcsv($handle, []);

            fputcsv($handle, [
                'No', 'Nama Siswa', 'Kelas', 'Driver Armada', 'Kontak HP Driver',
                'Rekening Bank', 'Layanan', 'Periode Mulai', 'Periode Selesai', 'Tarif Dasar (Rp)',
                'Trip Antar', 'Trip Jemput', 'Total Trip Selesai', 'Total Tagihan (Rp)', 'Status Pembayaran',
            ]);

            $no = 1;
            $totalAllTrip = 0;
            $totalAllTagihan = 0;

            foreach ($contracts as $contract) {
                // Export memakai hitungan yang sama dengan halaman & server.
                $breakdown = TransportBilling::breakdown($contract);
                $tripAntar = $breakdown['antar'];
                $tripJemput = $breakdown['jemput'];
                $totalTrip = $breakdown['total'];
                $tagihan = TransportBilling::amount($contract);

                $driverDetail = $contract->driver?->driver;
                $driverPhone = $driverDetail?->no_telepon ?? '-';
                $bankInfo = $contract->driver?->bank_name ? "{$contract->driver->bank_name} - {$contract->driver->bank_account} ({$contract->driver->bank_account_name})" : 'Belum diisi';
                $statusText = $contract->payment_status === 'lunas' ? 'LUNAS' : 'BELUM LUNAS';
                $layananText = str_replace('_', ' ', strtoupper($contract->tipe_layanan));

                fputcsv($handle, [
                    $no++,
                    $contract->student->nama_lengkap ?? '(Siswa)',
                    $contract->student->kelas ?? '-',
                    $contract->driver->name ?? '-',
                    $driverPhone,
                    $bankInfo,
                    $layananText,
                    Carbon::parse($contract->start_date)->format('d/m/Y'),
                    Carbon::parse($contract->end_date)->format('d/m/Y'),
                    $contract->tarif_per_jalan,
                    $tripAntar,
                    $tripJemput,
                    $totalTrip,
                    $tagihan,
                    $statusText,
                ]);

                $totalAllTrip += $totalTrip;
                $totalAllTagihan += $tagihan;
            }

            fputcsv($handle, []);
            fputcsv($handle, ['TOTAL KESELURUHAN', '', '', '', '', '', '', '', '', '', '', '', $totalAllTrip, $totalAllTagihan, '']);
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Export rincian 1 kontrak transport ke Excel (.xlsx)
     */
    public function exportXlsx($id)
    {
        $contract = TransportContract::with(['driver.driver', 'student', 'tasks' => fn ($q) => $q->orderBy('tanggal', 'asc')])->findOrFail($id);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rincian Kontrak Jemputan');

        $sheet->setCellValue('A1', 'RINCIAN KONTRAK ARMADA JEMPUTAN SISWA');
        $sheet->setCellValue('A2', 'Koperasi Sekolah Kaffah');
        $sheet->mergeCells('A1:F1');
        $sheet->mergeCells('A2:F2');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(14);

        $driverDetail = $contract->driver?->driver;
        $rekeningText = $contract->driver?->bank_name ? "{$contract->driver->bank_name} - {$contract->driver->bank_account} a.n. {$contract->driver->bank_account_name}" : 'Belum dilengkapi';

        $sheet->setCellValue('A4', 'Nama Siswa:');
        $sheet->setCellValue('B4', $contract->student->nama_lengkap ?? '(Siswa)');
        $sheet->setCellValue('A5', 'Driver Armada:');
        $sheet->setCellValue('B5', $contract->driver->name ?? '-');
        $sheet->setCellValue('A6', 'Kontak Driver:');
        $sheet->setCellValue('B6', $driverDetail?->no_telepon ?? '-');
        $sheet->setCellValue('A7', 'Rekening Bank:');
        $sheet->setCellValue('B7', $rekeningText);
        $sheet->setCellValue('A8', 'Layanan:');
        $sheet->setCellValue('B8', str_replace('_', ' ', strtoupper($contract->tipe_layanan)));
        $sheet->setCellValue('A9', 'Periode:');
        $sheet->setCellValue('B9', Carbon::parse($contract->start_date)->format('d/m/Y').' - '.Carbon::parse($contract->end_date)->format('d/m/Y'));
        $sheet->setCellValue('A10', 'Tarif Dasar/Jalan:');
        $sheet->setCellValue('B10', 'Rp '.number_format($contract->tarif_per_jalan, 0, ',', '.'));
        $sheet->setCellValue('A11', 'Status Pembayaran:');
        $sheet->setCellValue('B11', $contract->payment_status === 'lunas' ? 'LUNAS' : 'BELUM LUNAS');
        $sheet->getStyle('A4:A11')->getFont()->setBold(true);

        $row = 13;
        $headers = ['No', 'Tanggal', 'Hari', 'Status Antar (Pagi)', 'Status Jemput (Siang)', 'Subtotal (Rp)'];
        $sheet->fromArray([$headers], null, "A{$row}");

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ];
        $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($headerStyle);
        $sheet->getRowDimension($row)->setRowHeight(24);

        $no = 1;
        $totalTrip = 0;
        $totalBiaya = 0;

        foreach ($contract->tasks as $task) {
            $row++;
            $carbonDate = Carbon::parse($task->tanggal);
            $subTrip = ($task->status_antar === 'selesai' ? 1 : 0) + ($task->status_jemput === 'selesai' ? 1 : 0);
            $subTotal = $subTrip * $contract->tarif_per_jalan;

            $sheet->setCellValue("A{$row}", $no++);
            $sheet->setCellValue("B{$row}", $carbonDate->format('d/m/Y'));
            $sheet->setCellValue("C{$row}", $carbonDate->translatedFormat('l'));
            $sheet->setCellValue("D{$row}", strtoupper(str_replace('_', ' ', $task->status_antar)));
            $sheet->setCellValue("E{$row}", strtoupper(str_replace('_', ' ', $task->status_jemput)));
            $sheet->setCellValue("F{$row}", $subTotal);

            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}:C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$row}:E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('#,##0');

            $totalTrip += $subTrip;
            $totalBiaya += $subTotal;
        }

        $row++;
        $sheet->setCellValue("A{$row}", "TOTAL PENDAPATAN ({$totalTrip}x Trip Selesai)");
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("F{$row}", $totalBiaya);
        $sheet->getStyle("A{$row}:F{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("A{$row}:F{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6F4EA');

        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D1D5DB'],
                ],
            ],
        ];
        $sheet->getStyle("A13:F{$row}")->applyFromArray($borderStyle);

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Rincian_Kontrak_Transport_'.date('Ymd_His').'.xlsx';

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
     * Export rincian 1 kontrak transport ke CSV (.csv)
     */
    public function exportCsv($id)
    {
        $contract = TransportContract::with(['driver.driver', 'student', 'tasks' => fn ($q) => $q->orderBy('tanggal', 'asc')])->findOrFail($id);
        $fileName = 'Rincian_Kontrak_Transport_'.date('Ymd_His').'.csv';

        return new StreamedResponse(function () use ($contract) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

            fputcsv($handle, ['RINCIAN KONTRAK ARMADA JEMPUTAN SISWA']);
            fputcsv($handle, ['Koperasi Sekolah Kaffah']);
            fputcsv($handle, []);

            fputcsv($handle, ['Nama Siswa', $contract->student->nama_lengkap ?? '(Siswa)']);
            fputcsv($handle, ['Driver Armada', $contract->driver->name ?? '-']);
            fputcsv($handle, ['Layanan', str_replace('_', ' ', strtoupper($contract->tipe_layanan))]);
            fputcsv($handle, ['Tarif/Jalan', $contract->tarif_per_jalan]);
            fputcsv($handle, ['Status Pembayaran', $contract->payment_status === 'lunas' ? 'LUNAS' : 'BELUM LUNAS']);
            fputcsv($handle, []);

            fputcsv($handle, ['No', 'Tanggal', 'Hari', 'Status Antar', 'Status Jemput', 'Subtotal (Rp)']);

            $no = 1;
            $totalTrip = 0;
            $totalBiaya = 0;

            foreach ($contract->tasks as $task) {
                $subTrip = ($task->status_antar === 'selesai' ? 1 : 0) + ($task->status_jemput === 'selesai' ? 1 : 0);
                $subTotal = $subTrip * $contract->tarif_per_jalan;

                fputcsv($handle, [
                    $no++,
                    Carbon::parse($task->tanggal)->format('d/m/Y'),
                    Carbon::parse($task->tanggal)->translatedFormat('l'),
                    strtoupper(str_replace('_', ' ', $task->status_antar)),
                    strtoupper(str_replace('_', ' ', $task->status_jemput)),
                    $subTotal,
                ]);

                $totalTrip += $subTrip;
                $totalBiaya += $subTotal;
            }

            fputcsv($handle, []);
            fputcsv($handle, ['TOTAL PENDAPATAN', "{$totalTrip}x Trip Selesai", '', '', '', $totalBiaya]);
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
