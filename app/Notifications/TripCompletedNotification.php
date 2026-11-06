<?php

namespace App\Notifications;

use App\Models\DailyTransportTask;
use Illuminate\Notifications\Notification;

/**
 * Memberi tahu admin bahwa driver menandai sebuah leg selesai.
 *
 * Kenapa perlu: admin selama ini hanya tahu ada trip selesai kalau membuka
 * halaman kontrak satu per satu. Akibatnya pencairan tertunda dan driver
 * menagih duluan.
 *
 * Sengaja channel database saja — tidak ada mail/WA — supaya tidak bergantung
 * layanan eksternal dan tidak membanjiri admin dengan pesan keluar. Admin
 * melihatnya sebagai lonceng di panel.
 */
class TripCompletedNotification extends Notification
{
    public function __construct(
        public DailyTransportTask $task,
        public string $leg,       // 'antar' | 'jemput'
        public string $driverName
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $siswa = $this->task->contract->student->nama_lengkap ?? 'Siswa';
        $tanggal = \Carbon\Carbon::parse($this->task->tanggal)->translatedFormat('d M Y');
        $legLabel = $this->leg === 'antar' ? 'Antar (Pagi)' : 'Jemput (Siang)';

        return [
            'type' => 'trip_completed',
            'task_id' => $this->task->id,
            'contract_id' => $this->task->transport_contract_id,
            'leg' => $this->leg,
            'message' => "{$this->driverName} menyelesaikan leg {$legLabel} untuk {$siswa} ({$tanggal}).",
            'url' => route('admin.transports.show', $this->task->transport_contract_id),
            'at' => now()->toIso8601String(),
        ];
    }
}
