<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\DailyTransportTask;
use App\Models\TransportContract;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TransportDashboardController extends Controller
{
    public function index()
    {
        // Set zona waktu dan ambil tanggal hari ini
        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');
        $driverId = Auth::id();

        // Tarik tugas hari ini khusus untuk driver yang sedang login
        $tasks = DailyTransportTask::where('tanggal', $today)
            ->whereHas('contract', function ($q) use ($driverId) {
                $q->where('driver_id', $driverId)->where('is_active', true);
            })
            ->with(['contract.student'])
            ->get();

        // Ringkasan Finansial Driver
        $allContracts = TransportContract::where('driver_id', $driverId)
            ->with(['student', 'tasks'])
            ->get();

        $totalSudahDicairkan = 0;
        $totalBelumDicairkan = 0;
        $totalTripSelesai = 0;

        foreach ($allContracts as $contract) {
            $antarSelesai = $contract->tasks->where('status_antar', 'selesai')->count();
            $jemputSelesai = $contract->tasks->where('status_jemput', 'selesai')->count();
            $trips = $antarSelesai + $jemputSelesai;
            $totalTripSelesai += $trips;

            $pendapatanKontrak = $trips * $contract->tarif_per_jalan;

            if ($contract->payment_status === 'lunas') {
                $totalSudahDicairkan += $pendapatanKontrak;
            } else {
                $totalBelumDicairkan += $pendapatanKontrak;
            }
        }

        $driverProfile = Auth::user()->driver;
        $isProfileComplete = ! empty(Auth::user()->bank_name)
            && ! empty(Auth::user()->bank_account)
            && ! empty($driverProfile?->no_telepon);

        return view('driver.dashboard', compact(
            'tasks',
            'allContracts',
            'today',
            'isProfileComplete',
            'totalSudahDicairkan',
            'totalBelumDicairkan',
            'totalTripSelesai'
        ));
    }

    public function updateStatus(Request $request, $taskId)
    {
        $task = DailyTransportTask::findOrFail($taskId);

        // Proteksi: Pastikan tugas ini benar-benar milik driver yang login
        if ($task->contract->driver_id !== Auth::id()) {
            abort(403, 'Unauthorized Access');
        }

        // Proteksi: Jika admin sudah mengunci (tidak_masuk), driver tidak bisa override
        if ($task->status_antar === 'tidak_masuk' || $task->status_jemput === 'tidak_masuk') {
            return back()->withErrors(['error' => 'Jadwal ini telah dikunci oleh Admin karena siswa tidak masuk.']);
        }

        // Nilai yang valid untuk diupdate oleh driver
        $allowedStatusValues = ['selesai'];

        if ($request->has('status_antar')) {
            if (! in_array($request->status_antar, $allowedStatusValues)) {
                abort(422, 'Nilai status tidak valid.');
            }
            // Hanya update jika status saat ini masih pending (cegah double-click)
            if ($task->status_antar === 'pending') {
                $task->update(['status_antar' => 'selesai']);
            }
        }

        if ($request->has('status_jemput')) {
            if (! in_array($request->status_jemput, $allowedStatusValues)) {
                abort(422, 'Nilai status tidak valid.');
            }
            // Hanya update jika status saat ini masih pending (cegah double-click)
            if ($task->status_jemput === 'pending') {
                $task->update(['status_jemput' => 'selesai']);
            }
        }

        return back()->with('success', 'Status perjalanan berhasil diperbarui!');
    }
}
