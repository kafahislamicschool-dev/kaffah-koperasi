<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContractPayment extends Model
{
    protected $fillable = [
        'catering_contract_id',
        'week_label',
        'amount',
        'payment_proof_path'
    ];

    public function contract()
    {
        return $this->belongsTo(CateringContract::class, 'catering_contract_id');
    }
}