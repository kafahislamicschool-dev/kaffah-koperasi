<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicCalendar;
use App\Models\DailyCateringTask;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AcademicCalendarController extends Controller
{
    public function index()
    {
        // Urutkan berdasarkan tanggal paling dekat
        $holidays = AcademicCalendar::orderBy('tanggal', 'asc')->get();
        return view('admin.calendar.index', compact('holidays'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => ['required', 'date', 'unique:academic_calendars,tanggal'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'tanggal.unique' => 'Tanggal ini sudah didaftarkan sebagai hari libur.'
        ]);

        // 1. Simpan hari libur baru ke kalender akademik
        AcademicCalendar::create([
            'tanggal' => $request->tanggal,
            'keterangan' => $request->keterangan,
            'is_libur' => true,
        ]);

        // 2. Hapus otomatis tugas katering harian yang bentrok dengan tanggal libur ini
        $tanggalLibur = Carbon::parse($request->tanggal)->format('Y-m-d');
        $deletedTasksCount = DailyCateringTask::whereDate('tanggal', $tanggalLibur)->delete();

        // 3. Susun pesan sukses yang informatif
        $pesan = 'Hari libur berhasil ditambahkan ke kalender.';
        if ($deletedTasksCount > 0) {
            $pesan .= " Sistem juga otomatis menghapus {$deletedTasksCount} jadwal katering pada tanggal tersebut agar tagihan menyesuaikan.";
        }

        return redirect()->route('admin.calendar.index')->with('success', $pesan);
    }

    public function destroy(AcademicCalendar $calendar)
    {
        $calendar->delete();
        return redirect()->route('admin.calendar.index')->with('success', 'Hari libur berhasil dihapus dari kalender.');
    }
}