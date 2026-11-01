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
            
        // Update Porsi Task Harian (Admin) -> Ini penawar error 404 nya bro!
        Route::put('tasks/{taskId}', [\App\Http\Controllers\Admin\CateringContractController::class, 'updateTask'])
            ->name('admin.tasks.update');

        // QC Menu Katering (Admin)
        Route::put('tasks/{taskId}/review', [\App\Http\Controllers\Admin\CateringContractController::class, 'reviewMenu'])
            ->name('admin.tasks.review');
        
        // Route untuk Manajemen Pengguna (CRUD Vendor & Driver)
        Route::resource('users', UserController::class);

        // Route Master Data Siswa (Read-Only)
        Route::get('students', [\App\Http\Controllers\Admin\StudentController::class, 'index'])->name('students.index');
        
    });

    // ==========================================
    // 2. ROUTE UNTUK VENDOR KATERING
    // ==========================================
    Route::middleware('role:vendor')->prefix('vendor')->group(function () {
        
        Route::get('/dashboard', function () {
            return view('dashboard');
        })->name('vendor.dashboard');

        // Route CRUD Paket Katering
        Route::resource('packages', \App\Http\Controllers\Vendor\CateringPackageController::class)
            ->names('vendor.packages')
            ->except(['create', 'show', 'edit']);

        // Route Penugasan Katering Harian (Input Menu)
        Route::get('tasks', [\App\Http\Controllers\Vendor\CateringTaskController::class, 'index'])->name('vendor.tasks.index');
        Route::put('tasks/{id}/menu', [\App\Http\Controllers\Vendor\CateringTaskController::class, 'submitMenu'])->name('vendor.tasks.submit-menu');
    });

    // ==========================================
    // 3. ROUTE UNTUK DRIVER
    // ==========================================
    Route::middleware('role:driver')->prefix('driver')->group(function () {
        
        Route::get('/dashboard', function () {
            return view('dashboard');
        })->name('driver.dashboard');

    });

    // ==========================================
    // ROUTE PROFIL (Bisa diakses semua user yang login)
    // ==========================================
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    
    // Ini route baru untuk update detail operasional Vendor/Driver
    Route::patch('/profile/detail', [ProfileController::class, 'updateDetail'])->name('profile.updateDetail');
    
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';