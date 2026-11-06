<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicCalendar;
use App\Services\AcademicCalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AcademicCalendarController extends Controller
{
    public function __construct(private AcademicCalendarService $calendar)
    {
    }

    public function index()
    {
        // Urutkan berdasarkan tanggal paling dekat
        $holidays = AcademicCalendar::orderBy('tanggal', 'asc')->get();

        $today = Carbon::today('Asia/Jakarta');

        return view('admin.calendar.index', compact('holidays', 'today'));
    }

    /**
     * Pratinjau dampak sebelum menyimpan (dipakai UI untuk menampilkan
     * berapa jadwal yang akan berubah, atau kenapa ditolak).
     */
    public function preview(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
        ]);

        return response()->json(
            $this->calendar->impact($validated['tanggal'], $request->boolean('allow_today'))
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date', 'unique:academic_calendars,tanggal'],
            'keterangan' => ['required', 'string', 'max:255'],
            'allow_today' => ['nullable', 'boolean'],
        ], [
            'tanggal.unique' => 'Tanggal ini sudah didaftarkan sebagai hari libur.',
        ]);

        // Seluruh guard (forward-only, lock pembayaran) ada di service supaya
        // aturan yang sama juga dipakai pratinjau dan command reconciler.
        $impact = $this->calendar->impact($validated['tanggal'], $request->boolean('allow_today'));

        if (! empty($impact['blocked'])) {
            return back()
                ->withInput()
                ->withErrors(['tanggal' => $impact['blocked']]);
        }

        // Override hari ini itu langka dan berdampak uang — selalu dicatat
        // siapa, kapan, dan atas tanggal apa.
        if ($request->boolean('allow_today')) {
            \Log::info('Kalender: override libur HARI INI', [
                'by' => auth()->id(),
                'email' => auth()->user()?->email,
                'tanggal' => $validated['tanggal'],
                'keterangan' => $validated['keterangan'],
            ]);
        }

        $result = $this->calendar->markHoliday($validated['tanggal'], $validated['keterangan']);

        $pesan = 'Hari libur '.Carbon::parse($validated['tanggal'])->translatedFormat('d M Y')
            .' berhasil ditambahkan.';

        // Libur hanya MENANDAI jadwal, tidak menghapus. Pesan menyebut angka
        // nyata agar admin tahu apa yang berubah.
        if ($result['catering'] > 0) {
            $pesan .= " {$result['catering']} jadwal katering ditandai libur (tidak ditagihkan).";
        }
        if ($result['transport'] > 0) {
            $pesan .= " {$result['transport']} jadwal armada ditandai libur.";
        }

        // Kebijakan libur = hari digeser: sampaikan kontrak mana yang
        // end_date-nya berubah supaya admin tidak kaget.
        if (! empty($result['shifted'])) {
            $pesan .= ' Kontrak digeser: '.implode('; ', $result['shifted']).'.';
        }

        if ($result['catering'] === 0 && $result['transport'] === 0) {
            // 0 jadwal bukan "berhasil" biasa: bisa berarti tanggalnya Sabtu/
            // Minggu, atau semua jadwal sudah selesai/dibayar.
            $pesan = 'Hari libur tersimpan, tetapi tidak ada jadwal aktif yang terdampak';
            if (! empty($impact['warnings'])) {
                $pesan .= ': '.implode(' ', $impact['warnings']);

                return redirect()->route('admin.calendar.index')
                    ->with('success', $pesan);
            }
            $pesan .= ' (semua jadwal pada tanggal itu sudah selesai atau sudah dibayar).';

            return redirect()->route('admin.calendar.index')
                ->with('warning', $pesan);
        }

        if (! empty($result['skipped'])) {
            $pesan .= ' Dilewati: '.implode('; ', $result['skipped']).'.';
        }

        return redirect()->route('admin.calendar.index')->with('success', $pesan);
    }

    public function destroy(AcademicCalendar $calendar)
    {
        // Forward-only juga berlaku saat membatalkan: membatalkan libur lama
        // akan memunculkan tagihan retroaktif untuk minggu yang mungkin sudah
        // dibayar.
        $tanggal = Carbon::parse($calendar->tanggal)->startOfDay();
        if ($tanggal->lt(Carbon::today('Asia/Jakarta'))) {
            return back()->withErrors([
                'error' => 'Libur pada tanggal lampau tidak bisa dibatalkan karena akan memunculkan tagihan retroaktif.',
            ]);
        }

        $result = $this->calendar->unmarkHoliday($calendar);

        $pesan = 'Hari libur dibatalkan.';
        if ($result['catering'] > 0) {
            $pesan .= " {$result['catering']} jadwal katering dipulihkan (ditagihkan kembali).";
        }
        if ($result['transport'] > 0) {
            $pesan .= " {$result['transport']} jadwal armada dipulihkan.";
        }
        if (! empty($result['skipped'])) {
            $pesan .= ' Tidak dipulihkan: '.implode('; ', $result['skipped']).'.';
        }

        return redirect()->route('admin.calendar.index')->with('success', $pesan);
    }
}
