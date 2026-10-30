<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['vendor_id', 'nama_paket', 'deskripsi', 'harga', 'is_active'])]
class CateringPackage extends Model
{
    /**
     * Relasi ke akun Vendor pencipta paket ini
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }
}