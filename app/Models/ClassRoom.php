<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master kelas, dibaca dari kantin_production.classes lewat koneksi
 * read-only `kantin_db`. Sama seperti Student, model ini tidak boleh menulis.
 */
class ClassRoom extends Model
{
    protected $connection = 'kantin_db';

    protected $table = 'classes';

    public $timestamps = false;

    protected $fillable = ['name'];

    protected static function booted(): void
    {
        static::saving(fn () => throw new \RuntimeException(
            'ClassRoom bersifat read-only. Data kelas dikelola di aplikasi kantin.'
        ));
        static::deleting(fn () => throw new \RuntimeException(
            'ClassRoom bersifat read-only. Data kelas dikelola di aplikasi kantin.'
        ));
    }
}
