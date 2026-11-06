<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Rincian invoice per program (katering / armada).
 *
 * unit_price = harga JUAL ke ortu, cost_price = harga VENDOR/DRIVER.
 * Keduanya snapshot saat invoice diterbitkan. Margin disimpan implisit
 * lewat selisihnya, jadi kalau admin mengubah harga jual besok, baris ini
 * tetap memegang angka yang disepakati hari ini.
 */
class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id', 'program', 'keterangan', 'qty',
        'unit_price', 'cost_price', 'subtotal', 'cost_total',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'cost_total' => 'decimal:2',
        ];
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function margin(): float
    {
        return (float) $this->subtotal - (float) $this->cost_total;
    }
}
