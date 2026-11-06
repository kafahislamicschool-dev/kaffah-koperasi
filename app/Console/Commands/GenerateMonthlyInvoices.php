<?php

namespace App\Console\Commands;

use App\Services\InvoiceGenerator;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Throwable;

/**
 * Menerbitkan tagihan bulanan secara otomatis.
 *
 * Kenapa dijadwalkan: tagihan yang lupa diterbitkan tidak menimbulkan error
 * apa pun — tidak ada yang merah, tidak ada yang gagal. Yang terjadi hanya
 * satu hal: uang tidak masuk, dan baru ketahuan saat tutup buku. Karena itu
 * penerbitan harus jalan sendiri, bukan bergantung pada ada orang yang ingat.
 *
 * Kenapa DRY-RUN secara default: command ini menulis baris tagihan ke data
 * produksi. Kalau dijalankan manual tanpa sengaja pada periode yang salah,
 * yang dihasilkan adalah tagihan palsu yang harus dibatalkan satu per satu.
 * Jadi tanpa `--apply`, command hanya melaporkan apa yang AKAN dibuat.
 *
 * Idempoten: InvoiceGenerator melewati siswa yang sudah punya tagihan pada
 * periode tersebut, jadi aman dijalankan berkali-kali.
 */
class GenerateMonthlyInvoices extends Command
{
    protected $signature = 'koprasi:invoice-generate
                            {--apply : Benar-benar terbitkan tagihan (tanpa ini hanya pratinjau)}
                            {--periode= : Periode tagihan (Y-m), default bulan berjalan}
                            {--bulan-depan : Terbitkan untuk bulan depan, bukan bulan berjalan}';

    protected $description = 'Terbitkan tagihan bulanan untuk semua siswa aktif (dry-run default)';

    public function handle(InvoiceGenerator $generator): int
    {
        $acuan = Carbon::today('Asia/Jakarta');

        if ($this->option('bulan-depan')) {
            $acuan = $acuan->addMonthNoOverflow();
        }

        $periode = $this->option('periode') ?: $acuan->format('Y-m');

        // Tolak format yang tidak valid SEBELUM menyentuh data. Tanpa guard
        // ini, salah ketik seperti "2026-13" akan lolos ke generator dan
        // menghasilkan tagihan dengan periode yang tidak pernah ada.
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            $this->error("Periode tidak valid: {$periode}. Gunakan format Y-m, misalnya 2026-11.");

            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');

        $this->info(($apply ? 'MENERBITKAN' : 'PRATINJAU')." tagihan periode {$periode}");

        try {
            $hasil = $generator->generate($periode, null, ! $apply);
        } catch (Throwable $e) {
            // Kegagalan dicatat lengkap ke log, bukan ditelan. Scheduler
            // menjalankan ini tanpa pengawasan, jadi log adalah satu-satunya
            // jejak kalau suatu hari ada bulan yang bolong.
            $this->error('Gagal menerbitkan: '.$e->getMessage());
            logger()->error('invoice-generate gagal', [
                'periode' => $periode,
                'apply' => $apply,
                'pesan' => $e->getMessage(),
            ]);

            return self::FAILURE;
        }

        $dibuat = (int) ($hasil['created'] ?? 0);
        $dilewati = (int) ($hasil['skipped'] ?? 0);
        $tanpaHarga = $hasil['tanpa_harga'] ?? [];

        $this->line("  dibuat   : {$dibuat}");
        $this->line("  dilewati : {$dilewati}");

        if (! empty($tanpaHarga)) {
            // Peringatan ini penting: tanpa harga jual, tagihan tetap terbit
            // tapi marginnya nol. Bukan error, tapi admin harus tahu.
            $this->warn('  tanpa harga jual: '.count($tanpaHarga).' siswa');
            foreach (array_slice($tanpaHarga, 0, 10) as $nama) {
                $this->line("    - {$nama}");
            }
        }

        if (! $apply) {
            $this->comment('Pratinjau saja. Tambahkan --apply untuk benar-benar menerbitkan.');
        }

        return self::SUCCESS;
    }
}
