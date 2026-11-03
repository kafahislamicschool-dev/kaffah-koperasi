<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyTransportTask extends Model
{
    protected $fillable = [
        'transport_contract_id',
        'tanggal',
        'status_antar',
        'status_jemput'
    ];

    public function contract()
    {
        return $this->belongsTo(TransportContract::class, 'transport_contract_id');
    }
}