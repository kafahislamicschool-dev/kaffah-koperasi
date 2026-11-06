<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CateringContract;
use App\Models\ClassRoom;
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

        // Ringkasan per kelas untuk pendaftaran massal.
        //
        // Kenapa per kelas, bukan per siswa: sekolah punya ratusan sampai
        // ribuan siswa yang terbagi ~50 per kelas. Mendaftarkan satu per satu
        // berarti ribuan kali isi form. Dengan memilih kelas, satu klik
        // mendaftarkan seluruh isi kelas sekaligus dan hasilnya tetap rapi
        // karena pembagiannya memang sudah ada di master kelas.
        $kelas = $this->ringkasanKelas();

        // Daftar siswa satu kelas dimuat hanya saat kelasnya dipilih (?kelas=ID).
        // Kalau semua siswa semua kelas dimuat sekaligus, halaman ini membengkak
        // jadi beberapa MB saat datanya ribuan — persis masalah yang mau dihindari.
        $kelasTerpilih = (int) $request->get('kelas');
        $siswaKelas = $kelasTerpilih > 0
            ? Student::where('class_id', $kelasTerpilih)->orderBy('name')->get()
            : collect();

        return view('admin.finance.programs', compact(
            'programs', 'periode', 'belumTerdaftar', 'armadaSiap',
            'cateringContracts', 'transportContracts', 'siswa', 'kelas',
            'kelasTerpilih', 'siswaKelas'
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
     * Ringkasan jumlah siswa per kelas, dipakai form pendaftaran massal.
     *
     * Menghitung "belum terdaftar" per kelas supaya admin tahu kelas mana yang
     * masih perlu didaftarkan, tanpa harus membuka daftar siswa satu per satu.
     */
    private function ringkasanKelas(): array
    {
        $jumlahSiswa = Student::whereNotNull('class_id')
            ->selectRaw('class_id, count(*) as jml')
            ->groupBy('class_id')
            ->pluck('jml', 'class_id');

        // Peta student_id -> class_id diambil sekali, lalu dihitung di PHP.
        // Kalau tiap kelas menembak query sendiri, 30 kelas berarti 30 query
        // hanya untuk satu blok ringkasan di halaman.
        $kelasSiswa = Student::whereNotNull('class_id')->pluck('class_id', 'id');

        $terdaftar = StudentProgram::where('status', 'aktif')
            ->selectRaw('student_id, program')
            ->get();

        // [program][class_id] => jumlah
        $hitung = ['katering' => [], 'armada' => []];
        foreach ($terdaftar as $t) {
            $cid = $kelasSiswa[$t->student_id] ?? null;
            if ($cid === null) {
                continue;
            }
            $hitung[$t->program][$cid] = ($hitung[$t->program][$cid] ?? 0) + 1;
        }

        $hasil = [];
        foreach (ClassRoom::orderBy('name')->get() as $k) {
            $total = (int) ($jumlahSiswa[$k->id] ?? 0);
            if ($total === 0) {
                continue;
            }

            $hasil[] = [
                'id' => $k->id,
                'nama' => $k->name,
                'total' => $total,
                'katering' => $hitung['katering'][$k->id] ?? 0,
                'armada' => $hitung['armada'][$k->id] ?? 0,
            ];
        }

        return $hasil;
    }

    /**
     * Daftarkan seluruh siswa satu kelas ke satu program dalam sekali klik.
     *
     * Ini pengganti input satu-per-siswa. Sekolah membagi siswa ~50 per kelas,
     * jadi admin cukup memilih kelas dan program; sisanya dikerjakan sistem.
     * Siswa yang sudah aktif di program yang sama dilewati, bukan digagalkan,
     * supaya pendaftaran bisa diulang dengan aman.
     */
    public function storeKelas(Request $request)
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer'],
            'program' => ['required', 'in:katering,armada'],
            'catering_contract_id' => ['nullable', 'integer', 'required_if:program,katering'],
            'transport_contract_id' => ['nullable', 'integer', 'required_if:program,armada'],
            'aktif_dari' => ['required', 'date'],
            'aktif_sampai' => ['nullable', 'date', 'after_or_equal:aktif_dari'],
            // Siswa yang TIDAK ikut walaupun satu kelas. Ini kebutuhan nyata:
            // dalam satu kelas selalu ada anak yang bawa bekal sendiri atau
            // sudah diantar orang tuanya, jadi tidak boleh ikut ditagih.
            'kecuali' => ['nullable', 'array'],
            'kecuali.*' => ['integer'],
        ]);

        $siswa = Student::where('class_id', $validated['class_id'])->orderBy('name')->get();

        if ($siswa->isEmpty()) {
            return back()->withErrors(['error' => 'Kelas ini belum punya siswa.']);
        }

        // Buang yang dikecualikan SEBELUM cek duplikat, supaya hitungan
        // "dilewati" hanya berarti sudah terdaftar, bukan karena dikecualikan.
        $kecuali = collect($validated['kecuali'] ?? [])->map(fn ($v) => (int) $v)->flip();
        $dikecualikan = 0;
        if ($kecuali->isNotEmpty()) {
            $sebelum = $siswa->count();
            $siswa = $siswa->reject(fn ($s) => $kecuali->has($s->id))->values();
            $dikecualikan = $sebelum - $siswa->count();
        }

        if ($siswa->isEmpty()) {
            return back()->withErrors(['error' => 'Semua siswa di kelas ini dikecualikan. Tidak ada yang didaftarkan.']);
        }

        // Ambil sekali di luar loop. Kalau dicek per siswa, 1000 siswa berarti
        // 1000 query SELECT hanya untuk mengetahui siapa yang sudah terdaftar.
        $sudahAda = StudentProgram::where('program', $validated['program'])
            ->where('status', 'aktif')
            ->whereIn('student_id', $siswa->pluck('id'))
            ->pluck('student_id')
            ->flip();

        $dibuat = 0;
        $dilewati = 0;

        foreach ($siswa as $s) {
            if ($sudahAda->has($s->id)) {
                $dilewati++;
                continue;
            }

            StudentProgram::create([
                'student_id' => $s->id,
                'program' => $validated['program'],
                'catering_contract_id' => $validated['program'] === 'katering'
                    ? $validated['catering_contract_id'] : null,
                'transport_contract_id' => $validated['program'] === 'armada'
                    ? $validated['transport_contract_id'] : null,
                'aktif_dari' => $validated['aktif_dari'],
                'aktif_sampai' => $validated['aktif_sampai'] ?? null,
                'status' => 'aktif',
                'catatan' => 'Didaftarkan massal per kelas',
            ]);
            $dibuat++;
        }

        $pesan = $dibuat.' siswa didaftarkan ke program '.$validated['program'].'.';
        if ($dilewati > 0) {
            $pesan .= ' '.$dilewati.' siswa dilewati karena sudah terdaftar.';
        }
        if ($dikecualikan > 0) {
            $pesan .= ' '.$dikecualikan.' siswa tidak disertakan sesuai pilihan.';
        }

        return redirect()->route('admin.finance.programs')->with('success', $pesan);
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
