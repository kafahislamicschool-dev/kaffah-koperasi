<?php

namespace App\Models;

use App\Models\DailyTransportTask;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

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

    /**
     * Rentang tanggal perjalanan yang dicakup pencairan ini.
     *
     * `period_label` diisi manual oleh admin dan bisa sesingkat "minggu",
     * sehingga driver tidak tahu ini bayaran untuk tanggal berapa. Rentang
     * di sini diturunkan dari task_ids — fakta, bukan ketikan.
     */
    public function periodRange(): ?string
    {
        $ids = collect($this->task_ids ?? [])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($ids)) {
            return null;
        }

        $dates = DailyTransportTask::whereIn('id', $ids)->orderBy('tanggal')->pluck('tanggal');

        if ($dates->isEmpty()) {
            return null;
        }

        $first = Carbon::parse($dates->first());
        $last = Carbon::parse($dates->last());

        return $first->isSameDay($last)
            ? $first->translatedFormat('d M Y')
            : $first->translatedFormat('d M').' – '.$last->translatedFormat('d M Y');
    }

    /** Berapa leg yang dibayar di pencairan ini. */
    public function legCount(): int
    {
        $ids = collect($this->task_ids ?? [])->filter()->map(fn ($id) => (int) $id)->all();

        if (empty($ids)) {
            return 0;
        }

        return (int) DailyTransportTask::whereIn('id', $ids)
            ->get()
            ->sum(fn ($t) => collect(['status_antar', 'status_jemput'])
                ->filter(fn ($f) => ($t->{$f} ?? null) === 'selesai')
                ->count());
    }

    /**
     * Bukti transfer benar-benar bisa dibuka?
     *
     * Bukan hanya "kolom terisi": pernah ada baris berisi string '0' akibat
     * upload gagal yang tidak dilaporkan, dan tautannya jadi rusak tanpa
     * ada yang tahu.
     */
    public function hasProof(): bool
    {
        $path = $this->payment_proof_path;

        return ! empty($path)
            && $path !== '0'
            && Storage::disk('local')->exists($path);
    }
}
