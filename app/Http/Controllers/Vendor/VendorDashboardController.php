<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\CateringContract;
use App\Models\ContractPayment;
use App\Models\DailyCateringTask;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class VendorDashboardController extends Controller
{
    public function index()
    {
        $vendorId = Auth::id();
        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');

        // Kontrak kerjasama katering milik vendor ini
        $contracts = CateringContract::where('vendor_id', $vendorId)
            ->with(['tasks', 'payments'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Finansial Kontrak Vendor
        $totalTagihan = 0;
        $totalSudahDicairkan = 0;
        $totalPorsi = 0;

        foreach ($contracts as $contract) {
            $tagihan = $contract->tasks->sum(fn ($t) => $t->porsi_final * $contract->harga_per_porsi);
            $dibayar = $contract->payments->sum('amount');
            $totalTagihan += $tagihan;
            $totalSudahDicairkan += $dibayar;
            $totalPorsi += $contract->tasks->sum('porsi_final');
        }

        $totalBelumDicairkan = max(0, $totalTagihan - $totalSudahDicairkan);

        // Tugas Katering Hari Ini
        $todayTask = DailyCateringTask::where('tanggal', $today)
            ->whereHas('contract', fn ($q) => $q->where('vendor_id', $vendorId))
            ->with('contract')
            ->first();

        // Riwayat Pencairan Termin Masuk (Kamis)
        $recentPayments = ContractPayment::whereHas('contract', fn ($q) => $q->where('vendor_id', $vendorId))
            ->with('contract')
            ->latest('created_at')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'contracts',
            'totalTagihan',
            'totalSudahDicairkan',
            'totalBelumDicairkan',
            'totalPorsi',
            'todayTask',
            'recentPayments',
            'today'
        ));
    }
}
