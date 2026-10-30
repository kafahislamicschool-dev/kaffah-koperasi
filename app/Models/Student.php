<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    // Mengarahkan ke koneksi database kantin (disiapkan nanti saat deploy)
    protected $connection = 'kantin_db';
    
    // Asumsi nama tabel di database kantin
    protected $table = 'students';
    
    // Matikan timestamps karena kita tidak melakukan operasi write
    public $timestamps = false;

    // Proteksi tambahan: blokir mass-assignment murni di level aplikasi
    protected $guarded = ['*'];
}