<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\DailyTransportTask;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class TransportDashboardController extends Controller
{
    public function index()
    {
        // Set zona waktu dan ambil tanggal hari ini
        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');
        $driverId = Auth::id();

        // Tarik tugas hari ini khusus untuk driver yang sedang login
        $tasks = DailyTransportTask::where('tanggal', $today)
            ->whereHas('contract', function($q) use ($driverId) {
                $q->where('driver_id', $driverId)->where('is_active', true);
            })
            ->with(['contract.student'])
            ->get();

        return view('driver.dashboard', compact('tasks', 'today'));
    }

    public function updateStatus(Request $request, $taskId)
    {
        $task = DailyTransportTask::findOrFail($taskId);
        
        // Proteksi: Pastikan tugas ini benar-benar milik driver yang login
        if ($task->contract->driver_id !== Auth::id()) {
            abort(403, 'Unauthorized Access');
        }

        // Update status sesuai tombol yang ditekan (Antar atau Jemput)
        if ($request->has('status_antar')) {
            $task->update(['status_antar' => $request->status_antar]);
        }
        
        if ($request->has('status_jemput')) {
            $task->update(['status_jemput' => $request->status_jemput]);
        }

        return back()->with('success', 'Status perjalanan berhasil diperbarui!');
    }
}