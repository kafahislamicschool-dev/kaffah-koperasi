@php
    // Lonceng notifikasi: hanya admin yang menerima notifikasi trip selesai.
    $__unreadNotifications = (auth()->check() && auth()->user()->role === 'admin')
        ? auth()->user()->unreadNotifications()->count()
        : 0;

    // Badge menu Tagihan: jumlah tagihan yang belum lunas.
    // Tanpa angka ini admin harus membuka halamannya dulu untuk tahu apakah
    // ada yang perlu dikerjakan — dan kalau tidak ada, dia membuka halaman
    // kosong tanpa alasan.
    $__belumLunas = (auth()->check() && auth()->user()->role === 'admin')
        ? \App\Models\Invoice::whereIn('status', ['posted', 'partial'])->count()
        : 0;
@endphp
<div x-data="{ open: false }" class="flex flex-col w-full md:w-auto md:flex-none">
    
    <!-- ========================================== -->
    <!-- MOBILE TOP BAR -->
    <!-- ========================================== -->
    <div class="md:hidden flex justify-between items-center bg-[#138ecb] p-4 text-white shadow-md z-20 relative">
        <div class="font-bold text-xl flex items-center gap-2">
            <div class="w-8 h-8 bg-white rounded-full flex items-center justify-center text-[#138ecb]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path></svg>
            </div>
            Koperasi
        </div>
        <div class="flex items-center gap-1">
        @if(auth()->check() && auth()->user()->role === 'admin')
            <a href="{{ route('admin.notifications.index') }}" class="relative p-2 text-white focus:outline-none" aria-label="Notifikasi">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                @if($__unreadNotifications > 0)
                    <span class="absolute top-1 right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-[10px] font-bold flex items-center justify-center">{{ $__unreadNotifications > 9 ? '9+' : $__unreadNotifications }}</span>
                @endif
            </a>
        @endif
        <button @click="open = ! open" class="text-white focus:outline-none">
            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MOBILE MENU DROPDOWN -->
    <!-- ========================================== -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden md:hidden bg-[#107dac] text-white shadow-inner">
        @php
            $dashboardRoute = 'admin.dashboard';
            if (auth()->user()->role === 'vendor') $dashboardRoute = 'vendor.dashboard';
            if (auth()->user()->role === 'driver') $dashboardRoute = 'driver.dashboard';
        @endphp
        
        <div class="pt-2 pb-3 space-y-1 px-4">
            <a href="{{ route($dashboardRoute) }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Dashboard</a>
            
            @if(auth()->user()->role === 'admin')
                <div class="mt-3 text-[10px] font-bold text-blue-300 uppercase tracking-wider">Data &amp; Pengaturan</div>
                <a href="{{ route('users.index') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Manajemen Pengguna</a>
                <a href="{{ route('students.index') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Master Data Siswa</a>
                <a href="{{ route('admin.calendar.index') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Kalender Akademik</a>
                <div class="mt-3 text-[10px] font-bold text-blue-300 uppercase tracking-wider">Layanan Siswa</div>
                <a href="{{ route('admin.contracts.index') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Manajemen Katering</a>
                <a href="{{ route('admin.transports.index') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Armada Jemputan</a>
                <div class="mt-3 text-[10px] font-bold text-blue-300 uppercase tracking-wider">Keuangan</div>
                <a href="{{ route('admin.finance.prices') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Pengaturan Harga</a>
                <a href="{{ route('admin.finance.programs') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Pendaftaran Program</a>
                <a href="{{ route('admin.finance.invoices') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Tagihan Orang Tua @if($__belumLunas > 0)<span class="ml-2 px-1.5 py-0.5 rounded-full bg-red-500 text-white text-[10px] font-bold">{{ $__belumLunas }}</span>@endif</a>
                <a href="{{ route('admin.finance.absences') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Absensi &amp; Refund</a>
                <a href="{{ route('admin.finance.revenue') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Dashboard Pendapatan</a>
            @endif

            <!-- Menu Vendor -->
            @if(auth()->user()->role === 'vendor')
                <a href="{{ route('vendor.tasks.index') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Jadwal & Menu</a>
            @endif
            
            <!-- Menu Driver -->
            @if(auth()->user()->role === 'driver')
                <a href="{{ route('driver.dashboard') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Jadwal Pengantaran</a>
            @endif
        </div>
        
        <div class="pt-4 pb-1 border-t border-blue-400/50">
            <div class="px-4">
                <div class="font-medium text-base">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-blue-200">{{ Auth::user()->email }}</div>
            </div>
            <div class="mt-3 space-y-2 px-4 mb-3">
                <a href="{{ route('profile.edit') }}" class="block w-full text-left py-2 text-white font-bold hover:text-blue-200 transition-colors">
                    Pengaturan Profil
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left py-2 text-red-300 font-bold hover:text-red-100 transition-colors">
                        Logout Sistem
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- DESKTOP SIDEBAR -->
    <!-- ========================================== -->
    <nav class="hidden md:flex flex-col w-64 h-screen fixed top-0 left-0 bg-[#138ecb] text-white shadow-xl z-10">
        
        <!-- Sidebar Header / Logo -->
        <div class="flex items-center justify-center h-20 border-b border-blue-400/50 px-4">
            <div class="flex items-center gap-3 w-full justify-center">
                <div class="w-10 h-10 bg-white rounded flex items-center justify-center text-[#138ecb]">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </div>
                <span class="text-xl font-bold tracking-wide">Koperasi</span>
            </div>
        </div>

        <!-- Sidebar Links -->
        <div class="flex-1 overflow-y-auto py-4 px-3 flex flex-col gap-0.5">
            <div class="text-xs font-bold text-blue-200 uppercase tracking-wider mb-2">Menu Utama</div>
            
            <a href="{{ route($dashboardRoute) }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('*.dashboard') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-bold transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Dashboard
            </a>

            @if(auth()->user()->role === 'admin')
            
            <!-- Manajemen Pengguna -->
            <div class="mt-3 mb-0.5 px-2 text-[10px] font-bold text-blue-200 uppercase tracking-wider">Data &amp; Pengaturan</div>

            <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('users.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                Manajemen Pengguna
            </a>

            <!-- Master Data Siswa -->
            <a href="{{ route('students.index') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('students.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                Master Data Siswa
            </a>

            <a href="{{ route('admin.calendar.index') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('admin.calendar.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                Kalender Akademik
            </a>

            <div class="mt-3 mb-0.5 px-2 text-[10px] font-bold text-blue-200 uppercase tracking-wider">Layanan Siswa</div>

            <a href="{{ route('admin.contracts.index') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('admin.contracts.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                Manajemen Katering
            </a>

            <a href="{{ route('admin.transports.index') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('admin.transports.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"></path></svg>
                Armada Jemputan
            </a>

            <div class="mt-3 mb-0.5 px-2 text-[10px] font-bold text-blue-200 uppercase tracking-wider">Keuangan</div>

            <a href="{{ route('admin.finance.prices') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('admin.finance.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                Pengaturan Harga
            </a>

            <a href="{{ route('admin.finance.programs') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('admin.finance.programs*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                Pendaftaran Program
            </a>

            <a href="{{ route('admin.finance.invoices') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('admin.finance.invoices*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                Tagihan Orang Tua
                @if($__belumLunas > 0)
                    <span class="ml-auto min-w-[20px] h-5 px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center">{{ $__belumLunas }}</span>
                @endif
            </a>

            <a href="{{ route('admin.finance.absences') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('admin.finance.absences*') || request()->routeIs('admin.finance.refunds*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                Absensi &amp; Refund
            </a>

            <a href="{{ route('admin.finance.revenue') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('admin.finance.revenue*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
                Dashboard Pendapatan
            </a>
            @endif

            <!-- Menu Vendor -->
            @if(auth()->user()->role === 'vendor')
            <a href="{{ route('vendor.tasks.index') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('vendor.tasks.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                Jadwal & Menu
            </a>
            @endif
            
            <!-- Menu Driver -->
            @if(auth()->user()->role === 'driver')
            <a href="{{ route('driver.dashboard') }}" class="flex items-center gap-3 px-4 py-2 mt-1 {{ request()->routeIs('driver.dashboard') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"></path></svg>
                Jadwal Pengantaran
            </a>
            @endif
        </div>

        <!-- Sidebar Footer / User Profile & Logout -->
        <div class="p-3 border-t border-blue-400/50 bg-[#107dac]">
            <div class="flex items-center gap-2 mb-2 px-1">
                <div class="w-9 h-9 shrink-0 rounded bg-white text-[#138ecb] font-bold flex items-center justify-center uppercase shadow-sm">
                    {{ substr(Auth::user()->name, 0, 1) }}
                </div>
                <div class="overflow-hidden min-w-0">
                    <div class="font-bold text-xs truncate">{{ Auth::user()->name }}</div>
                    <div class="text-[10px] text-blue-200 capitalize">{{ Auth::user()->role }}</div>
                </div>
            </div>

            {{-- Tombol footer dibuat satu baris ikon. Sebelumnya tiga tombol
                 bertumpuk setinggi ~150px dan itu yang mendorong menu di atas
                 keluar layar; admin harus scroll sidebar untuk melihat menu
                 keuangan. Ikon tetap bisa ditekan, labelnya ada di title. --}}
            <div class="flex items-center gap-1.5">
                @if(auth()->check() && auth()->user()->role === 'admin')
                <a href="{{ route('admin.notifications.index') }}" title="Notifikasi"
                   class="relative flex-1 h-9 flex items-center justify-center bg-white/15 hover:bg-white/25 border border-white/30 rounded-md text-white transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.65V4a2 2 0 10-4 0v1.35A6.002 6.002 0 006 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                    @if($__unreadNotifications > 0)
                        <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-500 text-white text-[9px] font-bold flex items-center justify-center">{{ $__unreadNotifications > 9 ? '9+' : $__unreadNotifications }}</span>
                    @endif
                </a>
                @endif

                <a href="{{ route('profile.edit') }}" title="Profil & Sandi"
                   class="flex-1 h-9 flex items-center justify-center bg-white hover:bg-gray-100 rounded-md text-[#138ecb] transition-colors shadow">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="flex-1">
                    @csrf
                    <button type="submit" title="Keluar"
                            class="w-full h-9 flex items-center justify-center bg-red-500 hover:bg-red-600 rounded-md text-white transition-colors shadow">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                    </button>
                </form>
            </div>
        </div>
        
    </nav>
</div>