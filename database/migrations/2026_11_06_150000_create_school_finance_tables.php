<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1 modul keuangan sekolah: uang MASUK dari orang tua.
 *
 * Kenapa tabel terpisah, bukan menambah kolom ke catering_contracts /
 * transport_contracts: modul katering & armada yang sudah berjalan TIDAK
 * boleh berubah. Semua tabel di sini aditif — nol tabel lama disentuh,
 * sehingga alur pencairan ke vendor/driver tetap utuh.
 *
 * Alur uangnya: ortu bayar FLAT per bulan ke sekolah (harga jual), sekolah
 * bayar vendor/driver sesuai REALISASI (harga kontrak). Selisih = margin
 * sekolah, dipakai antara lain menombok siswa yang belum bayar.
 *
 * Aturan penting: invoice DIBEKUKAN saat diterbitkan (snapshot nama siswa,
 * kelas, harga jual, harga vendor). Kalau admin mengubah harga jual bulan
 * depan, invoice lama tidak boleh ikut berubah — kalau berubah, laporan
 * laba-rugi bulan lalu jadi bohong.
 *
 * Catatan: student_id menunjuk kantin_production.students (database lain,
 * read-only dari sisi koprasi), jadi sengaja TIDAK diberi foreign key.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Harga jual per program, disimpan per periode. Perubahan harga
        //    berlaku ke depan saja; invoice lama memakai snapshot-nya sendiri.
        Schema::create('sell_prices', function (Blueprint $table) {
            $table->id();
            $table->enum('program', ['katering', 'armada']);
            $table->decimal('harga_jual', 10, 2);
            $table->date('berlaku_dari');
            $table->date('berlaku_sampai')->nullable();
            $table->string('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['program', 'berlaku_dari']);
        });

        // 2. Siswa mana mengikuti program apa. Ini yang menjawab pertanyaan
        //    "anak siapa ikut katering" — pertanyaan yang hari ini tidak bisa
        //    dijawab karena catering_contracts tidak menyimpan student_id.
        //    aktif_sampai juga menjadi dasar suspend: invoice bulan depan
        //    tidak digenerate, tapi kontrak & riwayat lama tetap utuh.
        Schema::create('student_programs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->enum('program', ['katering', 'armada']);
            $table->unsignedBigInteger('catering_contract_id')->nullable();
            $table->unsignedBigInteger('transport_contract_id')->nullable();
            $table->date('aktif_dari');
            $table->date('aktif_sampai')->nullable();
            $table->enum('status', ['aktif', 'suspend', 'berhenti'])->default('aktif');
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'program']);
            $table->index(['program', 'status']);
        });

        // 3. Invoice bulanan per siswa. Nama & kelas disalin sebagai snapshot
        //    karena data siswa hidup di kantin dan bisa berubah (naik kelas,
        //    ganti nama) — tagihan bulan lalu harus tetap terbaca apa adanya.
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->unsignedBigInteger('student_id');
            $table->string('student_name');
            $table->string('class_name')->nullable();
            $table->char('periode', 7); // YYYY-MM
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->enum('status', ['draft', 'posted', 'partial', 'paid', 'void'])->default('draft');
            $table->date('due_date');
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Satu siswa hanya boleh punya satu invoice per bulan.
            $table->unique(['student_id', 'periode']);
            $table->index(['periode', 'status']);
        });

        // 4. Rincian invoice per program. unit_price & cost_price adalah
        //    snapshot: margin = (unit_price - cost_price) x qty, dibekukan
        //    supaya laba-rugi bulan lalu tidak berubah saat harga naik.
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->enum('program', ['katering', 'armada']);
            $table->string('keterangan');
            $table->unsignedInteger('qty'); // jumlah hari efektif
            $table->decimal('unit_price', 10, 2); // harga jual ke ortu
            $table->decimal('cost_price', 10, 2)->default(0); // harga vendor/driver
            $table->decimal('subtotal', 12, 2);
            $table->decimal('cost_total', 12, 2)->default(0);
            $table->timestamps();

            $table->index(['invoice_id', 'program']);
        });

        // 5. Uang masuk dari ortu. Boleh lebih dari satu baris (cicilan),
        //    karena status invoice punya 'partial'.
        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamp('paid_at');
            $table->enum('method', ['transfer', 'tunai', 'wallet'])->default('transfer');
            $table->string('reference')->nullable();
            $table->string('proof_path')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'paid_at']);
        });

        // 6. Refund kelebihan bayar. Ditransfer MANUAL oleh sekolah (bukan
        //    otomatis ke wallet), jadi statusnya mencatat perjalanan uangnya
        //    dan bukti TF disimpan untuk audit.
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->string('student_name');
            $table->char('periode', 7);
            $table->enum('program', ['katering', 'armada']);
            $table->unsignedInteger('absent_days')->default(0);
            $table->decimal('unit_price', 10, 2); // harga JUAL, bukan harga vendor
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['dihitung', 'ditransfer', 'selesai', 'void'])->default('dihitung');
            $table->timestamp('transferred_at')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['periode', 'program']);
            $table->index(['student_id', 'periode']);
        });

        // 7. Penanda absen per siswa per tanggal — inilah yang membuat refund
        //    bisa dihitung PASTI. Modul katering hanya menyimpan porsi_final
        //    (angka total) tanpa identitas, jadi "kurang 3 porsi itu anak
        //    siapa" tidak pernah tercatat di sana. Tabel ini menutup celah itu
        //    tanpa mengubah tabel katering/armada.
        Schema::create('student_absences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->enum('program', ['katering', 'armada']);
            $table->date('tanggal');
            $table->string('keterangan')->nullable();
            $table->enum('sumber', ['manual', 'sync'])->default('manual');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Satu anak tidak mungkin absen dua kali di program yang sama
            // pada tanggal yang sama — unique mencegah input ganda.
            $table->unique(['student_id', 'program', 'tanggal']);
            $table->index(['program', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_absences');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('student_programs');
        Schema::dropIfExists('sell_prices');
    }
};
