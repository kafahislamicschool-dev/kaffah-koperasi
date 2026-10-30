<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CateringContract extends Model
{
    protected $fillable = [
        'vendor_id', 'judul_kontrak', 'start_date', 'end_date', 
        'porsi_dasar', 'harga_per_porsi', 'is_active'
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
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
}