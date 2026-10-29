<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['user_id', 'nama_katering', 'kontak_pic', 'alamat'])]
class Vendor extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}