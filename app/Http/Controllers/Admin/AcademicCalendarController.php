<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicCalendar;
use Illuminate\Http\Request;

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

        AcademicCalendar::create([
            'tanggal' => $request->tanggal,
            'keterangan' => $request->keterangan,
            'is_libur' => true,
        ]);

        return redirect()->route('admin.calendar.index')->with('success', 'Hari libur berhasil ditambahkan ke kalender.');
    }

    public function destroy(AcademicCalendar $calendar)
    {
        $calendar->delete();
        return redirect()->route('admin.calendar.index')->with('success', 'Hari libur berhasil dihapus dari kalender.');
    }
}