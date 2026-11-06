<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\SellPrice;
use App\Models\StudentProgram;
use App\Support\SchoolFinance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Menerbitkan invoice bulanan dari pendaftaran program siswa.
 *
 * Kenapa dipisah dari controller: penerbitan ini juga dijalankan oleh
 * scheduler tiap awal bulan. Kalau logikanya menempel di controller,
 * cron dan tombol manual akan menulis dengan cara berbeda — dan itu
 * sumber tagihan ganda yang paling sering terjadi.
 *
 * Sifat operasi ini IDEMPOTEN: siswa yang sudah punya invoice pada
 * periode yang sama akan dilewati, bukan ditagih dua kali.
 */
class InvoiceGenerator
{
    /**
     * Terbitkan invoice satu periode untuk semua siswa aktif.
     *
     * @return array{created:int, skipped:int, tanpa_harga:array<string>, errors:array<string>}
     */
    public function generate(string $periode, ?int $userId = null, bool $dryRun = false): array
    {
        $hasil = [
            'created' => 0,
            'skipped' => 0,
            'tanpa_harga' => [],
            'errors' => [],
            'total_nilai' => 0.0,
        ];

        $programs = StudentProgram::with(['student', 'cateringContract', 'transportContract'])
            ->aktifPada($periode)
            ->get()
            ->groupBy('student_id');

        foreach ($programs as $studentId => $rows) {
            $student = $rows->first()->student;
            if (! $student) {
                $hasil['errors'][] = 'Siswa #'.$studentId.' tidak ditemukan di database kantin.';
                continue;
            }

            // Idempoten: satu invoice per siswa per periode.
            $sudahAda = Invoice::where('student_id', $studentId)
                ->where('periode', $periode)
                ->where('status', '!=', 'void')
                ->exists();

            if ($sudahAda) {
                $hasil['skipped']++;
                continue;
            }

            $items = [];
            foreach ($rows as $sp) {
                $baris = SchoolFinance::hitungBaris($sp, $periode);
                if ($baris === null) {
                    $hasil['errors'][] = 'Kontrak untuk siswa #'.$studentId.' program '.$sp->program.' tidak lengkap.';
                    continue;
                }

                // Tanpa harga jual, tagihan akan memakai harga vendor dan
                // margin jadi nol tanpa admin sadar. Lebih baik dilaporkan.
                if (SellPrice::forDate($sp->program, $periode.'-01') === null) {
                    $hasil['tanpa_harga'][] = $sp->program;
                }

                $items[] = $baris;
            }

            if (empty($items)) {
                continue;
            }

            $total = array_sum(array_column($items, 'subtotal'));
            $totalCost = array_sum(array_column($items, 'cost_total'));
            $hasil['total_nilai'] += $total;

            if ($dryRun) {
                $hasil['created']++;
                continue;
            }

            DB::transaction(function () use ($items, $student, $studentId, $periode, $total, $totalCost, $userId) {
                $invoice = Invoice::create([
                    'invoice_number' => $this->nomorBerikutnya($periode),
                    'student_id' => $studentId,
                    'student_name' => $student->nama_lengkap,
                    'class_name' => $student->kelas,
                    'periode' => $periode,
                    'total' => $total,
                    'total_cost' => $totalCost,
                    'status' => 'posted',
                    'due_date' => Carbon::parse($periode.'-01')->endOfMonth()->toDateString(),
                    'posted_at' => now(),
                    'created_by' => $userId,
                ]);

                foreach ($items as $it) {
                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'program' => $it['program'],
                        'keterangan' => $it['keterangan'],
                        'qty' => $it['qty'],
                        'unit_price' => $it['unit_price'],
                        'cost_price' => $it['cost_price'],
                        'subtotal' => $it['subtotal'],
                        'cost_total' => $it['cost_total'],
                    ]);
                }
            });

            $hasil['created']++;
        }

        $hasil['tanpa_harga'] = array_values(array_unique($hasil['tanpa_harga']));

        return $hasil;
    }

    /**
     * Nomor invoice berurutan per bulan: INV/2026-11/0001.
     * Dihitung di dalam transaksi pemanggil supaya dua proses bersamaan
     * tidak menghasilkan nomor kembar.
     */
    private function nomorBerikutnya(string $periode): string
    {
        $prefix = 'INV/'.$periode.'/';

        $terakhir = Invoice::where('periode', $periode)
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $urut = 1;
        if ($terakhir) {
            $urut = (int) substr($terakhir, strlen($prefix)) + 1;
        }

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
