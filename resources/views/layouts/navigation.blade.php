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
                <a href="{{ route('users.index') }}" class="block py-2 font-semibold text-white hover:text-blue-200 transition-colors">Data Pengguna</a>
            @endif
        </div>
        
        <div class="pt-4 pb-1 border-t border-blue-400/50">
            <div class="px-4">
                <div class="font-medium text-base">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-blue-200">{{ Auth::user()->email }}</div>
            </div>
            <div class="mt-3 space-y-1 px-4 mb-3">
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
            
            <!-- Menu Dashboard -->
            <a href="{{ route($dashboardRoute) }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('*.dashboard') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-bold transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                Dashboard
            </a>

            <!-- Menu Manajemen User (Hanya Admin) -->
            @if(auth()->user()->role === 'admin')
            <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-4 py-3 mt-1 {{ request()->routeIs('users.*') ? 'bg-white text-[#138ecb] shadow' : 'text-white hover:bg-blue-600' }} rounded-lg font-medium transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                Data Pengguna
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
            
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex justify-center items-center gap-2 px-4 py-2 bg-red-500 hover:bg-red-600 rounded-md text-white font-bold transition-colors shadow">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    LOGOUT SISTEM
                </button>
            </form>
        </div>
        
    </nav>
</div>