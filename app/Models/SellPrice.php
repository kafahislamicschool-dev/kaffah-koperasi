<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Harga jual per program ke orang tua.
 *
 * Kenapa per periode, bukan satu angka tetap: admin bebas mengubah margin
 * kapan saja. Kalau harga hanya disimpan sebagai satu baris "harga saat ini",
 * maka menaikkan harga bulan depan akan ikut mengubah nilai invoice bulan
 * lalu yang sudah dibayar — laporan laba-rugi jadi bohong.
 */
class SellPrice extends Model
{
    protected $fillable = [
        'program', 'harga_jual', 'berlaku_dari', 'berlaku_sampai', 'catatan', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'harga_jual' => 'decimal:2',
            'berlaku_dari' => 'date',
            'berlaku_sampai' => 'date',
        ];
    }

    /**
     * Harga jual yang berlaku pada tanggal tertentu.
     *
     * Dipakai saat menerbitkan invoice: ambil harga terbaru yang
     * `berlaku_dari`-nya sudah lewat dan belum kedaluwarsa.
     */
    public static function forDate(string $program, string $date): ?self
    {
        return static::where('program', $program)
            ->whereDate('berlaku_dari', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('berlaku_sampai')
                  ->orWhereDate('berlaku_sampai', '>=', $date);
            })
            ->orderByDesc('berlaku_dari')
            ->first();
    }

    /**
     * Admin yang menetapkan harga.
     *
     * Wajib ada karena controller memuatnya lewat with('creator'): tanpa
     * relasi ini Eloquent melempar RelationNotFoundException dan seluruh
     * halaman jadi 500 — bukan data kosong, tapi halaman mati.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeProgram($query, string $program)
    {
        return $query->where('program', $program);
    }
}
