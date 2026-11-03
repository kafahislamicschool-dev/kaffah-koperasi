<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransportContract;
use App\Models\DailyTransportTask;
use App\Models\User;
use App\Models\Student;
use App\Models\AcademicCalendar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransportContractController extends Controller
{
    public function index()
    {
        // Ambil data kontrak transport, urutkan dari yang terbaru
        $contracts = TransportContract::with(['driver', 'student', 'tasks'])->orderBy('created_at', 'desc')->get();
        
        // Ambil daftar driver
        $drivers = User::where('role', 'driver')->get();
        
        try {
            // Ambil data siswa aktif dari DB lokal
            $students = Student::where('status', 'active')->orderBy('name', 'asc')->get();
        } catch (\Exception $e) {
            // Fallback: Data Dummy jika tabel students lokal kosong/error
            $students = collect([
                (object) ['id' => 1, 'nis' => '1001', 'name' => 'Siswa Dummy 1 (Testing)'],
                (object) ['id' => 2, 'nis' => '1002', 'name' => 'Siswa Dummy 2 (Testing)'],
            ]);
        }

        return view('admin.transports.index', compact('contracts', 'drivers', 'students'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'driver_id' => ['required', 'exists:users,id'],
            'student_id' => ['required'], // Validasi manual tanpa exists karena beda database
            'tipe_layanan' => ['required', 'in:antar_saja,jemput_saja,antar_jemput'],
            'tarif_per_jalan' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'maps_link' => ['nullable', 'string', 'max:500'],
            'no_wa_ortu' => ['nullable', 'string', 'max:20'],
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
                'payment_status' => 'belum_lunas'
            ]);

            // 2. Ambil hari libur dari Kalender Akademik
            $holidays = AcademicCalendar::where('tanggal', '>=', $request->start_date)
                ->where('tanggal', '<=', $request->end_date)
                ->pluck('tanggal')
                ->map(fn($date) => Carbon::parse($date)->format('Y-m-d'))
                ->toArray();

            // 3. Tentukan status awal berdasarkan tipe layanan
            $statusAntar = in_array($request->tipe_layanan, ['antar_saja', 'antar_jemput']) ? 'pending' : 'abaikan';
            $statusJemput = in_array($request->tipe_layanan, ['jemput_saja', 'antar_jemput']) ? 'pending' : 'abaikan';

            // 4. Generate Jadwal Harian
            $currentDate = Carbon::parse($request->start_date);
            $endDate = Carbon::parse($request->end_date);
            $generatedTasksCount = 0;

            while ($currentDate->lte($endDate)) {
                // Asumsi jadwal sekolah adalah Senin - Jumat (isWeekday)
                // Jika hanya sampai Kamis, ganti isWeekday() dengan in_array($currentDate->dayOfWeek, [1,2,3,4])
                if ($currentDate->isWeekday()) {
                    $dateString = $currentDate->format('Y-m-d');
                    
                    // Lewati jika tanggal tersebut ada di daftar libur kalender akademik
                    if (!in_array($dateString, $holidays)) {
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
            return back()->withErrors(['error' => 'Gagal generate jadwal transport: ' . $e->getMessage()]);
        }
    }

    public function show($id)
    {
        $contract = TransportContract::with(['driver', 'student'])->findOrFail($id);
        
        $tasks = DailyTransportTask::where('transport_contract_id', $id)
            ->orderBy('tanggal', 'asc')
            ->get();

        // Kalkulasi Total Tagihan/Gaji Driver berdasarkan rute yang benar-benar 'selesai'
        $totalTripSelesai = 0;
        foreach ($tasks as $task) {
            if ($task->status_antar === 'selesai') $totalTripSelesai++;
            if ($task->status_jemput === 'selesai') $totalTripSelesai++;
        }
        
        $totalTagihan = $totalTripSelesai * $contract->tarif_per_jalan;

        return view('admin.transports.show', compact('contract', 'tasks', 'totalTagihan', 'totalTripSelesai'));
    }

    public function updateTask(Request $request, $taskId)
    {
        $task = DailyTransportTask::findOrFail($taskId);
        
        // Aksi: Admin menandai Siswa Tidak Masuk
        if ($request->has('mark_absent')) {
            if ($task->status_antar !== 'abaikan') $task->status_antar = 'tidak_masuk';
            if ($task->status_jemput !== 'abaikan') $task->status_jemput = 'tidak_masuk';
            $task->save();
            return back()->with('success', 'Jadwal dikunci! Siswa ditandai tidak masuk.');
        }

        // Aksi: Reset kembali ke Pending (Jika Admin salah klik)
        if ($request->has('reset_status')) {
            if ($task->status_antar !== 'abaikan') $task->status_antar = 'pending';
            if ($task->status_jemput !== 'abaikan') $task->status_jemput = 'pending';
            $task->save();
            return back()->with('success', 'Status jadwal berhasil di-reset.');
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

    public function markAsPaid($id)
    {
        $contract = TransportContract::findOrFail($id);
        $contract->update(['payment_status' => 'lunas']);
        return back()->with('success', 'Mantap! Gaji driver untuk kontrak ini berhasil ditandai Lunas.');
    }
}