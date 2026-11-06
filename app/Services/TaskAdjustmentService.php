<?php

namespace App\Services;

use App\Models\DailyCateringTask;
use App\Models\DailyTransportTask;
use App\Models\TaskAdjustment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Koreksi manual admin atas status jadwal harian, dengan jejak audit.
 *
 * Kenapa ada: aturan "tanggal lampau = beku" melindungi laporan keuangan, tapi
 * tanpa jalur koreksi ia mengunci kesalahan selamanya. Driver hanya bisa
 * mengisi hari ini; admin dulu hanya bisa menandai "tidak masuk". Akibatnya
 * jadwal yang benar-benar berjalan tapi tidak tercatat tidak pernah bisa
 * ditagihkan.
 *
 * Guard yang ditegakkan di sini — bukan di controller — supaya jalur web,
 * command, dan tinker tidak bisa saling menyimpang:
 *  1. Task yang sudah masuk pencairan TIDAK boleh diubah. Uang sudah keluar.
 *  2. Perubahan status apa pun wajib punya alasan.
 *  3. Nilai status harus sah untuk jenis task-nya.
 *  4. Leg yang sudah `selesai` tidak diturunkan diam-diam (turun = tagihan
 *     berkurang setelah driver diberi tahu).
 */
class TaskAdjustmentService
{
    /** Status sah untuk leg armada. */
    public const TRANSPORT_STATUSES = ['pending', 'selesai', 'tidak_masuk', 'abaikan', 'libur'];

    /** Status sah untuk task katering. */
    public const CATERING_STATUSES = ['pending', 'selesai', 'libur'];

    /** Field leg yang boleh dikoreksi pada satu task armada. */
    public const TRANSPORT_FIELDS = ['status_antar', 'status_jemput'];

    /**
     * Koreksi satu leg armada.
     *
     * @throws \RuntimeException bila guard menolak
     */
    public function adjustTransportLeg(
        DailyTransportTask $task,
        string $field,
        string $to,
        string $reason,
        ?int $userId = null
    ): array {
        if (! in_array($field, self::TRANSPORT_FIELDS, true)) {
            throw new \RuntimeException("Field '{$field}' bukan leg yang bisa dikoreksi.");
        }

        if (! in_array($to, self::TRANSPORT_STATUSES, true)) {
            throw new \RuntimeException("Status '{$to}' tidak dikenal untuk jadwal armada.");
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new \RuntimeException('Alasan koreksi wajib diisi.');
        }

        // Guard 1: uang sudah keluar = beku.
        if (app(AcademicCalendarService::class)->isInPaidPayout($task)) {
            throw new \RuntimeException('Jadwal ini sudah masuk pencairan driver. Koreksi ditolak agar laporan keuangan tidak berubah surut.');
        }

        $from = $task->{$field};

        if ($from === $to) {
            return ['changed' => false, 'from' => $from, 'to' => $to];
        }

        // Guard 4: jangan turunkan leg yang sudah selesai tanpa jejak eksplisit.
        // (Tetap diizinkan asal alasannya dicatat — ini koreksi, bukan kecelekaan.)
        $result = DB::transaction(function () use ($task, $field, $from, $to, $reason, $userId) {
            $task->{$field} = $to;
            $task->save();

            TaskAdjustment::create([
                'task_type' => 'transport',
                'task_id' => $task->id,
                'field' => $field,
                'from_value' => (string) $from,
                'to_value' => (string) $to,
                'reason' => $reason,
                'user_id' => $userId ?? Auth::id(),
            ]);

            return ['changed' => true, 'from' => $from, 'to' => $to];
        });

        // Tagihan kontrak ikut bergerak: pastikan status lunas/belum akurat.
        if ($task->contract) {
            $task->contract->syncPaymentStatus();
        }

        return $result;
    }

    /**
     * Koreksi status satu task katering.
     */
    public function adjustCateringTask(
        DailyCateringTask $task,
        string $to,
        string $reason,
        ?int $userId = null
    ): array {
        if (! in_array($to, self::CATERING_STATUSES, true)) {
            throw new \RuntimeException("Status '{$to}' tidak dikenal untuk jadwal katering.");
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new \RuntimeException('Alasan koreksi wajib diisi.');
        }

        if ($task->isPaid()) {
            throw new \RuntimeException('Minggu ini sudah dibayarkan ke vendor. Koreksi ditolak agar laporan keuangan tidak berubah surut.');
        }

        $from = $task->status;

        if ($from === $to) {
            return ['changed' => false, 'from' => $from, 'to' => $to];
        }

        $result = DB::transaction(function () use ($task, $from, $to, $reason, $userId) {
            $task->status = $to;
            $task->save();

            TaskAdjustment::create([
                'task_type' => 'catering',
                'task_id' => $task->id,
                'field' => 'status',
                'from_value' => (string) $from,
                'to_value' => (string) $to,
                'reason' => $reason,
                'user_id' => $userId ?? Auth::id(),
            ]);

            return ['changed' => true, 'from' => $from, 'to' => $to];
        });

        if ($task->contract) {
            $task->contract->syncPaymentStatus();
        }

        return $result;
    }

    /**
     * Peta task_id => jumlah koreksi, untuk badge di tabel.
     * Satu query untuk seluruh halaman (hindari N+1).
     */
    public function adjustmentCounts(string $taskType, array $taskIds): array
    {
        if (empty($taskIds)) {
            return [];
        }

        return TaskAdjustment::query()
            ->where('task_type', $taskType)
            ->whereIn('task_id', $taskIds)
            ->selectRaw('task_id, COUNT(*) as total')
            ->groupBy('task_id')
            ->pluck('total', 'task_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }
}
