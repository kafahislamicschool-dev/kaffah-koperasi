<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // Arahkan pengunjung langsung ke halaman login
    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    
    // ==========================================
    // 1. ROUTE UNTUK ADMIN
    // ==========================================
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        
        Route::get('/dashboard', function () {
            return view('dashboard'); 
        })->name('admin.dashboard');

        // Master Data Kalender Akademik (Admin)
        Route::resource('calendar', \App\Http\Controllers\Admin\AcademicCalendarController::class)
            ->names('admin.calendar')
            ->only(['index', 'store', 'destroy']);

        // Manajemen Kontrak Katering (Otomatisasi)
        Route::resource('contracts', \App\Http\Controllers\Admin\CateringContractController::class)
            ->names('admin.contracts')
            ->except(['create', 'edit']);
            
        // Upload Bukti Transfer & Tandai Lunas (Route Baru)
        Route::post('contracts/{id}/pay', [\App\Http\Controllers\Admin\CateringContractController::class, 'markAsPaid'])
            ->name('admin.contracts.pay');
            
        // Update Porsi Task Harian (Admin) - Penawar error 404 & Sistem Cut-Off Waktu
        Route::put('tasks/{taskId}', [\App\Http\Controllers\Admin\CateringContractController::class, 'updateTask'])
            ->name('admin.tasks.update');

        // QC Menu Katering (Admin) - Approval/Revisi
        Route::put('tasks/{taskId}/review', [\App\Http\Controllers\Admin\CateringContractController::class, 'reviewMenu'])
            ->name('admin.tasks.review');
        
        // Manajemen Pengguna (CRUD Vendor & Driver)
        Route::resource('users', UserController::class);

        // Master Data Siswa (Read-Only)
        Route::get('students', [\App\Http\Controllers\Admin\StudentController::class, 'index'])
            ->name('students.index');

        // Rute Manajemen Kontrak Jemputan (Admin)
        Route::resource('transports', \App\Http\Controllers\Admin\TransportContractController::class)
            ->names('admin.transports')
            ->except(['create', 'edit']);
            
        // Rute Intervensi Admin (Tandai Tidak Masuk)
        Route::put('transports/tasks/{taskId}', [\App\Http\Controllers\Admin\TransportContractController::class, 'updateTask'])
            ->name('admin.transports.tasks.update');
            
        // Rute Bayar Gaji/Tagihan Driver
        Route::post('transports/{id}/pay', [\App\Http\Controllers\Admin\TransportContractController::class, 'markAsPaid'])
            ->name('admin.transports.pay');
    });


    // ==========================================
    // 2. ROUTE UNTUK VENDOR KATERING
    // ==========================================
    Route::middleware('role:vendor')->prefix('vendor')->group(function () {
        
        Route::get('/dashboard', function () {
            return view('dashboard');
        })->name('vendor.dashboard');

        // Penugasan Katering Harian (Input Menu)
        Route::get('tasks', [\App\Http\Controllers\Vendor\CateringTaskController::class, 'index'])
            ->name('vendor.tasks.index');
            
        Route::put('tasks/{id}/menu', [\App\Http\Controllers\Vendor\CateringTaskController::class, 'submitMenu'])
            ->name('vendor.tasks.submit-menu');
    });


    // ==========================================
    // 3. ROUTE UNTUK DRIVER
    // ==========================================
    Route::middleware('role:driver')->prefix('driver')->group(function () {
        
        // Tampilan Dashboard Utama Driver
        Route::get('/dashboard', [\App\Http\Controllers\Driver\TransportDashboardController::class, 'index'])
            ->name('driver.dashboard');

        // Tombol Update Status Antar/Jemput
        Route::put('/transports/{taskId}/status', [\App\Http\Controllers\Driver\TransportDashboardController::class, 'updateStatus'])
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