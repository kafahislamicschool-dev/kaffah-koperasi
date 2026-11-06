<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\DailyCateringTask;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CateringTaskController extends Controller
{
    public function index()
    {
        // Ambil semua task harian yang terhubung dengan kontrak milik vendor yang sedang login
        $tasks = DailyCateringTask::with(['contract.payments'])
            ->whereHas('contract', function ($q) {
                $q->where('vendor_id', Auth::id());
            })
            ->orderBy('tanggal', 'asc')
            ->get();

        return view('vendor.tasks.index', compact('tasks'));
    }

    public function submitMenu(Request $request, $id)
    {
        $request->validate([
            'menu_1' => ['required', 'string', 'max:255'], // Minimal Menu 1 wajib diisi
            'menu_2' => ['nullable', 'string', 'max:255'],
            'menu_3' => ['nullable', 'string', 'max:255'],
            'menu_4' => ['nullable', 'string', 'max:255'],
            'menu_5' => ['nullable', 'string', 'max:255'],
        ], [
            'menu_1.required' => 'Menu utama 1 wajib diisi.',
        ]);

        // Pastikan task ini benar-benar milik vendor yang login
        $task = DailyCateringTask::with('contract.payments')->whereHas('contract', function ($q) {
            $q->where('vendor_id', Auth::id());
        })->findOrFail($id);

        $taskDate = Carbon::parse($task->tanggal, 'Asia/Jakarta')->format('Y-m-d');
        $today = Carbon::now('Asia/Jakarta')->format('Y-m-d');

        // 1. Validasi waktu: tidak boleh mengisi menu untuk tanggal yang sudah lewat
        if ($taskDate < $today) {
            return back()->withErrors(['error' => 'Gagal: Batas waktu pengajuan menu untuk tanggal ini sudah lewat.']);
        }

        // 2. Validasi status: jika sudah disetujui, tidak boleh diubah sepihak tanpa koordinasi dengan Koperasi
        if ($task->status_menu === 'disetujui') {
            return back()->withErrors(['error' => 'Gagal: Menu untuk tanggal ini telah disetujui (ACC) oleh Koperasi. Hubungi Admin Koperasi jika ada perubahan mendesak.']);
        }

        // 3. Validasi keuangan: jika minggu ini sudah dicairkan oleh Koperasi, menu terkunci
        if ($task->isPaid()) {
            return back()->withErrors(['error' => 'Gagal: Tagihan untuk minggu ini sudah dibayarkan oleh Koperasi, menu tidak dapat diubah.']);
        }

        // 4. Hari libur akademik: tidak ada porsi yang dimasak, jadi tidak ada menu.
        //
        // Ini juga menutup kebocoran nyata: dulu blok update di bawah selalu
        // menulis `status => 'pending'`, sehingga vendor yang menyimpan menu
        // pada tanggal libur menghapus penanda libur — dan tagihan naik lagi
        // tanpa ada yang berniat mengubahnya.
        if (($task->status ?? null) === 'libur') {
            return back()->withErrors(['error' => 'Gagal: Tanggal ini ditandai libur akademik oleh Koperasi, tidak ada menu yang perlu diajukan.']);
        }

        // Update menu dan ubah status ke 'menunggu_review' agar di-QC Admin
        $task->update([
            'menu_1' => $request->menu_1,
            'menu_2' => $request->menu_2,
            'menu_3' => $request->menu_3,
            'menu_4' => $request->menu_4,
            'menu_5' => $request->menu_5,
            'status_menu' => 'menunggu_review',
            // `status` sengaja TIDAK ditulis di sini. Pengajuan menu hanya
            // menyentuh status menu; status tagihan milik alur kalender/admin.
        ]);

        return back()->with('success', 'Menu berhasil diajukan dan sedang menunggu persetujuan (QC) dari Koperasi.');
    }
}
