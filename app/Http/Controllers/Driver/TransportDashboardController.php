<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\AcademicCalendar;
use App\Models\DailyTransportTask;
use App\Models\TransportContract;
use App\Models\TransportPayment;
use App\Models\User;
use App\Notifications\TripCompletedNotification;
use App\Support\TransportBilling;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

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

        // Jendela backfill 7 hari.
        //
        // Kenapa perlu: driver sering lupa menekan "selesai" saat di lapangan.
        // Dulu halaman ini HANYA memuat jadwal hari ini, sehingga perjalanan
        // yang benar-benar terjadi kemarin menjadi mustahil diisi sendiri oleh
        // driver — satu-satunya jalan adalah admin (dan itupun dulu tidak ada).
        // Batas 7 hari menjaga agar ini tetap alat koreksi, bukan celah
        // mengubah riwayat jauh ke belakang.
        $backfillFrom = Carbon::today('Asia/Jakarta')->subDays(7)->format('Y-m-d');

        $backfillTasks = DailyTransportTask::where('tanggal', '<', $today)
            ->where('tanggal', '>=', $backfillFrom)
            ->where(function ($q) {
                $q->where('status_antar', 'pending')
                    ->orWhere('status_jemput', 'pending');
            })
            ->where(function ($q) {
                // Jangan tawarkan leg yang sengaja dikecualikan.
                $q->where('status_antar', '!=', 'libur')
                    ->orWhere('status_jemput', '!=', 'libur');
            })
            ->whereHas('contract', function ($q) use ($driverId) {
                $q->where('driver_id', $driverId)->where('is_active', true);
            })
            // Jangan tawarkan tanggal yang tercatat libur di kalender, meskipun
            // kolom statusnya `pending` (lihat alasan di updateStatus).
            ->whereNotIn('tanggal', AcademicCalendar::where('is_libur', true)
                ->whereDate('tanggal', '>=', $backfillFrom)
                ->whereDate('tanggal', '<', $today)
                ->pluck('tanggal')
                ->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'))
                ->all())
            ->with(['contract.student'])
            ->orderBy('tanggal', 'desc')
            ->get();

        // Riwayat pencairan: driver berhak melihat apa yang sudah dibayarkan,
        // bukan hanya totalnya. Tanpa ini, sengketa "sudah/belum dibayar"
        // hanya bisa diselesaikan dengan membuka panel admin.
        $payoutHistory = TransportPayment::whereHas('contract', function ($q) use ($driverId) {
            $q->where('driver_id', $driverId);
        })
            ->with(['contract.student'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Ringkasan Finansial Driver
        $allContracts = TransportContract::where('driver_id', $driverId)
            ->with(['student', 'tasks'])
            ->get();

        $totalSudahDicairkan = 0;
        $totalBelumDicairkan = 0;
        $totalTripSelesai = 0;

        foreach ($allContracts as $contract) {
            // Satu sumber hitungan dengan halaman admin & pencairan.
            $trips = \App\Support\TransportBilling::trips($contract);
            $totalTripSelesai += $trips;

            $pendapatanKontrak = \App\Support\TransportBilling::amount($contract);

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
            'backfillTasks',
            'payoutHistory',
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

        // Proteksi: hari libur akademik bukan perjalanan yang bisa diklaim.
        //
        // Kolom `status_*` saja TIDAK cukup. Kolom itu bisa kembali menjadi
        // `pending` tanpa libur benar-benar dibatalkan — misalnya admin menekan
        // "Reset Absen", atau hari libur ditambahkan setelah task terlanjur
        // dibuat. Dalam kondisi itu penanda di kolom hilang, padahal
        // kalender masih menyatakan tanggal tersebut libur. Karena itu sumber
        // kebenarannya adalah kalender, bukan kolom.
        if ($task->status_antar === 'libur' || $task->status_jemput === 'libur') {
            return back()->withErrors(['error' => 'Tanggal ini ditandai libur akademik. Tidak ada perjalanan yang bisa diklaim.']);
        }

        $isCalendarHoliday = AcademicCalendar::where('is_libur', true)
            ->whereDate('tanggal', Carbon::parse($task->tanggal)->format('Y-m-d'))
            ->exists();

        if ($isCalendarHoliday) {
            return back()->withErrors(['error' => 'Tanggal ini tercatat sebagai libur akademik. Perjalanan tidak bisa diklaim; hubungi admin bila perjalanan benar-benar terjadi.']);
        }

        // Proteksi: jendela backfill.
        //
        // Driver boleh mengisi maksimal 7 hari ke belakang (lupa menekan
        // tombol saat di lapangan), tapi TIDAK boleh mengisi tanggal yang
        // belum terjadi. Tanpa batas ini, driver bisa mengklaim perjalanan
        // berbulan-bulan lalu dan tagihannya langsung membengkak.
        $taskDate = Carbon::parse($task->tanggal)->startOfDay();
        $today = Carbon::today('Asia/Jakarta');
        $earliest = $today->copy()->subDays(7);

        if ($taskDate->gt($today)) {
            return back()->withErrors(['error' => 'Jadwal ini belum berlangsung.']);
        }

        if ($taskDate->lt($earliest)) {
            return back()->withErrors(['error' => 'Jadwal ini lebih dari 7 hari lalu. Hubungi admin untuk koreksi.']);
        }

        // Proteksi: jangan sentuh jadwal yang sudah masuk pencairan.
        // Uang sudah keluar; menambah leg di sini akan membuat laporan surut.
        if (app(\App\Services\AcademicCalendarService::class)->isInPaidPayout($task)) {
            return back()->withErrors(['error' => 'Jadwal ini sudah masuk pencairan. Perubahan ditolak.']);
        }

        // Nilai yang valid untuk diupdate oleh driver
        $allowedStatusValues = ['selesai'];

        $completedLegs = [];

        if ($request->has('status_antar')) {
            if (! in_array($request->status_antar, $allowedStatusValues)) {
                abort(422, 'Nilai status tidak valid.');
            }
            // Hanya update jika status saat ini masih pending (cegah double-click)
            if ($task->status_antar === 'pending') {
                $task->update(['status_antar' => 'selesai']);
                $completedLegs[] = 'antar';
            }
        }

        if ($request->has('status_jemput')) {
            if (! in_array($request->status_jemput, $allowedStatusValues)) {
                abort(422, 'Nilai status tidak valid.');
            }
            // Hanya update jika status saat ini masih pending (cegah double-click)
            if ($task->status_jemput === 'pending') {
                $task->update(['status_jemput' => 'selesai']);
                $completedLegs[] = 'jemput';
            }
        }

        if (empty($completedLegs)) {
            return back()->withErrors(['error' => 'Tidak ada leg yang bisa diperbarui (sudah selesai atau terkunci).']);
        }

        // Tagihan kontrak ikut bergerak setelah leg baru selesai.
        $task->load('contract');
        $task->contract?->syncPaymentStatus();

        // Notifikasi admin: satu notifikasi per leg yang benar-benar selesai,
        // supaya admin tahu ada pencairan yang menunggu tanpa harus membuka
        // kontrak satu per satu.
        $this->notifyAdmins($task, $completedLegs);

        $count = count($completedLegs);
        $pesan = $count === 1
            ? 'Status perjalanan berhasil diperbarui!'
            : 'Kedua leg perjalanan berhasil diperbarui!';

        // Beri tahu bila ini pengisian mundur, supaya driver sadar bukan hari ini.
        if ($taskDate->lt($today)) {
            $pesan .= ' (diisi mundur untuk '.$taskDate->translatedFormat('d M Y').')';
        }

        return back()->with('success', $pesan);
    }

    /** Kirim notifikasi ke seluruh admin aktif. */
    private function notifyAdmins(DailyTransportTask $task, array $legs): void
    {
        $task->loadMissing('contract.student');

        $admins = User::where('role', 'admin')->where('is_active', true)->get();

        if ($admins->isEmpty()) {
            return;
        }

        $driverName = Auth::user()->name ?? 'Driver';

        foreach ($legs as $leg) {
            // Gagal kirim notifikasi tidak boleh menggagalkan penyimpanan status:
            // perjalanan sudah tercatat, dan admin tetap bisa melihatnya.
            try {
                Notification::send($admins, new TripCompletedNotification($task, $leg, $driverName));
            } catch (\Throwable $e) {
                \Log::warning('Gagal mengirim notifikasi trip selesai: '.$e->getMessage());
            }
        }
    }
}
