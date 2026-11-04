<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicCalendar;
use App\Models\CateringContract;
use App\Models\ContractPayment;
use App\Models\DailyCateringTask;
use App\Models\DailyTransportTask;
use App\Models\Student;
use App\Models\TransportContract;
use App\Models\User;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');
        $todayCarbon = Carbon::today('Asia/Jakarta');

        // Status Kalender Akademik Hari Ini
        $calendarToday = AcademicCalendar::where('tanggal', $today)->first();

        // 1. FINANSIAL KATERING
        $cateringContracts = CateringContract::with(['vendor.vendor', 'tasks', 'payments'])->get();
        $totalCateringTagihan = 0;
        $totalCateringDibayar = 0;

        foreach ($cateringContracts as $contract) {
            $tagihan = $contract->tasks->sum(fn ($t) => $t->porsi_final * $contract->harga_per_porsi);
            $dibayar = $contract->payments->sum('amount');
            $totalCateringTagihan += $tagihan;
            $totalCateringDibayar += $dibayar;
        }
        $totalCateringSisa = max(0, $totalCateringTagihan - $totalCateringDibayar);

        // 2. FINANSIAL ARMADA JEMPUTAN
        $transportContracts = TransportContract::with(['driver.driver', 'student', 'tasks'])->get();
        $totalTransportTagihan = 0;
        $totalTransportDibayar = 0;
        $totalTransportSisa = 0;

        foreach ($transportContracts as $tc) {
            $tripAntar = $tc->tasks ? $tc->tasks->where('status_antar', 'selesai')->count() : 0;
            $tripJemput = $tc->tasks ? $tc->tasks->where('status_jemput', 'selesai')->count() : 0;
            $trips = $tripAntar + $tripJemput;
            $tagihan = $trips * $tc->tarif_per_jalan;

            $totalTransportTagihan += $tagihan;
            if ($tc->payment_status === 'lunas') {
                $totalTransportDibayar += $tagihan;
            } else {
                $totalTransportSisa += $tagihan;
            }
        }

        // 3. FINANSIAL GABUNGAN
        $grandTotalTagihan = $totalCateringTagihan + $totalTransportTagihan;
        $grandTotalDibayar = $totalCateringDibayar + $totalTransportDibayar;
        $grandTotalSisa = $totalCateringSisa + $totalTransportSisa;
        $rasioPelunasan = $grandTotalTagihan > 0 ? round(($grandTotalDibayar / $grandTotalTagihan) * 100) : 0;

        // 4. STATISTIK MITRA & SISWA
        $totalVendors = User::where('role', 'vendor')->count();
        $activeCateringContractsCount = $cateringContracts->where('is_active', true)->count();
        $totalDrivers = User::where('role', 'driver')->count();
        $activeTransportContractsCount = $transportContracts->where('is_active', true)->count();
        $totalStudents = Student::count();

        // 5. OPERASIONAL HARI INI
        $todayCateringTasks = DailyCateringTask::where('tanggal', $today)->with('contract.vendor')->get();
        $todayCateringPorsi = $todayCateringTasks->sum('porsi_final');
        $todayCateringReady = $todayCateringTasks->filter(fn ($t) => $t->status === 'siap_dikirim' || $t->status_menu === 'disetujui')->count();
        $todayCateringPending = $todayCateringTasks->filter(fn ($t) => $t->status_menu === 'menunggu_review' || ($t->status === 'pending' && ! empty($t->menu_1)))->count();
        $todayCateringDraft = $todayCateringTasks->filter(fn ($t) => empty($t->menu_1) && $t->status_menu === 'belum_input')->count();

        $todayTransportTasks = DailyTransportTask::where('tanggal', $today)->with(['contract.driver', 'contract.student'])->get();
        $todayAntarSelesai = $todayTransportTasks->where('status_antar', 'selesai')->count();
        $todayAntarPending = $todayTransportTasks->where('status_antar', 'pending')->count();
        $todayAntarTidakMasuk = $todayTransportTasks->where('status_antar', 'tidak_masuk')->count();

        $todayJemputSelesai = $todayTransportTasks->where('status_jemput', 'selesai')->count();
        $todayJemputPending = $todayTransportTasks->where('status_jemput', 'pending')->count();
        $todayJemputTidakMasuk = $todayTransportTasks->where('status_jemput', 'tidak_masuk')->count();

        // 6. TREN MINGGUAN (Senin - Jumat) UNTUK CHART
        $weeklyLabels = [];
        $weeklyCateringData = [];
        $weeklyTransportData = [];
        $dayCursor = $todayCarbon->copy()->startOfWeek(Carbon::MONDAY);

        for ($i = 0; $i < 5; $i++) {
            $dStr = $dayCursor->format('Y-m-d');
            $weeklyLabels[] = $dayCursor->translatedFormat('D, d M');

            // Porsi Katering (Senin-Kamis biasanya ada porsi)
            $porsi = (int) DailyCateringTask::where('tanggal', $dStr)->sum('porsi_final');
            $weeklyCateringData[] = $porsi;

            // Trip Jemputan Selesai (Senin-Jumat)
            $tasksOnDay = DailyTransportTask::where('tanggal', $dStr)->get();
            $trips = $tasksOnDay->where('status_antar', 'selesai')->count() + $tasksOnDay->where('status_jemput', 'selesai')->count();
            $weeklyTransportData[] = $trips;

            $dayCursor->addDay();
        }

        // 7. RIWAYAT TRANSAKSI TERAKHIR
        $recentPayments = ContractPayment::with(['contract.vendor'])
            ->latest('created_at')
            ->take(5)
            ->get();

        $recentTransportContracts = TransportContract::with(['driver', 'student'])
            ->latest('created_at')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'today',
            'todayCarbon',
            'calendarToday',
            'totalCateringTagihan',
            'totalCateringDibayar',
            'totalCateringSisa',
            'totalTransportTagihan',
            'totalTransportDibayar',
            'totalTransportSisa',
            'grandTotalTagihan',
            'grandTotalDibayar',
            'grandTotalSisa',
            'rasioPelunasan',
            'totalVendors',
            'activeCateringContractsCount',
            'totalDrivers',
            'activeTransportContractsCount',
            'totalStudents',
            'todayCateringTasks',
            'todayCateringPorsi',
            'todayCateringReady',
            'todayCateringPending',
            'todayCateringDraft',
            'todayTransportTasks',
            'todayAntarSelesai',
            'todayAntarPending',
            'todayAntarTidakMasuk',
            'todayJemputSelesai',
            'todayJemputPending',
            'todayJemputTidakMasuk',
            'weeklyLabels',
            'weeklyCateringData',
            'weeklyTransportData',
            'recentPayments',
            'recentTransportContracts'
        ));
    }
}
