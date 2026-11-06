<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Data siswa TIDAK disimpan di DB koperasi.
 *
 * Sumber tunggal data siswa adalah kantin_production.students, dibaca
 * lewat koneksi read-only `kantin_db`. User MySQL koprasi_app hanya
 * punya GRANT SELECT pada tabel students & classes — tidak bisa menulis,
 * sehingga kerusakan di sisi koperasi tidak bisa merusak data kantin.
 *
 * Accessor nama_lengkap & kelas disediakan agar kode lama yang memakai
 * penamaan kantin tetap jalan tanpa perlu diubah satu per satu.
 */
class Student extends Model
{
    protected $connection = 'kantin_db';

    protected $table = 'students';

    public $timestamps = false;

    /**
     * Daftar kolom yang boleh diisi massal.
     *
     * Sebelumnya `$guarded = ['*']`, yang memblokir semua mass assignment.
     * Karena model ini read-only di level database (GRANT SELECT), membuka
     * fillable tidak menambah risiko tulis.
     */
    protected $fillable = [
        'nis',
        'name',
        'class_id',
        'status',
        'nfc_card_id',
    ];

    protected $hidden = [
        'nfc_card_id',
    ];

    /**
     * Ambil data lewat accessor agar ikut terserialisasi ke JSON/array.
     */
    protected $appends = ['nama_lengkap', 'kelas'];

    /**
     * Alias kantin: `nama_lengkap` -> kolom `name`.
     */
    public function getNamaLengkapAttribute(): ?string
    {
        return $this->attributes['name'] ?? null;
    }

    /**
     * Alias kantin: `kelas` -> nama kelas dari tabel classes.
     *
     * Query list yang select `c.name as class_name` (leftJoin) mengisi ini
     * tanpa query tambahan. Untuk model yang di-load biasa (with('student'))
     * tanpa join, fallback ke relasi classRoom supaya nilai tidak NULL.
     */
    public function getKelasAttribute(): ?string
    {
        if (!empty($this->attributes['class_name'])) {
            return $this->attributes['class_name'];
        }

        return $this->classRoom?->name;
    }

    public function classRoom()
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    /**
     * Hanya siswa berstatus aktif.
     */
    public function scopeAktif($query)
    {
        return $query->where('status', 'active');
    }

    protected static function booted(): void
    {
        // Model ini read-only. Cegah tulis untuk berjaga-jaga bila
        // suatu saat ada kode yang mencoba menyimpan.
        static::saving(fn () => throw new \RuntimeException(
            'Student bersifat read-only. Data siswa dikelola di aplikasi kantin.'
        ));
        static::deleting(fn () => throw new \RuntimeException(
            'Student bersifat read-only. Data siswa dikelola di aplikasi kantin.'
        ));
    }
}
