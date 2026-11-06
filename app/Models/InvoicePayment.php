<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Uang masuk dari orang tua untuk sebuah invoice.
 *
 * Satu invoice boleh punya banyak baris pembayaran (cicilan), karena status
 * invoice mengenal 'partial'. Setiap baris mencatat siapa yang memasukkan
 * data (recorded_by) supaya bisa diaudit saat sengketa "sudah/belum bayar".
 */
class InvoicePayment extends Model
{
    protected $fillable = [
        'invoice_id', 'amount', 'paid_at', 'method',
        'reference', 'proof_path', 'recorded_by', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
