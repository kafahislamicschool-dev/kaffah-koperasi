<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CateringContract extends Model
{
    protected $fillable = [
        'vendor_id', 'judul_kontrak', 'start_date', 'end_date', 
        'porsi_dasar', 'harga_per_porsi', 'is_active',
        'payment_status', 'payment_proof_path', 'paid_at' // <-- Tambahan kolom pembayaran
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
            'paid_at' => 'datetime', // <-- Tambahan agar format waktunya rapi
        ];
    }

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function tasks()
    {
        return $this->hasMany(DailyCateringTask::class);
    }

    // TAMBAHKAN FUNGSI INI
    public function payments()
    {
        return $this->hasMany(ContractPayment::class, 'catering_contract_id');
    }
}