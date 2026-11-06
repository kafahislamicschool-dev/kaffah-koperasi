<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Refund;
use App\Models\SellPrice;
use App\Models\Student;
use App\Models\StudentAbsence;
use App\Models\StudentProgram;
use App\Support\SchoolFinance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Absensi siswa dan refund.
 *
 * Kenapa dipisah dari modul tagihan: absensi adalah FAKTA (anak tidak masuk
 * tanggal sekian), sedangkan refund adalah KEPUTUSAN UANG (sekolah harus
 * mengembalikan sekian rupiah). Memisahkan keduanya membuat absensi bisa
 * dicatat petugas tanpa otomatis membuat kewajiban bayar.
 *
 * Nominal refund = jumlah absen x HARGA JUAL, bukan harga vendor. Ortu
 * membayar harga jual, jadi itu yang harus kembali. Memakai harga vendor
 * membuat ortu dirugikan dan margin sekolah ikut hilang dari pembukuan.
 *
 * Uangnya ditransfer MANUAL oleh sekolah, jadi status mencatat perjalanan:
 * dihitung -> ditransfer -> selesai. Sistem tidak pernah mengklaim uang
 * sudah kembali hanya karena baris refund berhasil dibuat.
 */
class AbsenceController extends Controller
{
    public function index(Request $request)
    {
        $periode = $request->get('periode', now('Asia/Jakarta')->format('Y-m'));

        $absences = StudentAbsence::with('student')
            ->periode($periode)
            ->orderBy('tanggal')
            ->orderBy('program')
            ->get();

        $refunds = Refund::with('student')
            ->periode($periode)
            ->orderBy('program')
            ->orderBy('student_name')
            ->get();

        // Rekap per siswa+program: dipakai untuk menampilkan berapa hari absen
        // dan berapa rupiah yang seharusnya kembali, sebelum admin memutuskan.
        $rekap = $absences->groupBy(fn ($a) => $a->student_id.'|'.$a->program)
            ->map(function ($rows) use ($periode) {
                $first = $rows->first();
                $hitung = SchoolFinance::hitungRefund(
                    (int) $first->student_id,
                    $periode,
                    $first->program
                );

                return [
                    'student_id' => (int) $first->student_id,
                    'student_name' => $first->student?->nama_lengkap ?? ('Siswa #'.$first->student_id),
                    'kelas' => $first->student?->kelas,
                    'program' => $first->program,
                    'hari' => $rows->count(),
                    'tanggal' => $rows->pluck('tanggal')->map(fn ($d) => $d->format('d/m'))->join(', '),
                    'hitung' => $hitung,
                    'sudah_ada_refund' => Refund::where('student_id', $first->student_id)
                        ->where('periode', $periode)
                        ->where('program', $first->program)
                        ->whereIn('status', ['dihitung', 'ditransfer', 'selesai'])
                        ->exists(),
                ];
            })->values();

        $siswa = Student::orderBy('name')->get();

        $programAktif = StudentProgram::with('student')
            ->where('status', 'aktif')
            ->orderBy('program')
            ->get();

        return view('admin.finance.absences', compact(
            'periode', 'absences', 'refunds', 'rekap', 'siswa', 'programAktif'
        ));
    }

