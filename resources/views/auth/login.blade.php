<x-guest-layout>
    <div class="min-h-screen flex flex-col lg:flex-row bg-slate-50">
        
        <!-- ======================================================== -->
        <!-- KOLOM KIRI (DESKTOP): BRAND HERO & VALUE PROPOSITION -->
        <!-- ======================================================== -->
        <div class="hidden lg:flex lg:w-5/12 xl:w-1/2 bg-gradient-to-br from-[#138ecb] via-[#0e74a6] to-[#084b6d] text-white p-10 xl:p-14 flex-col justify-between relative overflow-hidden">
            <!-- Decorative Glow Elements -->
            <div class="absolute -top-24 -left-24 w-96 h-96 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-sky-400/15 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute top-1/2 left-1/3 w-64 h-64 bg-teal-400/10 rounded-full blur-2xl pointer-events-none"></div>

            <!-- Top: Brand Logo -->
            <div class="relative z-10">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center text-[#138ecb] shadow-xl shadow-sky-950/20 font-black">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 14l9-5-9-5-9 5 9 5z"></path></svg>
                    </div>
                    <div>
                        <span class="font-black text-2xl text-white tracking-tight block">Koperasi Kaffah</span>
                        <span class="text-xs text-sky-200 font-semibold tracking-wider uppercase">Sistem Informasi Layanan Sekolah</span>
                    </div>
                </div>
            </div>

            <!-- Center: Core Value Proposition & Feature Cards -->
            <div class="relative z-10 my-auto py-8">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-white/15 backdrop-blur-md rounded-full text-xs font-bold text-sky-100 uppercase tracking-wider mb-4 border border-white/20">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Portal Layanan Terpadu
                </span>
                
                <h2 class="text-3xl xl:text-4xl font-extrabold text-white tracking-tight leading-tight">
                    Solusi Kolaborasi Katering & Armada Siswa.
                </h2>
                
                <p class="mt-3 text-sky-100/90 text-sm xl:text-base leading-relaxed max-w-lg">
                    Platform operasional terintegrasi untuk Administrator Koperasi, Vendor Mitra Katering, dan Driver Armada Antar-Jemput Siswa.
                </p>

                <!-- 3 Feature Highlight Cards -->
                <div class="mt-8 space-y-3.5 max-w-lg">
                    <!-- Feature 1: Katering -->
                    <div class="bg-white/10 hover:bg-white/15 backdrop-blur-md p-4 rounded-2xl border border-white/15 transition-all flex items-start gap-3.5">
                        <div class="p-2.5 bg-white/20 rounded-xl text-white flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-white text-sm">Manajemen Katering Sekolah</h4>
                            <p class="text-xs text-sky-200 mt-0.5 leading-relaxed">
                                Rekap porsi otomatis Senin - Kamis, pengajuan menu harian QC, dan pencairan termin mingguan setiap Kamis.
                            </p>
                        </div>
                    </div>

                    <!-- Feature 2: Armada -->
                    <div class="bg-white/10 hover:bg-white/15 backdrop-blur-md p-4 rounded-2xl border border-white/15 transition-all flex items-start gap-3.5">
                        <div class="p-2.5 bg-white/20 rounded-xl text-white flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-white text-sm">Armada Jemputan Siswa</h4>
                            <p class="text-xs text-sky-200 mt-0.5 leading-relaxed">
                                Jadwal harian antar-jemput, filter libur kalender akademik otomatis, dan realisasi pendapatan per trip.
                            </p>
                        </div>
                    </div>

                    <!-- Feature 3: Rekening & Transparansi -->
                    <div class="bg-white/10 hover:bg-white/15 backdrop-blur-md p-4 rounded-2xl border border-white/15 transition-all flex items-start gap-3.5">
                        <div class="p-2.5 bg-white/20 rounded-xl text-white flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-white text-sm">Validasi Kas & Transparansi</h4>
                            <p class="text-xs text-sky-200 mt-0.5 leading-relaxed">
                                Pencairan aman dengan verifikasi rekening bank mitra dan konfirmasi WhatsApp langsung.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom: Footer info -->
            <div class="relative z-10 pt-4 border-t border-white/15 flex items-center justify-between text-xs text-sky-200/80">
                <span>&copy; {{ date('Y') }} Koperasi Sekolah Kaffah</span>
                <span>v2.0 • Sistem Terpadu</span>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- KOLOM KANAN: FORM LOGIN MODERN & RESPONSIVE -->
        <!-- ======================================================== -->
        <div class="flex-1 flex flex-col justify-center items-center p-6 sm:p-10 lg:p-14">
            
            <!-- Mobile Brand Header (Tampil khusus di Smartphone / Tablet) -->
            <div class="lg:hidden w-full max-w-md mb-6">
                <div class="bg-gradient-to-r from-[#138ecb] to-[#107dac] p-6 rounded-2xl text-white shadow-md flex items-center gap-4">
                    <div class="w-12 h-12 bg-white rounded-xl flex items-center justify-center text-[#138ecb] shadow-sm flex-shrink-0">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 14l9-5-9-5-9 5 9 5z"></path></svg>
                    </div>
                    <div>
                        <h2 class="font-black text-xl text-white leading-tight">Koperasi Kaffah</h2>
                        <p class="text-xs text-sky-100 mt-0.5">Sistem Katering & Armada Siswa</p>
                    </div>
                </div>
            </div>

            <div class="w-full max-w-md">
                
                <!-- Card Container Login -->
                <div class="bg-white rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-100 p-8 sm:p-10">
                    
                    <!-- Header Form -->
                    <div class="mb-8">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 bg-blue-50 text-[#138ecb] rounded-full text-xs font-bold uppercase tracking-wider mb-3">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path></svg>
                            Autentikasi Akun
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">Selamat Datang! 👋</h2>
                        <p class="text-sm text-gray-500 mt-1.5 leading-relaxed">
                            Masukkan email dan kata sandi Anda untuk mengakses portal Koperasi.
                        </p>

                        <!-- Role Badges (Penanda satu pintu untuk semua role) -->
                        <div class="flex items-center gap-2 mt-4 pt-4 border-t border-gray-100">
                            <span class="text-[10px] text-gray-400 font-semibold uppercase tracking-wider">Akses Portal:</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">Admin</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-100">Vendor</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">Driver</span>
                        </div>
                    </div>

                    <!-- Notifikasi Status / Error -->
                    @if (session('status'))
                        <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-rose-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <div>
                                <strong class="font-bold block mb-1">Gagal Masuk:</strong>
                                <ul class="list-disc pl-4 space-y-0.5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    <!-- FORM LOGIN -->
                    <form method="POST" action="{{ route('login') }}" class="space-y-5">
                        @csrf

                        <!-- Input Email -->
                        <div>
                            <label for="email" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                                Alamat Email <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"></path></svg>
                                </div>
                                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                                    placeholder="nama@email.com"
                                    class="w-full pl-10 pr-4 py-3 bg-gray-50/70 border border-gray-200 rounded-xl text-sm font-medium text-gray-900 placeholder-gray-400 focus:bg-white focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all shadow-sm">
                            </div>
                        </div>

                        <!-- Input Password (With Show/Hide Alpine.js Toggle) -->
                        <div x-data="{ showPass: false }">
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                                    Kata Sandi <span class="text-rose-500">*</span>
                                </label>
                                @if (Route::has('password.request'))
                                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#138ecb] hover:text-[#0e74a6] hover:underline transition-colors">
                                        Lupa Sandi?
                                    </a>
                                @endif
                            </div>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                </div>
                                <input id="password" :type="showPass ? 'text' : 'password'" name="password" required autocomplete="current-password"
                                    placeholder="••••••••"
                                    class="w-full pl-10 pr-11 py-3 bg-gray-50/70 border border-gray-200 rounded-xl text-sm font-medium text-gray-900 placeholder-gray-400 focus:bg-white focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all shadow-sm">
                                
                                <!-- Tombol Toggle Show/Hide -->
                                <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600 transition-colors focus:outline-none">
                                    <!-- Eye Open -->
                                    <svg x-show="!showPass" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    <!-- Eye Closed -->
                                    <svg x-show="showPass" style="display: none;" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
                                </button>
                            </div>
                        </div>

                        <!-- Remember Me -->
                        <div class="flex items-center justify-between">
                            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer select-none">
                                <input id="remember_me" type="checkbox" name="remember" class="w-4 h-4 rounded text-[#138ecb] border-gray-300 focus:ring-[#138ecb]/30">
                                <span class="text-xs font-semibold text-gray-600">Ingat sesi saya</span>
                            </label>
                        </div>

                        <!-- Tombol Submit -->
                        <button type="submit" class="group w-full py-3.5 px-6 rounded-xl bg-gradient-to-r from-[#138ecb] to-[#107dac] hover:from-[#107dac] hover:to-[#0e6b94] text-white font-extrabold text-sm tracking-wide shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-2 active:scale-[0.99]">
                            <span>Masuk ke Akun</span>
                            <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </button>
                    </form>

                    <!-- Info Bantuan / Kontak Admin -->
                    <div class="mt-8 pt-6 border-t border-gray-100 text-center">
                        <p class="text-xs text-gray-500">
                            Kendala akses atau belum punya akun?
                        </p>
                        <p class="text-xs font-semibold text-gray-700 mt-1">
                            Hubungi Administrator Koperasi Sekolah Kaffah
                        </p>
                    </div>

                </div>

                <!-- Footer Mini Mobile -->
                <div class="mt-6 text-center text-xs text-gray-400">
                    &copy; {{ date('Y') }} Koperasi Sekolah Kaffah. Hak cipta dilindungi.
                </div>

            </div>

        </div>

    </div>
</x-guest-layout>
