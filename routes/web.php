<?php

use App\Http\Controllers\Admin\AcademicCalendarController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CateringContractController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TransportContractController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\SellPriceController;
use App\Http\Controllers\Admin\StudentProgramController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\AbsenceController;
use App\Http\Controllers\Admin\RevenueController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\Driver\TransportDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Vendor\CateringTaskController;
use App\Http\Controllers\Vendor\VendorDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // Arahkan pengunjung langsung ke halaman login
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {

    // Bukti transfer: disk privat, diakses hanya lewat sini. Controller
    // mengecek kepemilikan (admin bebas; vendor/driver hanya file miliknya).
    Route::get('payments/{type}/{id}/proof', [PaymentProofController::class, 'show'])
        ->where('type', 'katering|armada')
        ->name('payments.proof');

    // ==========================================
    // 1. ROUTE UNTUK ADMIN
    // ==========================================
    Route::middleware('role:admin')->prefix('admin')->group(function () {

        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('admin.dashboard');

        // Master Data Kalender Akademik (Admin)
        // Pratinjau dampak didaftarkan SEBELUM resource supaya tidak tertelan
        // route wildcard `calendar/{calendar}`.
        Route::post('calendar/preview', [AcademicCalendarController::class, 'preview'])
            ->name('admin.calendar.preview');

        Route::resource('calendar', AcademicCalendarController::class)
            ->names('admin.calendar')
            ->only(['index', 'store', 'destroy']);

        // Export Master Seluruh Kontrak Katering (ditempatkan sebelum resource)
        Route::get('contracts/export-all/xlsx', [CateringContractController::class, 'exportAllXlsx'])
            ->name('admin.contracts.export-all.xlsx');
        Route::get('contracts/export-all/csv', [CateringContractController::class, 'exportAllCsv'])
            ->name('admin.contracts.export-all.csv');

        // Manajemen Kontrak Katering (Otomatisasi)
        Route::resource('contracts', CateringContractController::class)
            ->names('admin.contracts')
            ->except(['create', 'edit']);

        // Upload Bukti Transfer & Tandai Lunas (Route Baru)
        Route::post('contracts/{id}/pay', [CateringContractController::class, 'markAsPaid'])
            ->name('admin.contracts.pay');

        // Update Porsi Task Harian (Admin) - Penawar error 404 & Sistem Cut-Off Waktu
        Route::put('tasks/{taskId}', [CateringContractController::class, 'updateTask'])
            ->name('admin.tasks.update');

        // QC Menu Katering (Admin) - Approval/Revisi
        Route::put('tasks/{taskId}/review', [CateringContractController::class, 'reviewMenu'])
            ->name('admin.tasks.review');

        // Export Rekap Kontrak Katering (XLSX & CSV)
        Route::get('contracts/{id}/export-xlsx', [CateringContractController::class, 'exportXlsx'])
            ->name('admin.contracts.export.xlsx');
        Route::get('contracts/{id}/export-csv', [CateringContractController::class, 'exportCsv'])
            ->name('admin.contracts.export.csv');

        // Manajemen Pengguna (CRUD Vendor & Driver)
        Route::resource('users', UserController::class);

        // Master Data Siswa (Read-Only)
        Route::get('students', [StudentController::class, 'index'])
            ->name('students.index');

        // Rute Export Data Kontrak Transport (Seluruh & Per-Kontrak)
        Route::get('transports/export-all/xlsx', [TransportContractController::class, 'exportAllXlsx'])
            ->name('admin.transports.export-all.xlsx');
        Route::get('transports/export-all/csv', [TransportContractController::class, 'exportAllCsv'])
            ->name('admin.transports.export-all.csv');
        Route::get('transports/{id}/export-xlsx', [TransportContractController::class, 'exportXlsx'])
            ->name('admin.transports.export.xlsx');
        Route::get('transports/{id}/export-csv', [TransportContractController::class, 'exportCsv'])
            ->name('admin.transports.export.csv');

        // Rute Manajemen Kontrak Jemputan (Admin)
        Route::resource('transports', TransportContractController::class)
            ->names('admin.transports')
            ->except(['create', 'edit']);

        // Rute Intervensi Admin (Tandai Tidak Masuk)
        Route::put('transports/tasks/{taskId}', [TransportContractController::class, 'updateTask'])
            ->name('admin.transports.tasks.update');

        // Lonceng notifikasi admin (trip selesai oleh driver)
        Route::get('notifications', [NotificationController::class, 'index'])
            ->name('admin.notifications.index');
        Route::get('notifications/{id}/read', [NotificationController::class, 'read'])
            ->name('admin.notifications.read');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])
            ->name('admin.notifications.read-all');

        // Rute Bayar Gaji/Tagihan Driver
        Route::post('transports/{id}/pay', [TransportContractController::class, 'markAsPaid'])
            ->name('admin.transports.pay');

        // Lampirkan ulang bukti transfer pada pencairan yang sudah tercatat
        // (mis. baris lama tanpa file nyata akibat upload gagal senyap).
        Route::post('transports/payments/{paymentId}/proof', [TransportContractController::class, 'attachProof'])
            ->name('admin.transports.attach-proof');

        // ==========================================
        // KEUANGAN SEKOLAH (uang masuk dari orang tua)
        // Modul terpisah dari katering & armada: hanya membaca kontrak
        // sebagai sumber biaya, tidak pernah mengubahnya.
        // ==========================================
        Route::get('finance/prices', [SellPriceController::class, 'index'])
            ->name('admin.finance.prices');
        Route::post('finance/prices', [SellPriceController::class, 'store'])
            ->name('admin.finance.prices.store');
        Route::delete('finance/prices/{id}', [SellPriceController::class, 'destroy'])
            ->name('admin.finance.prices.destroy');

        // Pendaftaran siswa ke program (katering tidak menyimpan student_id,
        // jadi pendaftaran manual inilah yang membuat tagihan per siswa mungkin)
        Route::get('finance/programs', [StudentProgramController::class, 'index'])
            ->name('admin.finance.programs');
        Route::post('finance/programs', [StudentProgramController::class, 'store'])
            ->name('admin.finance.programs.store');
        Route::post('finance/programs/import-kelas', [StudentProgramController::class, 'storeKelas'])
            ->name('admin.finance.programs.import-kelas');

        Route::post('finance/programs/import-armada', [StudentProgramController::class, 'importArmada'])
            ->name('admin.finance.programs.import-armada');
        Route::post('finance/programs/{id}/stop', [StudentProgramController::class, 'stop'])
            ->name('admin.finance.programs.stop');

        // Tagihan bulanan ke orang tua (invoice + pembayaran + refund)
        Route::get('finance/invoices', [InvoiceController::class, 'index'])
            ->name('admin.finance.invoices');
        Route::post('finance/invoices/generate', [InvoiceController::class, 'generate'])
            ->name('admin.finance.invoices.generate');
        // Rekap CSV untuk tutup buku / dikirim ke kepala sekolah
        Route::get('finance/invoices/export', [InvoiceController::class, 'exportCsv'])
            ->name('admin.finance.invoices.export');

        Route::get('finance/invoices/{id}', [InvoiceController::class, 'show'])
            ->name('admin.finance.invoices.show');

        // Versi cetak untuk diserahkan ke orang tua (tanpa harga vendor)
        Route::get('finance/invoices/{id}/print', [InvoiceController::class, 'print'])
            ->name('admin.finance.invoices.print');
        Route::post('finance/invoices/{id}/pay', [InvoiceController::class, 'storePayment'])
            ->name('admin.finance.invoices.pay');
        Route::get('finance/refund-preview', [InvoiceController::class, 'hitungRefund'])
            ->name('admin.finance.refund-preview');

        // Absensi siswa + refund (hitung -> transfer manual -> selesai)
        Route::get('finance/absences', [AbsenceController::class, 'index'])
            ->name('admin.finance.absences');
        Route::post('finance/absences', [AbsenceController::class, 'store'])
            ->name('admin.finance.absences.store');
        Route::delete('finance/absences/{id}', [AbsenceController::class, 'destroy'])
            ->name('admin.finance.absences.destroy');
        Route::post('finance/absences/sync-armada', [AbsenceController::class, 'syncArmada'])
            ->name('admin.finance.absences.sync');
        Route::post('finance/absences/refund', [AbsenceController::class, 'storeRefund'])
            ->name('admin.finance.absences.refund');
        Route::post('finance/refunds/{id}/transfer', [AbsenceController::class, 'transfer'])
            ->name('admin.finance.refunds.transfer');
        Route::post('finance/refunds/{id}/selesai', [AbsenceController::class, 'selesai'])
            ->name('admin.finance.refunds.selesai');
        Route::get('finance/refunds/{id}/proof', [AbsenceController::class, 'proof'])
            ->name('admin.finance.refunds.proof');

        // Dashboard pendapatan: masuk, piutang, aging, laba-rugi, suspend
        Route::get('finance/revenue', [RevenueController::class, 'index'])
            ->name('admin.finance.revenue');
    });

    // ==========================================
    // 2. ROUTE UNTUK VENDOR KATERING
    // ==========================================
    Route::middleware('role:vendor')->prefix('vendor')->group(function () {

        Route::get('/dashboard', [VendorDashboardController::class, 'index'])
            ->name('vendor.dashboard');

        // Penugasan Katering Harian (Input Menu)
        Route::get('tasks', [CateringTaskController::class, 'index'])
            ->name('vendor.tasks.index');

        Route::put('tasks/{id}/menu', [CateringTaskController::class, 'submitMenu'])
            ->name('vendor.tasks.submit-menu');
    });

    // ==========================================
    // 3. ROUTE UNTUK DRIVER
    // ==========================================
    Route::middleware('role:driver')->prefix('driver')->group(function () {

        // Tampilan Dashboard Utama Driver
        Route::get('/dashboard', [TransportDashboardController::class, 'index'])
            ->name('driver.dashboard');

        // Tombol Update Status Antar/Jemput
        Route::put('/transports/{taskId}/status', [TransportDashboardController::class, 'updateStatus'])
            ->name('driver.transports.status');

    });

    // ==========================================
    // 4. ROUTE PROFIL GLOBAL (Diakses semua role)
    // ==========================================
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Route khusus untuk update detail operasional Vendor (termasuk Data Rekening Bank)
    Route::patch('/profile/detail', [ProfileController::class, 'updateDetail'])->name('profile.updateDetail');

    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