    /**
     * Catat satu absensi.
     *
     * Tanggal divalidasi harus jatuh di dalam periode yang dipilih: absensi
     * yang bocor ke bulan lain membuat refund bulan ini salah hitung dan
     * refund bulan lain tidak pernah dibuat.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
            'program' => ['required', 'in:katering,armada'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'periode' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $tanggal = Carbon::parse($validated['tanggal']);

        if ($tanggal->format('Y-m') !== $validated['periode']) {
            return back()->withErrors([
                'error' => 'Tanggal absen ('.$tanggal->format('d M Y').') berada di luar periode '
                    .$validated['periode'].'. Ganti periode atau tanggalnya.',
            ])->withInput();
        }

        $sudahAda = StudentAbsence::where('student_id', $validated['student_id'])
            ->where('program', $validated['program'])
            ->whereDate('tanggal', $tanggal->toDateString())
            ->exists();

        if ($sudahAda) {
            return back()->withErrors([
                'error' => 'Absensi siswa ini pada '.$tanggal->format('d M Y').' untuk program '
                    .$validated['program'].' sudah tercatat.',
            ])->withInput();
        }

        StudentAbsence::create([
            'student_id' => $validated['student_id'],
            'program' => $validated['program'],
            'tanggal' => $tanggal->toDateString(),
            'keterangan' => $validated['keterangan'] ?? null,
            'sumber' => 'manual',
            'recorded_by' => auth()->id(),
        ]);

        return redirect()->route('admin.finance.absences', ['periode' => $validated['periode']])
            ->with('success', 'Absensi tercatat untuk '.$tanggal->format('d M Y').'.');
    }

    public function destroy(Request $request, $id)
    {
        $absen = StudentAbsence::findOrFail($id);
        $periode = $absen->tanggal->format('Y-m');
        $nama = $absen->student?->nama_lengkap ?? ('Siswa #'.$absen->student_id);

        $absen->delete();

        return redirect()->route('admin.finance.absences', ['periode' => $periode])
            ->with('success', 'Absensi '.$nama.' tanggal '.$absen->tanggal->format('d M Y').' dihapus.');
    }

    /**
     * Tarik absensi armada dari jadwal yang sudah ada.
     *
     * Sumbernya daily_transport_tasks: kalau status antar atau jemput
     * 'tidak_masuk', berarti anak itu memang tidak dijemput hari itu.
     * Tanpa penarikan ini, admin harus mengetik ulang data yang sudah ada.
     */
    public function syncArmada(Request $request)
    {
        $validated = $request->validate([
            'periode' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $periode = $validated['periode'];
        $awal = Carbon::parse($periode.'-01')->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        // Kontrak -> siswa, hanya kontrak yang punya student_id.
        $kontrak = DB::table('transport_contracts')
            ->whereNotNull('student_id')
            ->pluck('student_id', 'id');

        if ($kontrak->isEmpty()) {
            return back()->withErrors([
                'error' => 'Belum ada kontrak armada yang terhubung ke siswa. Lengkapi student_id di kontrak lebih dulu.',
            ]);
        }

        $tasks = DB::table('daily_transport_tasks')
            ->whereIn('transport_contract_id', $kontrak->keys()->all())
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->where(function ($q) {
                $q->where('status_antar', 'tidak_masuk')
                    ->orWhere('status_jemput', 'tidak_masuk');
            })
            ->get();

        $dibuat = 0;
        $dilewati = 0;

        foreach ($tasks as $t) {
            $studentId = $kontrak[$t->transport_contract_id] ?? null;
            if (! $studentId) {
                continue;
            }

            $ada = StudentAbsence::where('student_id', $studentId)
                ->where('program', 'armada')
                ->whereDate('tanggal', $t->tanggal)
                ->exists();

            if ($ada) {
                $dilewati++;
                continue;
            }

            $status = $t->status_antar === 'tidak_masuk' && $t->status_jemput === 'tidak_masuk'
                ? 'Tidak masuk (antar & jemput)'
                : ($t->status_antar === 'tidak_masuk' ? 'Tidak masuk (antar)' : 'Tidak masuk (jemput)');

            StudentAbsence::create([
                'student_id' => $studentId,
                'program' => 'armada',
                'tanggal' => $t->tanggal,
                'keterangan' => $status,
                'sumber' => 'sync',
                'recorded_by' => auth()->id(),
            ]);
            $dibuat++;
        }

        $pesan = $dibuat.' absensi armada ditarik dari jadwal';
        if ($dilewati > 0) {
            $pesan .= ', '.$dilewati.' dilewati (sudah tercatat)';
        }

        return redirect()->route('admin.finance.absences', ['periode' => $periode])
            ->with('success', $pesan.'.');
    }

    /**
     * Ubah absensi menjadi baris refund.
     *
     * Satu baris per siswa+program+periode. Kalau sudah ada, nominalnya
     * DIPERBARUI (bukan ditambah baris baru) selama belum ditransfer —
     * karena absensi bisa bertambah setelah refund pertama dihitung.
     * Refund yang sudah ditransfer tidak diubah: uangnya sudah keluar.
     */
    public function storeRefund(Request $request)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
            'periode' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'program' => ['required', 'in:katering,armada'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $hitung = SchoolFinance::hitungRefund(
            (int) $validated['student_id'],
            $validated['periode'],
            $validated['program']
        );

        if ($hitung['absent_days'] === 0) {
            return back()->withErrors([
                'error' => 'Tidak ada absensi tercatat untuk siswa ini pada periode '
                    .$validated['periode'].'. Catat absensinya lebih dulu.',
            ]);
        }

        if ($hitung['unit_price'] <= 0) {
            return back()->withErrors([
                'error' => 'Harga jual program '.$validated['program']
                    .' belum diatur, sehingga nominal refund tidak bisa dihitung. Atur di halaman Pengaturan Harga.',
            ]);
        }

        $student = Student::find($validated['student_id']);

        $refund = Refund::where('student_id', $validated['student_id'])
            ->where('periode', $validated['periode'])
            ->where('program', $validated['program'])
            ->whereIn('status', ['dihitung', 'ditransfer', 'selesai'])
            ->first();

        if ($refund && in_array($refund->status, ['ditransfer', 'selesai'], true)) {
            return back()->withErrors([
                'error' => 'Refund siswa ini sudah berstatus "'.$refund->status
                    .'" dan tidak bisa dihitung ulang. Uangnya sudah keluar.',
            ]);
        }

        $data = [
            'student_id' => $validated['student_id'],
            'student_name' => $student?->nama_lengkap ?? ('Siswa #'.$validated['student_id']),
            'periode' => $validated['periode'],
            'program' => $validated['program'],
            'absent_days' => $hitung['absent_days'],
            'unit_price' => $hitung['unit_price'],
            'amount' => $hitung['amount'],
            'status' => 'dihitung',
            'catatan' => $validated['catatan'] ?? null,
        ];

        if ($refund) {
            $refund->update($data);
            $aksi = 'diperbarui';
        } else {
            Refund::create($data + ['created_by' => auth()->id()]);
            $aksi = 'dibuat';
        }

        return redirect()->route('admin.finance.absences', ['periode' => $validated['periode']])
            ->with('success', 'Refund '.$data['student_name'].' '.$aksi.': '
                .$hitung['absent_days'].' hari x Rp'.number_format($hitung['unit_price'], 0, ',', '.')
                .($hitung['unit_per_hari'] > 1
                    ? ' ('.$hitung['unit_per_hari'].' leg x Rp'.number_format($hitung['harga_satuan'], 0, ',', '.').')'
                    : '')
                .' = Rp'.number_format($hitung['amount'], 0, ',', '.').'.');
    }

    /**
     * Tandai refund sudah ditransfer, dengan bukti.
     *
     * Bukti wajib: tanpa bukti, tidak ada cara membedakan "sudah ditransfer"
     * dari "niat transfer". File disimpan di disk privat dan hanya bisa
     * dibuka lewat route ber-auth.
     */
    public function transfer(Request $request, $id)
    {
        $refund = Refund::findOrFail($id);

        if (in_array($refund->status, ['selesai', 'void'], true)) {
            return back()->withErrors([
                'error' => 'Refund ini sudah berstatus "'.$refund->status.'" dan tidak bisa diubah lagi.',
            ]);
        }

        $validated = $request->validate([
            'transferred_at' => ['required', 'date'],
            'proof' => ['required', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $path = $request->file('proof')->store('refunds', 'local');

        if (empty($path) || $path === '0') {
            return back()->withErrors([
                'error' => 'Gagal menyimpan bukti transfer ke penyimpanan. Hubungi operator server.',
            ]);
        }

        if ($refund->proof_path) {
            Storage::disk('local')->delete($refund->proof_path);
        }

        $refund->update([
            'status' => 'ditransfer',
            'transferred_at' => $validated['transferred_at'],
            'proof_path' => $path,
            'catatan' => $validated['catatan'] ?? $refund->catatan,
        ]);

        return redirect()->route('admin.finance.absences', ['periode' => $refund->periode])
            ->with('success', 'Refund '.$refund->student_name.' Rp'
                .number_format($refund->amount, 0, ',', '.').' ditandai sudah ditransfer.');
    }

    /** Tutup refund setelah ortu mengonfirmasi uang diterima. */
    public function selesai($id)
    {
        $refund = Refund::findOrFail($id);

        if ($refund->status !== 'ditransfer') {
            return back()->withErrors([
                'error' => 'Hanya refund berstatus "ditransfer" yang bisa diselesaikan. Status sekarang: '
                    .$refund->status.'.',
            ]);
        }

        $refund->update(['status' => 'selesai']);

        return redirect()->route('admin.finance.absences', ['periode' => $refund->periode])
            ->with('success', 'Refund '.$refund->student_name.' ditandai selesai.');
    }

    public function proof($id): StreamedResponse
    {
        $refund = Refund::findOrFail($id);

        abort_unless(auth()->user()?->role === 'admin', 403, 'Anda tidak berhak melihat bukti ini.');
        abort_unless($refund->proof_path, 404, 'Bukti transfer tidak ditemukan.');

        return Storage::disk('local')->response($refund->proof_path);
    }
}
