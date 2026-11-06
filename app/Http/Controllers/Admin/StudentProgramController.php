<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CateringContract;
use App\Models\Student;
use App\Models\StudentProgram;
use App\Models\TransportContract;
use Illuminate\Http\Request;

/**
 * Mendaftarkan siswa ke program yang ditagihkan.
 *
 * Kenapa halaman ini harus ada: kontrak katering hanya menyimpan
 * `porsi_dasar` (angka), tanpa identitas siswa. Tanpa pendaftaran di sini,
 * sistem tahu "ada 20 porsi" tapi tidak tahu itu milik anak siapa — sehingga
 * tagihan per orang dan refund per orang mustahil dibuat.
 *
 * Armada sudah punya student_id di kontraknya, jadi baris armada bisa
 * disarankan otomatis. Katering tetap manual karena datanya memang tidak ada.
 */
class StudentProgramController extends Controller
{
    public function index(Request $request)
    {
        $periode = $request->get('periode', now('Asia/Jakarta')->format('Y-m'));

        $programs = StudentProgram::with(['student', 'cateringContract', 'transportContract'])
            ->orderBy('program')
            ->orderBy('status')
            ->get();

        // Siswa yang belum terdaftar di program mana pun pada periode ini —
        // ditampilkan sebagai saran agar admin tidak melewatkan anak.
        $terdaftar = $programs->pluck('student_id')->unique()->all();
        $belumTerdaftar = Student::whereNotIn('id', $terdaftar)->orderBy('name')->get();

        // Kontrak armada yang punya student_id tapi belum didaftarkan —
        // sumber saran otomatis, karena datanya sudah ada di kontrak.
        $armadaSiap = TransportContract::where('is_active', true)
            ->whereNotNull('student_id')
            ->whereNotIn('student_id', StudentProgram::where('program', 'armada')->pluck('student_id'))
            ->with('student')
            ->get();

        $cateringContracts = CateringContract::where('is_active', true)->get();
        $transportContracts = TransportContract::where('is_active', true)->get();
        $siswa = Student::orderBy('name')->get();

        return view('admin.finance.programs', compact(
            'programs', 'periode', 'belumTerdaftar', 'armadaSiap',
            'cateringContracts', 'transportContracts', 'siswa'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
            'program' => ['required', 'in:katering,armada'],
            'catering_contract_id' => ['nullable', 'integer', 'required_if:program,katering'],
            'transport_contract_id' => ['nullable', 'integer', 'required_if:program,armada'],
            'aktif_dari' => ['required', 'date'],
            'aktif_sampai' => ['nullable', 'date', 'after_or_equal:aktif_dari'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        // Satu siswa hanya boleh punya satu baris aktif per program.
        // Tanpa penjagaan ini, siswa terdaftar dua kali akan ditagih dua kali.
        $sudahAda = StudentProgram::where('student_id', $validated['student_id'])
            ->where('program', $validated['program'])
            ->where('status', 'aktif')
            ->exists();

        if ($sudahAda) {
            return back()->withErrors([
                'error' => 'Siswa ini sudah terdaftar aktif di program '
                    .$validated['program']
                    .'. Hentikan dulu pendaftaran lamanya, atau ubah tanggalnya.',
            ])->withInput();
        }

        StudentProgram::create($validated + ['status' => 'aktif']);

        return redirect()->route('admin.finance.programs')
            ->with('success', 'Siswa berhasil didaftarkan ke program '.$validated['program'].'.');
    }

    /**
     * Hentikan program tanpa menghapus riwayat.
     *
     * Memakai aktif_sampai, bukan delete: invoice bulan lalu, absensi, dan
     * refund harus tetap bisa ditelusuri. Menghapus baris akan memutus
     * jejak "kenapa anak ini dulu ditagih".
     */
    public function stop(Request $request, $id)
    {
        $program = StudentProgram::findOrFail($id);

        $validated = $request->validate([
            'aktif_sampai' => ['required', 'date'],
        ]);

        $program->update([
            'aktif_sampai' => $validated['aktif_sampai'],
            'status' => 'berhenti',
        ]);

        return back()->with('success', 'Program dihentikan per '.$validated['aktif_sampai'].'. Invoice bulan berikutnya tidak akan diterbitkan.');
    }

    /**
     * Daftarkan otomatis semua kontrak armada yang punya student_id.
     * Sumber datanya sudah ada, jadi tidak perlu input ulang.
     */
    public function importArmada()
    {
        $kontrak = TransportContract::where('is_active', true)
            ->whereNotNull('student_id')
            ->whereNotIn('student_id', StudentProgram::where('program', 'armada')->pluck('student_id'))
            ->get();

        $n = 0;
        foreach ($kontrak as $k) {
            StudentProgram::create([
                'student_id' => $k->student_id,
                'program' => 'armada',
                'transport_contract_id' => $k->id,
                'aktif_dari' => $k->start_date ?? now()->toDateString(),
                'aktif_sampai' => $k->end_date,
                'status' => 'aktif',
                'catatan' => 'Diimpor dari kontrak armada #'.$k->id,
            ]);
            $n++;
        }

        return back()->with('success', $n.' siswa didaftarkan ke program armada dari kontrak yang sudah ada.');
    }
}
