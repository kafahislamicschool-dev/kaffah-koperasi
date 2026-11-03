<div x-data="{ open: false }" class="flex flex-col md:flex-none">
    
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
        <button @click="open = ! open" class="text-white focus:outline-none">
            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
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
                <div x-data="{ userMenuOpen: {{ request()->routeIs('users.*', 'students.*') ? 'true' : 'false' }} }">
                    <button @click="userMenuOpen = !userMenuOpen" class="w-full flex justify-between items-center py-2 font-semibold text-white hover:text-blue-200 transition-colors">
                        Manajemen Pengguna
                        <svg :class="{'rotate-180': userMenuOpen}" class="w-4 h-4 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    <div x-show="userMenuOpen" class="pl-4 space-y-1 mt-1 border-l-2 border-blue-400/30">
                        <a href="{{ route('users.index') }}" class="block py-1 text-sm font-medium text-blue-100 hover:text-white transition-colors">Data Admin/Vendor/Driver</a>
                        <a href="{{ route('students.index') }}" class="block py-1 text-sm font-medium text-blue-100 hover:text-white transition-colors">Master Data Siswa</a>
                    </div>
                </div>
                <a href="{{ route('admin.calendar.index') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Kalender Akademik</a>
                <a href="{{ route('admin.contracts.index') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Manajemen Kontrak</a>
            @endif

            <!-- Menu Vendor (Versi Mobile Text Only) -->
            @if(auth()->user()->role === 'vendor')
                <a href="{{ route('vendor.tasks.index') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Jadwal & Menu</a>
            @endif
            
            <!-- Menu Driver (Versi Mobile) -->
            @if(auth()->user()->role === 'driver')
                <a href="#" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Jadwal Pengantaran</a>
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
        <div class="flex-1 overflow-y-auto py-6 px-4 flex flex-col gap-2">
            <div class="text-xs font-bold text-blue-200 uppercase tracking-wider mb-2">Menu Utama</div>
            
            <a href="{{ route($dashboardRoute) }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('*.dashboard') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-bold transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Dashboard
            </a>

            @if(auth()->user()->role === 'admin')
            
            <!-- Dropdown Manajemen Pengguna -->
            <div x-data="{ userMenuOpen: {{ request()->routeIs('users.*', 'students.*') ? 'true' : 'false' }} }" class="mt-1">
                <button @click="userMenuOpen = !userMenuOpen" class="w-full flex items-center justify-between px-4 py-3 {{ request()->routeIs('users.*', 'students.*') ? 'bg-blue-700/50 text-white' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                        Manajemen Pengguna
                    </div>
                    <svg :class="{'rotate-180': userMenuOpen}" class="w-4 h-4 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>
                
                <div x-show="userMenuOpen" x-collapse class="pl-11 pr-4 space-y-1 mt-1">
                    <a href="{{ route('users.index') }}" class="block py-2 text-sm {{ request()->routeIs('users.*') ? 'font-bold text-white' : 'font-medium text-blue-200 hover:text-white' }} transition-colors relative before:content-[''] before:absolute before:left-[-12px] before:top-1/2 before:-translate-y-1/2 before:w-1.5 before:h-1.5 before:rounded-full {{ request()->routeIs('users.*') ? 'before:bg-white' : 'before:bg-blue-400' }}">
                        Admin, Vendor & Driver
                    </a>
                    <a href="{{ route('students.index') }}" class="block py-2 text-sm {{ request()->routeIs('students.*') ? 'font-bold text-white' : 'font-medium text-blue-200 hover:text-white' }} transition-colors relative before:content-[''] before:absolute before:left-[-12px] before:top-1/2 before:-translate-y-1/2 before:w-1.5 before:h-1.5 before:rounded-full {{ request()->routeIs('students.*') ? 'before:bg-white' : 'before:bg-blue-400' }}">
                        Master Data Siswa
                    </a>
                </div>
            </div>

            <a href="{{ route('admin.calendar.index') }}" class="flex items-center gap-3 px-4 py-3 mt-1 {{ request()->routeIs('admin.calendar.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                Kalender Akademik
            </a>

            <a href="{{ route('admin.contracts.index') }}" class="flex items-center gap-3 px-4 py-3 mt-1 {{ request()->routeIs('admin.contracts.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                Manajemen Kontrak
            </a>
            @endif

            <!-- Menu Vendor (Versi Desktop Full SVG) -->
            @if(auth()->user()->role === 'vendor')
            <a href="{{ route('vendor.tasks.index') }}" class="flex items-center gap-3 px-4 py-3 mt-1 {{ request()->routeIs('vendor.tasks.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                Jadwal & Menu
            </a>
            @endif
            
            <!-- Menu Driver (Versi Desktop Full SVG) -->
            @if(auth()->user()->role === 'driver')
            <a href="#" class="flex items-center gap-3 px-4 py-3 mt-1 {{ request()->routeIs('driver.tasks.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"></path></svg>
                Jadwal Pengantaran
            </a>
            @endif
        </div>

        <!-- Sidebar Footer / User Profile & Logout -->
        <div class="p-4 border-t border-blue-400/50 bg-[#107dac]">
            <div class="flex items-center gap-3 mb-4 px-2">
                <div class="w-10 h-10 rounded bg-white text-[#138ecb] font-bold flex items-center justify-center uppercase shadow-sm">
                    {{ substr(Auth::user()->name, 0, 1) }}
                </div>
                <div class="overflow-hidden">
                    <div class="font-bold text-sm truncate">{{ Auth::user()->name }}</div>
                    <div class="text-xs text-blue-200 capitalize">{{ Auth::user()->role }}</div>
                </div>
            </div>
            
            <div class="flex flex-col gap-2">
                <!-- Tombol Pengaturan Profil -->
                <a href="{{ route('profile.edit') }}" class="w-full flex justify-center items-center gap-2 px-4 py-2 bg-white text-[#138ecb] hover:bg-gray-100 rounded-md font-bold transition-colors shadow">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    Profil & Sandi
                </a>
                
                <!-- Tombol Logout -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex justify-center items-center gap-2 px-4 py-2 bg-red-500 hover:bg-red-600 rounded-md text-white font-bold transition-colors shadow">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        LOGOUT
                    </button>
                </form>
            </div>
        </div>
        
    </nav>
</div>