<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tagihan bulanan ke orang tua.
 *
 * Nama siswa & kelas disimpan sebagai SNAPSHOT (kolom student_name,
 * class_name) karena data siswa hidup di kantin dan bisa berubah — naik
 * kelas, koreksi nama, atau pindah. Tagihan bulan lalu harus tetap terbaca
 * seperti saat diterbitkan, bukan ikut berubah saat kantin memperbarui data.
 *
 * Status: draft -> posted -> (partial) -> paid, atau void.
 * Hanya `posted`/`partial` yang dihitung sebagai piutang.
 */
class Invoice extends Model
{
    protected $fillable = [
        'invoice_number', 'student_id', 'student_name', 'class_name', 'periode',
        'total', 'total_cost', 'status', 'due_date', 'posted_at', 'paid_at',
        'catatan', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'due_date' => 'date',
            'posted_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /** Total uang yang sudah masuk untuk invoice ini. */
    public function paidAmount(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    /** Sisa tagihan yang belum dibayar. */
    public function outstanding(): float
    {
        return max(0, (float) $this->total - $this->paidAmount());
    }

    /**
     * Margin kotor invoice = (harga jual - harga vendor) x qty.
     * Dihitung dari snapshot item, bukan dari harga kontrak saat ini,
     * supaya laba-rugi bulan lalu tidak berubah ketika harga naik.
     */
    public function margin(): float
    {
        return (float) $this->total - (float) $this->total_cost;
    }

    /**
     * Sinkronkan status dari pembayaran yang benar-benar tercatat.
     * Satu sumber kebenaran: jangan set 'paid' dari tempat lain.
     */
    public function syncStatus(): string
    {
        if ($this->status === 'void') {
            return $this->status;
        }

        $paid = $this->paidAmount();

        $status = match (true) {
            $paid <= 0 => 'posted',
            $paid >= (float) $this->total => 'paid',
            default => 'partial',
        };

        $this->update([
            'status' => $status,
            'paid_at' => $status === 'paid' ? ($this->paid_at ?? now()) : null,
        ]);

        return $status;
    }

    public function scopePeriode($query, string $periode)
    {
        return $query->where('periode', $periode);
    }

    /** Invoice yang masih menimbulkan piutang. */
    public function scopeBelumLunas($query)
    {
        return $query->whereIn('status', ['posted', 'partial']);
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, ['posted', 'partial'], true)
            && $this->due_date
            && $this->due_date->isPast();
    }
}
