<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat pencairan gaji driver — meniru ContractPayment (katering)
 * agar pola kerja admin dan jejak audit konsisten antar kedua layanan.
 */
class TransportPayment extends Model
{
    protected $fillable = [
        'transport_contract_id',
        'period_label',
        'task_ids',
        'amount',
        'payment_proof_path',
    ];

    protected function casts(): array
    {
        return [
            'task_ids' => 'array',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(TransportContract::class, 'transport_contract_id');
    }
}
