<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyCateringTask extends Model
{
    protected $fillable = [
        'catering_contract_id', 'tanggal', 'porsi_final',
        'menu_1', 'menu_2', 'menu_3', 'menu_4', 'menu_5', 'status',
        'status_menu', 'catatan_admin', // <-- Tambahkan 2 baris ini
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function contract()
    {
        return $this->belongsTo(CateringContract::class, 'catering_contract_id');
    }

    /**
     * Cek apakah minggu dari jadwal ini sudah dibayarkan oleh Admin
     */
    public function isPaid(): bool
    {
        if (! $this->relationLoaded('contract')) {
            $this->load(['contract.payments']);
        } elseif (! $this->contract->relationLoaded('payments')) {
            $this->contract->load('payments');
        }

        $weekLabel = $this->contract->getWeekLabelForDate($this->tanggal);

        return $this->contract->isWeekPaid($weekLabel);
    }
}
