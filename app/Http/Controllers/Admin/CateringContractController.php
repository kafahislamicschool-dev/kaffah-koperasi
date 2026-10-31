<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicCalendar;
use App\Models\CateringContract;
use App\Models\DailyCateringTask;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CateringContractController extends Controller
{
    public function index()
    {
        // Ambil data kontrak beserta nama vendornya
        $contracts = CateringContract::with('vendor')->orderBy('created_at', 'desc')->get();
        
        // Ambil daftar user yang memiliki role 'vendor' untuk pilihan di form Create
        $vendors = User::where('role', 'vendor')->get();

        return view('admin.contracts.index', compact('contracts', 'vendors'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'vendor_id' => ['required', 'exists:users,id'],
            'judul_kontrak' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'porsi_dasar' => ['required', 'integer', 'min:1'],
            'harga_per_porsi' => ['required', 'numeric', 'min:0'],
        ]);

        DB::beginTransaction();

        try {
            // 1. Buat Induk Kontrak
            $contract = CateringContract::create([
                'vendor_id' => $request->vendor_id,
                'judul_kontrak' => $request->judul_kontrak,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'porsi_dasar' => $request->porsi_dasar,
                'harga_per_porsi' => $request->harga_per_porsi,
                'is_active' => true,
            ]);

            // 2. Tarik Data Hari Libur dengan format Y-m-d yang dipastikan presisi 100%
            $holidays = AcademicCalendar::where('tanggal', '>=', $request->start_date)
                ->where('tanggal', '<=', $request->end_date)
                ->get()
                ->map(function ($libur) {
                    // Paksa format menjadi Y-m-d murni tanpa embel-embel jam
                    return \Carbon\Carbon::parse($libur->tanggal)->format('Y-m-d');
                })
                ->toArray();

            // 3. Proses Looping Auto-Generate Task Harian
            $currentDate = \Carbon\Carbon::parse($request->start_date);
            $endDate = \Carbon\Carbon::parse($request->end_date);
            
            $generatedTasksCount = 0;

            while ($currentDate->lte($endDate)) {
                // Cek apakah hari Senin (1), Selasa (2), Rabu (3), atau Kamis (4)
                if (in_array($currentDate->dayOfWeek, [1, 2, 3, 4])) {
                    
                    $dateString = $currentDate->format('Y-m-d');
                    
                    // Cek apakah tanggal tersebut TIDAK ADA di array hari libur
                    if (!in_array($dateString, $holidays)) {
                        
                        DailyCateringTask::create([
                            'catering_contract_id' => $contract->id,
                            'tanggal' => $dateString,
                            'porsi_final' => $request->porsi_dasar,
                            'status' => 'pending',
                        ]);
                        
                        $generatedTasksCount++;
                    }
                }
                $currentDate->addDay();
            }

            DB::commit();

            return redirect()->route('admin.contracts.index')
                ->with('success', "Kontrak berhasil dibuat! Sistem otomatis membuat {$generatedTasksCount} jadwal pengiriman.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Terjadi kesalahan saat generate jadwal: ' . $e->getMessage()]);
        }
    }

    public function show($id)
    {
        $contract = CateringContract::with(['vendor', 'tasks' => function($query) {
            $query->orderBy('tanggal', 'asc');
        }])->findOrFail($id);

        $totalTagihan = 0;
        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d'); // Use current time context

        foreach ($contract->tasks as $task) {
            // Auto-complete logic: if the task date is in the past, update its status
            if ($task->tanggal->format('Y-m-d') < $today && $task->status !== 'selesai') {
                $task->update(['status' => 'selesai']);
                $task->status = 'selesai'; // Update the object property for the view
            }
            $totalTagihan += ($task->porsi_final * $contract->harga_per_porsi);
        }

        return view('admin.contracts.show', compact('contract', 'totalTagihan', 'today'));
    }

    public function updateTask(Request $request, $taskId)
    {
        $request->validate([
            'porsi_final' => ['required', 'integer', 'min:0']
        ]);

        $task = DailyCateringTask::findOrFail($taskId);
        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');

        // Prevent editing if the task date is in the past
        if ($task->tanggal->format('Y-m-d') < $today) {
             return back()->withErrors(['error' => 'Tidak dapat mengubah porsi untuk hari yang sudah lewat.']);
        }

        $task->update([
            'porsi_final' => $request->porsi_final
        ]);

        return back()->with('success', 'Porsi harian berhasil disesuaikan. Tagihan telah dikalkulasi ulang.');
    }
}