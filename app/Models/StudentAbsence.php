<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Penanda satu siswa tidak masuk pada satu tanggal, untuk satu program.
 *
 * Kenapa tabel ini ada padahal sudah ada daily_catering_tasks: tabel itu
 * hanya menyimpan porsi_final sebagai ANGKA TOTAL. Ketika vendor memasak 17
 * dari 20 porsi, sistem tahu "kurang 3 porsi" tetapi TIDAK tahu 3 porsi itu
 * milik anak siapa. Tanpa identitas, refund per siswa mustahil dihitung.
 *
 * Tabel ini menutup celah itu tanpa mengubah tabel katering/armada:
 *  - katering: dicatat manual oleh admin (sumber = manual)
 *  - armada  : bisa disalin dari status 'tidak_masuk' (sumber = sync)
 */
class StudentAbsence extends Model
{
    protected $fillable = [
        'student_id', 'program', 'tanggal', 'keterangan', 'sumber', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function scopePeriode($query, string $periode)
    {
        [$tahun, $bulan] = explode('-', $periode);

        return $query->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
    }
}
