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
        
        // Route untuk Manajemen Pengguna (CRUD Vendor & Driver)
        Route::resource('users', UserController::class);
        
    });

    // ==========================================
    // 2. ROUTE UNTUK VENDOR KATERING
    // ==========================================
    Route::middleware('role:vendor')->prefix('vendor')->group(function () {
        
        Route::get('/dashboard', function () {
            return view('dashboard');
        })->name('vendor.dashboard');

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