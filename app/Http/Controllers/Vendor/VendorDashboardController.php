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
            // Satu pintu dengan halaman admin (App\Support\CateringBilling):
            // task hari libur tidak ditagihkan, jadi vendor melihat angka yang
            // sama dengan yang dipakai admin saat mencairkan.
            $tagihan = \App\Support\CateringBilling::amount($contract);
            $dibayar = \App\Support\CateringBilling::paidAmount($contract);
            $totalTagihan += $tagihan;
            $totalSudahDicairkan += $dibayar;
            $totalPorsi += \App\Support\CateringBilling::portions($contract);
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
