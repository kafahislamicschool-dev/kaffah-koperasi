<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kelebihan bayar yang harus dikembalikan ke orang tua.
 *
 * Refund dihitung dari ABSENSI x HARGA JUAL (bukan harga vendor), karena
 * ortu membayar sebesar harga jual. Kalau memakai harga vendor, ortu justru
 * dirugikan dan margin sekolah ikut hilang dari pembukuan.
 *
 * Pengembaliannya ditransfer MANUAL oleh sekolah, jadi status mencatat
 * perjalanan uangnya: dihitung -> ditransfer -> selesai.
 */
class Refund extends Model
{
    protected $fillable = [
        'student_id', 'student_name', 'periode', 'program', 'absent_days',
        'unit_price', 'amount', 'status', 'transferred_at', 'proof_path',
        'catatan', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
            'transferred_at' => 'datetime',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function scopePeriode($query, string $periode)
    {
        return $query->where('periode', $periode);
    }
}
