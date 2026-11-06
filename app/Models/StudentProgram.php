<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Siswa mana mengikuti program apa.
 *
 * Inilah jawaban untuk pertanyaan yang selama ini tidak bisa dijawab:
 * "anak siapa saja yang ikut katering?". Tabel kontrak katering hanya
 * menyimpan porsi_dasar (angka), tanpa identitas siswa.
 *
 * aktif_sampai + status juga menjadi dasar SUSPEND: siswa berhenti ditagih
 * tanpa menghapus kontrak, sehingga riwayat dan pencairan lama tetap utuh.
 */
class StudentProgram extends Model
{
    protected $fillable = [
        'student_id', 'program', 'catering_contract_id', 'transport_contract_id',
        'aktif_dari', 'aktif_sampai', 'status', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'aktif_dari' => 'date',
            'aktif_sampai' => 'date',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function cateringContract()
    {
        return $this->belongsTo(CateringContract::class, 'catering_contract_id');
    }

    public function transportContract()
    {
        return $this->belongsTo(TransportContract::class, 'transport_contract_id');
    }

    /**
     * Program yang benar-benar berjalan pada satu bulan tertentu.
     *
     * Batas bulan dipakai, bukan "hari ini", karena penerbitan invoice
     * dilakukan untuk periode penuh — siswa yang berhenti tanggal 20 tetap
     * ditagih untuk bulan itu (refund dihitung terpisah dari absensi).
     */
    public function scopeAktifPada($query, string $periode)
    {
        [$tahun, $bulan] = explode('-', $periode);
        $awal = sprintf('%s-%s-01', $tahun, $bulan);
        $akhir = date('Y-m-t', strtotime($awal));

        return $query->where('status', 'aktif')
            ->whereDate('aktif_dari', '<=', $akhir)
            ->where(function ($q) use ($awal) {
                $q->whereNull('aktif_sampai')
                  ->orWhereDate('aktif_sampai', '>=', $awal);
            });
    }
}
