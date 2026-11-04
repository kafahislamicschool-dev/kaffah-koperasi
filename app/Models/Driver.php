<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'nomor_sim', 'plat_nomor', 'jenis_kendaraan', 'kapasitas_kursi', 'kontak_darurat', 'no_telepon'])]
class Driver extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
