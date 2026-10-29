<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['user_id', 'nomor_sim', 'plat_nomor', 'jenis_kendaraan', 'kapasitas_kursi', 'kontak_darurat'])]
class Driver extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}