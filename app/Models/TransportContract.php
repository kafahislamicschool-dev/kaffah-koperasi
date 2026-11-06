<?php

namespace App\Models;

use App\Support\TransportBilling;
use Illuminate\Database\Eloquent\Model;

class TransportContract extends Model
{
    protected $fillable = [
        'driver_id',
        'student_id',
        'maps_link',
        'no_wa_ortu',
        'tipe_layanan',
        'tarif_per_jalan',
        'start_date',
        'end_date',
        'is_active',
        'payment_status'
    ];

    // Relasi ke tabel Driver (User)
    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    // Relasi ke tabel Student dari DB Kantin
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    // Relasi ke tugas harian
    public function tasks()
    {
        return $this->hasMany(DailyTransportTask::class, 'transport_contract_id');
    }

    // Riwayat pencairan gaji per termin (bukti + nominal tercatat)
    public function payments()
    {
        return $this->hasMany(TransportPayment::class, 'transport_contract_id');
    }

    /**
     * Sinkronkan payment_status dari data pembayaran yang benar-benar tercatat.
     *
     * Dipanggil setiap kali ada pencairan baru. Definisi lunas diambil dari
     * TransportBilling supaya status tidak pernah dihitung dengan rumus
     * berbeda dari yang dipakai halaman tagihan.
     */
    public function syncPaymentStatus(): string
    {
        $this->loadMissing('tasks', 'payments');

        $status = TransportBilling::isSettled($this) ? 'lunas' : 'belum_lunas';

        if ($this->payment_status !== $status) {
            $this->update(['payment_status' => $status]);
        }

        return $status;
    }
}