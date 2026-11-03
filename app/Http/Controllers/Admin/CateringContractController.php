<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicCalendar;
use App\Models\CateringContract;
use App\Models\DailyCateringTask;
use App\Models\ContractPayment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CateringContractController extends Controller
{
    public function index()
    {
        $contracts = CateringContract::with(['vendor', 'tasks', 'payments'])->orderBy('created_at', 'desc')->get();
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
            $contract = CateringContract::create([
                'vendor_id' => $request->vendor_id,
                'judul_kontrak' => $request->judul_kontrak,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'porsi_dasar' => $request->porsi_dasar,
                'harga_per_porsi' => $request->harga_per_porsi,
                'is_active' => true,
            ]);

            $holidays = AcademicCalendar::where('tanggal', '>=', $request->start_date)
                ->where('tanggal', '<=', $request->end_date)
                ->get()
                ->map(fn($libur) => \Carbon\Carbon::parse($libur->tanggal)->format('Y-m-d'))
                ->toArray();

            $currentDate = \Carbon\Carbon::parse($request->start_date);
            $endDate = \Carbon\Carbon::parse($request->end_date);
            $generatedTasksCount = 0;

            while ($currentDate->lte($endDate)) {
                if (in_array($currentDate->dayOfWeek, [1, 2, 3, 4])) {
                    $dateString = $currentDate->format('Y-m-d');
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
        $contract = CateringContract::with(['vendor', 'payments', 'tasks' => function($query) {
            $query->orderBy('tanggal', 'asc');
        }])->findOrFail($id);

        $totalTagihan = 0;
        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');

        foreach ($contract->tasks as $task) {
            if ($task->tanggal->format('Y-m-d') < $today && $task->status !== 'selesai') {
                $task->update(['status' => 'selesai']);
                $task->status = 'selesai'; 
            }
            $totalTagihan += ($task->porsi_final * $contract->harga_per_porsi);
        }

        // Kalkulasi Pembayaran Cicilan
        $totalDibayar = $contract->payments->sum('amount');
        $sisaTagihan = $totalTagihan - $totalDibayar;
        
        // Auto update status kontrak jadi lunas jika sisa tagihan <= 0
        if ($sisaTagihan <= 0 && $contract->payment_status !== 'lunas') {
            $contract->update(['payment_status' => 'lunas']);
        }

        return view('admin.contracts.show', compact('contract', 'totalTagihan', 'totalDibayar', 'sisaTagihan', 'today'));
    }

    public function updateTask(Request $request, $taskId)
    {
        $request->validate(['porsi_final' => ['required', 'integer', 'min:0']]);

        $task = DailyCateringTask::findOrFail($taskId);
        
        $taskDateStr = \Carbon\Carbon::parse($task->tanggal)->format('Y-m-d');
        $todayStr = \Carbon\Carbon::now('Asia/Jakarta')->format('Y-m-d');
        $nowTime = \Carbon\Carbon::now('Asia/Jakarta')->format('H:i');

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
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        $task = DailyCateringTask::findOrFail($taskId);
        $task->update([
            'status_menu' => $request->status_menu,
            'catatan_admin' => $request->status_menu === 'revisi' ? $request->catatan_admin : null,
            'status' => $request->status_menu === 'disetujui' ? 'siap_dikirim' : 'pending' 
        ]);

        $pesan = $request->status_menu === 'disetujui' ? 'Menu disetujui.' : 'Catatan revisi dikirim ke Vendor.';
        return back()->with('success', $pesan);
    }

    // UPDATE: Fungsi ini sekarang menyimpan ke tabel cicilan per minggu
    public function markAsPaid(Request $request, $id)
    {
        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'week_label' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $contract = CateringContract::findOrFail($id);

        if ($request->hasFile('payment_proof')) {
            $path = $request->file('payment_proof')->store('payments', 'public');

            $contract->payments()->create([
                'week_label' => $request->week_label,
                'amount' => $request->amount,
                'payment_proof_path' => $path,
            ]);

            return back()->with('success', 'Pembayaran untuk ' . $request->week_label . ' berhasil dikonfirmasi.');
        }

        return back()->withErrors(['error' => 'File bukti transfer gagal diunggah.']);
    }

    public function destroy($id)
    {
        try {
            $contract = CateringContract::findOrFail($id);
            DailyCateringTask::where('catering_contract_id', $contract->id)->delete();
            
            // Hapus file gambar cicilan
            foreach($contract->payments as $payment) {
                Storage::disk('public')->delete($payment->payment_proof_path);
            }
            $contract->payments()->delete();
            
            $contract->delete();
            return back()->with('success', 'Kontrak beserta seluruh jadwalnya berhasil dihapus.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Gagal menghapus kontrak: ' . $e->getMessage()]);
        }
    }
}