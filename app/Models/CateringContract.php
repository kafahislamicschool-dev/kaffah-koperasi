<?php

namespace App\Models;

use App\Support\CateringBilling;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class CateringContract extends Model
{
    protected $fillable = [
        'vendor_id', 'judul_kontrak', 'start_date', 'end_date',
        'porsi_dasar', 'harga_per_porsi', 'is_active',
        // payment_status dipertahankan: dihitung dari contract_payments.
        // payment_proof_path & paid_at dihapus (lihat migration 2026_11_04_191000)
        // agar tidak ada dua sumber kebenaran pembayaran.
        'payment_status',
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

    // TAMBAHKAN FUNGSI INI
    public function payments()
    {
        return $this->hasMany(ContractPayment::class, 'catering_contract_id');
    }

    /**
     * Hitung label minggu berdasarkan tanggal mulai kontrak (Senin s.d. Kamis aktif, Jumat bekal)
     */
    public function getWeekLabelForDate($date): string
    {
        $start = Carbon::parse($this->start_date)->startOfWeek(Carbon::MONDAY);
        $taskDate = Carbon::parse($date)->startOfWeek(Carbon::MONDAY);
        $weekNumber = $start->diffInWeeks($taskDate) + 1;
        $weekStartStr = $taskDate->translatedFormat('d M');
        $weekEndStr = $taskDate->copy()->endOfWeek(Carbon::SUNDAY)->translatedFormat('d M Y');

        return "Minggu ke-{$weekNumber} ({$weekStartStr} - {$weekEndStr})";
    }

    /**
     * Cek apakah termin pembayaran minggu tertentu sudah pernah dibayar
     */
    public function isWeekPaid(string $weekLabel): bool
    {
        if ($this->relationLoaded('payments')) {
            return $this->payments->contains('week_label', $weekLabel);
        }

        return $this->payments()->where('week_label', $weekLabel)->exists();
    }

    /**
     * Sinkronkan payment_status dari pembayaran yang benar-benar tercatat.
     * Definisi lunas diambil dari CateringBilling (hari libur tidak ditagih)
     * supaya status tidak dihitung dengan rumus berbeda dari tagihannya.
     */
    public function syncPaymentStatus(): string
    {
        $this->loadMissing('tasks', 'payments');

        $status = CateringBilling::isSettled($this) ? 'lunas' : 'belum_lunas';

        if ($this->payment_status !== $status) {
            $this->update(['payment_status' => $status]);
        }

        return $status;
    }

    /**
     * Kelompokkan task per minggu
     */
    public function getWeeklyTasks()
    {
        return $this->tasks->groupBy(fn ($task) => $this->getWeekLabelForDate($task->tanggal));
    }
}
