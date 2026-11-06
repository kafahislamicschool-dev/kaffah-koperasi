<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="w-full pb-10 space-y-6">
        @if(auth()->user()->role === 'vendor')
            @php
                $vendorUser = auth()->user();
                $vendorProfile = $vendorUser->vendor;
                $hasBank = !empty($vendorUser->bank_name) && !empty($vendorUser->bank_account);
                $hasPhone = !empty($vendorProfile?->kontak_pic);
                $isComplete = $hasBank && $hasPhone;
            @endphp

            <!-- Welcome Vendor Card -->
            <div class="bg-gradient-to-r from-[#138ecb] to-[#107dac] rounded-2xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden">
                <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <span class="inline-block px-3 py-1 bg-white/20 backdrop-blur-sm rounded-full text-xs font-semibold uppercase tracking-wider mb-2">Portal Vendor Mitra Katering</span>
                        <h1 class="text-2xl sm:text-3xl font-extrabold">Selamat Datang, {{ $vendorProfile->nama_katering ?? $vendorUser->name }}!</h1>
                        <p class="mt-1 text-blue-100 text-sm max-w-2xl leading-relaxed">
                            Pantau akumulasi pendapatan kontrak katering, jadwal menu harian, dan pencairan termin mingguan dari Koperasi Sekolah.
                        </p>
                    </div>
                    <div class="flex-shrink-0 bg-white/10 px-4 py-2.5 rounded-xl border border-white/20 backdrop-blur-sm text-center">
                        <span class="text-xs text-blue-100 block">Jadwal Pencairan Termin</span>
                        <span class="text-sm font-extrabold text-white flex items-center justify-center gap-1.5 mt-0.5">
                            <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            Setiap Hari Kamis
                        </span>
                    </div>
                </div>
            </div>

            @if(!$isComplete)
                <!-- Alert Warning: Rekening & Kontak Belum Lengkap -->
                <div class="bg-amber-50 border-2 border-amber-300 rounded-xl p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm">
                    <div class="flex items-start gap-3.5">
                        <div class="p-2.5 bg-amber-500 text-white rounded-xl shadow-sm flex-shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-amber-950 text-base">Perhatian: Data Rekening & Kontak WhatsApp Belum Lengkap!</h4>
                            <p class="text-xs sm:text-sm text-amber-800 mt-1 leading-relaxed">
                                Anda belum melengkapi <strong>Nomor Telepon PIC (WhatsApp)</strong> atau <strong>Nomor Rekening Bank</strong>. Admin Koperasi memerlukan data ini untuk transfer pencairan dana setiap hari Kamis.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-sm font-bold shadow transition-all whitespace-nowrap self-start md:self-auto">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        Lengkapi Data Sekarang
                    </a>
                </div>
            @endif

            <!-- 3 CARD RINGKASAN FINANSIAL KONTRAK VENDOR -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <!-- Card 1: Total Nilai Kontrak -->
                <div class="bg-white p-5 rounded-2xl border border-blue-100 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-blue-50 text-[#138ecb] rounded-xl">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Total Nilai Kontrak</span>
                        <span class="text-2xl font-bold text-gray-900">Rp {{ number_format($totalTagihan ?? 0, 0, ',', '.') }}</span>
                        <span class="block text-[11px] text-gray-500 mt-0.5">Estimasi keseluruhan porsi pesanan</span>
                    </div>
                </div>

                <!-- Card 2: Sudah Dicairkan -->
                <div class="bg-white p-5 rounded-xl border border-emerald-100 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-emerald-600 uppercase tracking-wider">Sudah Dicairkan (Kas Masuk)</span>
                        <span class="text-2xl font-bold text-emerald-700">Rp {{ number_format($totalSudahDicairkan ?? 0, 0, ',', '.') }}</span>
                        <span class="block text-[11px] text-gray-500 mt-0.5">Telah ditransfer ke rekening Anda</span>
                    </div>
                </div>

                <!-- Card 3: Belum Dicairkan -->
                <div class="bg-white p-5 rounded-xl border border-amber-100 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-amber-50 text-amber-600 rounded-xl">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-amber-600 uppercase tracking-wider">Sisa Belum Dicairkan</span>
                        <span class="text-2xl font-bold text-amber-700">Rp {{ number_format($totalBelumDicairkan ?? 0, 0, ',', '.') }}</span>
                        <span class="block text-[11px] text-gray-500 mt-0.5">Pencairan termin mingguan berikutnya</span>
                    </div>
                </div>
            </div>

            <!-- KONTRAK AKTIF & JADWAL HARI INI -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Kontrak Kerjasama Aktif -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-bold text-gray-800 text-base">Kontrak Kerjasama Katering</h3>
                            <span class="text-xs text-blue-600 font-bold bg-blue-50 px-2.5 py-1 rounded-md">
                                {{ isset($contracts) ? $contracts->count() : 0 }} Kontrak
                            </span>
                        </div>

                        <div class="space-y-3">
                            @if(isset($contracts) && $contracts->count() > 0)
                                @foreach($contracts as $c)
                                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                                        <div class="flex items-start justify-between">
                                            <div>
                                                <h4 class="font-bold text-gray-900 text-sm">{{ $c->judul_kontrak }}</h4>
                                                <p class="text-xs text-gray-500 mt-0.5">
                                                    {{ \Carbon\Carbon::parse($c->start_date)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($c->end_date)->translatedFormat('d M Y') }}
                                                </p>
                                            </div>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase {{ $c->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                                                {{ $c->is_active ? 'Aktif' : 'Selesai' }}
                                            </span>
                                        </div>
                                        <div class="grid grid-cols-3 gap-1.5 sm:gap-2 mt-3 pt-3 border-t border-gray-200 text-xs">
                                            <div>
                                                <span class="text-gray-400 block text-[10px]">Porsi / Hari</span>
                                                <strong class="text-gray-800">{{ $c->porsi_dasar }} Porsi</strong>
                                            </div>
                                            <div>
                                                <span class="text-gray-400 block text-[10px]">Harga / Porsi</span>
                                                <strong class="text-gray-800">Rp {{ number_format($c->harga_per_porsi, 0, ',', '.') }}</strong>
                                            </div>
                                            <div>
                                                <span class="text-gray-400 block text-[10px]">Total Porsi</span>
                                                <strong class="text-blue-600">{{ \App\Support\CateringBilling::portions($c) }} Porsi</strong>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <p class="text-sm text-gray-400 py-4 text-center">Belum ada kontrak kerjasama katering aktif.</p>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Riwayat Pencairan Termin Masuk (Kamis) -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-bold text-gray-800 text-base">Riwayat Pencairan Termin Mingguan</h3>
                            <span class="text-xs text-emerald-600 font-bold bg-emerald-50 px-2.5 py-1 rounded-md">Kas Masuk</span>
                        </div>

                        <div class="space-y-3">
                            @if(isset($recentPayments) && $recentPayments->count() > 0)
                                @foreach($recentPayments as $p)
                                    <div class="p-3 bg-emerald-50/50 rounded-xl border border-emerald-100 flex items-center justify-between text-xs">
                                        <div>
                                            <span class="font-bold text-gray-900 block">{{ $p->week_label }}</span>
                                            <span class="text-[10px] text-gray-500">{{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('l, d M Y - H:i') }} WIB</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="font-extrabold text-emerald-700 block text-sm">Rp {{ number_format($p->amount, 0, ',', '.') }}</span>
                                            @if($p->payment_proof_path)
                                                <a href="{{ $p instanceof App\Models\TransportPayment ? route('payments.proof', ['type'=>'armada','id'=>$p->id]) : route('payments.proof', ['type'=>'katering','id'=>$p->id]) }}" target="_blank" class="text-[10px] text-blue-600 hover:underline font-bold inline-block mt-0.5">Lihat Bukti Transfer</a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="text-center py-8 text-gray-400 text-xs">
                                    <svg class="w-10 h-10 mx-auto mb-2 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    Belum ada termin pencairan yang ditransfer Admin Koperasi.
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-gray-100 text-xs text-gray-500 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Pencairan dana otomatis ditransfer ke rekening bank terdaftar setiap Kamis.</span>
                    </div>
                </div>
            </div>

            <!-- Grid Menu Navigasi Cepat Vendor -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Card 1: Jadwal & Menu -->
                <a href="{{ route('vendor.tasks.index') }}" class="group bg-white p-6 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-blue-200 transition-all flex items-start gap-4">
                    <div class="p-3.5 bg-blue-50 text-[#138ecb] group-hover:bg-[#138ecb] group-hover:text-white rounded-xl transition-colors">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 group-hover:text-[#138ecb] transition-colors">Jadwal & Pengajuan Menu</h3>
                        <p class="text-sm text-gray-500 mt-1 leading-relaxed">
                            Input dan kelola daftar menu masakan harian sesuai porsi kontrak untuk direview QC Admin Koperasi.
                        </p>
                    </div>
                </a>

                <!-- Card 2: Pengaturan Profil & Rekening -->
                <a href="{{ route('profile.edit') }}" class="group bg-white p-6 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:border-orange-200 transition-all flex items-start gap-4">
                    <div class="p-3.5 bg-orange-50 text-orange-500 group-hover:bg-orange-500 group-hover:text-white rounded-xl transition-colors">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 group-hover:text-orange-500 transition-colors">Profil & Rekening Bank</h3>
                        <p class="text-sm text-gray-500 mt-1 leading-relaxed">
                            Atur nomor WhatsApp kontak PIC, alamat dapur, dan nomor rekening bank penerima transfer termin mingguan.
                        </p>
                    </div>
                </a>
            </div>

        @else
            <!-- ======================================================= -->
            <!-- DASHBOARD UTAMA ADMIN KOPERASI -->
            <!-- ======================================================= -->
            
            <!-- 1. HEADER BANNER EKSEKUTIF -->
            <div class="bg-gradient-to-r from-[#138ecb] to-[#107dac] rounded-2xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden">
                <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div>
                        <div class="flex items-center gap-2 mb-2">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[10px] font-extrabold uppercase tracking-wider bg-white/20 text-white border border-white/30">
                                Administrator Koperasi
                            </span>
                            @if($calendarToday && $calendarToday->is_libur)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-extrabold uppercase tracking-wider bg-rose-500 text-white border border-rose-400/50">
                                    Libur Sekolah ({{ $calendarToday->keterangan }})
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500 text-white border border-emerald-400/50">
                                    Hari Efektif Belajar
                                </span>
                            @endif
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Halo, {{ Auth::user()->name }}!</h1>
                        <p class="mt-1.5 text-blue-100 text-sm max-w-2xl leading-relaxed">
                            Ringkasan eksekutif pemantauan operasional, realisasi kas katering, dan armada jemputan siswa Koperasi Sekolah Kaffah.
                        </p>
                    </div>

                    <!-- Shortcut Tombol Cepat -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="{{ route('admin.contracts.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white text-[#138ecb] hover:bg-blue-50 rounded-xl text-xs font-bold transition-all shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Kontrak Katering
                        </a>
                        <a href="{{ route('admin.transports.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-xs font-bold transition-all shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Kontrak Jemputan
                        </a>
                        <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white/20 hover:bg-white/30 text-white border border-white/30 rounded-xl text-xs font-bold transition-all backdrop-blur-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                            Kelola User
                        </a>
                    </div>
                </div>
            </div>

            <!-- 2. KELOMPOK CARD RINGKASAN FINANSIAL GLOBAL (KATERING + JEMPUTAN) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <!-- Card 1: Total Nilai Tagihan -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Total Nilai Tagihan</span>
                            <span class="text-2xl font-black text-gray-900 tracking-tight">Rp {{ number_format($grandTotalTagihan, 0, ',', '.') }}</span>
                        </div>
                        <div class="p-2.5 bg-blue-50 text-blue-600 rounded-xl">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500 font-medium">
                        <span>Katering: <strong class="text-gray-700">Rp {{ number_format($totalCateringTagihan, 0, ',', '.') }}</strong></span>
                        <span>Jemputan: <strong class="text-gray-700">Rp {{ number_format($totalTransportTagihan, 0, ',', '.') }}</strong></span>
                    </div>
                </div>

                <!-- Card 2: Sudah Dibayarkan -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="block text-xs font-bold text-emerald-600 uppercase tracking-wider mb-1">Sudah Dibayarkan (Kas Keluar)</span>
                            <span class="text-2xl font-black text-emerald-700 tracking-tight">Rp {{ number_format($grandTotalDibayar, 0, ',', '.') }}</span>
                        </div>
                        <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-xl">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500 font-medium">
                        <span>Katering: <strong class="text-emerald-700">Rp {{ number_format($totalCateringDibayar, 0, ',', '.') }}</strong></span>
                        <span>Jemputan: <strong class="text-emerald-700">Rp {{ number_format($totalTransportDibayar, 0, ',', '.') }}</strong></span>
                    </div>
                </div>

                <!-- Card 3: Belum Dibayarkan (Sisa Tagihan) -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="block text-xs font-bold text-amber-600 uppercase tracking-wider mb-1">Sisa Tagihan (Kewajiban)</span>
                            <span class="text-2xl font-black text-amber-700 tracking-tight">Rp {{ number_format($grandTotalSisa, 0, ',', '.') }}</span>
                        </div>
                        <div class="p-2.5 bg-amber-50 text-amber-600 rounded-xl">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500 font-medium">
                        <span>Katering: <strong class="text-amber-700">Rp {{ number_format($totalCateringSisa, 0, ',', '.') }}</strong></span>
                        <span>Jemputan: <strong class="text-amber-700">Rp {{ number_format($totalTransportSisa, 0, ',', '.') }}</strong></span>
                    </div>
                </div>

                <!-- Card 4: Rasio Pelunasan Kas -->
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="block text-xs font-bold text-indigo-600 uppercase tracking-wider mb-1">Rasio Pelunasan</span>
                            <span class="text-2xl font-black text-indigo-700 tracking-tight">{{ $rasioPelunasan }}%</span>
                        </div>
                        <div class="p-2.5 bg-indigo-50 text-indigo-600 rounded-xl">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                            <div class="bg-indigo-600 h-2 rounded-full transition-all duration-500" style="width: {{ $rasioPelunasan }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. STATISTIK MITRA & ENTITAS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <a href="{{ route('users.index') }}" class="group bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all flex items-center gap-4">
                    <div class="p-3 bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white rounded-xl transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Mitra Katering</span>
                        <span class="text-xl font-bold text-gray-900">{{ $totalVendors }} Vendor</span>
                        <span class="block text-[10px] text-gray-500">{{ $activeCateringContractsCount }} Kontrak Aktif</span>
                    </div>
                </a>

                <a href="{{ route('admin.transports.index') }}" class="group bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all flex items-center gap-4">
                    <div class="p-3 bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white rounded-xl transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Armada Jemputan</span>
                        <span class="text-xl font-bold text-gray-900">{{ $totalDrivers }} Driver</span>
                        <span class="block text-[10px] text-gray-500">{{ $activeTransportContractsCount }} Siswa Dijemput</span>
                    </div>
                </a>

                <a href="{{ route('students.index') }}" class="group bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all flex items-center gap-4">
                    <div class="p-3 bg-purple-50 text-purple-600 group-hover:bg-purple-600 group-hover:text-white rounded-xl transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Master Data Siswa</span>
                        <span class="text-xl font-bold text-gray-900">{{ $totalStudents }} Siswa</span>
                        <span class="block text-[10px] text-gray-500">Database Siswa Sekolah</span>
                    </div>
                </a>

                <a href="{{ route('admin.calendar.index') }}" class="group bg-white p-5 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition-all flex items-center gap-4">
                    <div class="p-3 bg-rose-50 text-rose-600 group-hover:bg-rose-600 group-hover:text-white rounded-xl transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Kalender Akademik</span>
                        <span class="text-sm font-bold text-gray-900 line-clamp-1">{{ $calendarToday ? $calendarToday->keterangan : 'Hari Efektif Belajar' }}</span>
                        <span class="block text-[10px] text-gray-500">{{ \Carbon\Carbon::parse($today)->translatedFormat('l, d M Y') }}</span>
                    </div>
                </a>
            </div>

            <!-- 4. DUA CHART VISUALISASI DATA -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Chart 1: Donut Distribusi Kas (1 Kolom) -->
                <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-bold text-gray-800 text-base">Distribusi Beban Keuangan</h3>
                            <span class="text-xs text-gray-400">Kas Gabungan</span>
                        </div>
                        <div class="relative h-60 flex items-center justify-center">
                            <canvas id="financialDistributionChart"></canvas>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 mt-4 pt-3 border-t border-gray-100 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-blue-600 flex-shrink-0"></span>
                            <span class="text-gray-600 truncate">Katering Lunas</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-blue-300 flex-shrink-0"></span>
                            <span class="text-gray-600 truncate">Katering Sisa</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-emerald-600 flex-shrink-0"></span>
                            <span class="text-gray-600 truncate">Jemputan Lunas</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-emerald-300 flex-shrink-0"></span>
                            <span class="text-gray-600 truncate">Jemputan Sisa</span>
                        </div>
                    </div>
                </div>

                <!-- Chart 2: Bar Tren Operasional Mingguan (2 Kolom) -->
                <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                            <div>
                                <h3 class="font-bold text-gray-800 text-base">Tren Operasional Mingguan</h3>
                                <p class="text-xs text-gray-500 mt-0.5">Perbandingan porsi katering (Senin-Kamis) & trip armada jemputan (Senin-Jumat)</p>
                            </div>
                            <div class="flex items-center gap-3 text-xs">
                                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-md bg-[#138ecb]"></span> Porsi Katering</span>
                                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-md bg-[#059669]"></span> Trip Jemputan</span>
                            </div>
                        </div>
                        <div class="relative h-64">
                            <canvas id="weeklyActivityChart"></canvas>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                        <span>*Data dihitung otomatis berdasarkan jadwal dan penyelesaian tugas harian.</span>
                    </div>
                </div>
            </div>

            <!-- 5. MONITORING OPERASIONAL REAL-TIME HARI INI -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Widget Katering Hari Ini -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden flex flex-col justify-between">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2.5">
                                <div class="p-2 bg-blue-50 text-blue-600 rounded-lg">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                                </div>
                                <div>
                                    <h3 class="font-bold text-gray-800 text-base">Katering Makan Siang Hari Ini</h3>
                                    <p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($today)->translatedFormat('l, d F Y') }}</p>
                                </div>
                            </div>
                            <span class="text-lg font-black text-blue-700 bg-blue-50 px-3 py-1 rounded-xl border border-blue-100">
                                {{ number_format($todayCateringPorsi, 0, ',', '.') }} Porsi
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-1.5 sm:gap-3 my-4">
                            <div class="bg-emerald-50/70 p-3 rounded-xl border border-emerald-100 text-center">
                                <span class="block text-xl font-bold text-emerald-700">{{ $todayCateringReady }}</span>
                                <span class="text-[10px] font-semibold text-emerald-600 uppercase">Siap Dikirim</span>
                            </div>
                            <div class="bg-amber-50/70 p-3 rounded-xl border border-amber-100 text-center">
                                <span class="block text-xl font-bold text-amber-700">{{ $todayCateringPending }}</span>
                                <span class="text-[10px] font-semibold text-amber-600 uppercase">Perlu Review QC</span>
                            </div>
                            <div class="bg-gray-50 p-3 rounded-xl border border-gray-200 text-center">
                                <span class="block text-xl font-bold text-gray-700">{{ $todayCateringDraft }}</span>
                                <span class="text-[10px] font-semibold text-gray-500 uppercase">Belum Diisi</span>
                            </div>
                        </div>

                        <div class="space-y-2 mt-4">
                            @forelse($todayCateringTasks as $task)
                                <div class="p-3 bg-gray-50/70 rounded-xl border border-gray-100 flex items-center justify-between text-xs">
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full {{ $task->status === 'siap_dikirim' ? 'bg-emerald-500' : 'bg-amber-500' }}"></div>
                                        <span class="font-bold text-gray-800">{{ $task->contract->vendor->name ?? 'Vendor' }}</span>
                                        <span class="text-gray-400">({{ $task->contract->judul_kontrak }})</span>
                                    </div>
                                    <span class="font-bold text-blue-600">{{ $task->porsi_final }} Porsi</span>
                                </div>
                            @empty
                                <div class="text-center py-6 text-gray-400 text-xs">
                                    Tidak ada jadwal katering untuk hari ini (Libur / Hari Bekal).
                                </div>
                            @endforelse
                        </div>
                    </div>
                    <div class="p-3 bg-gray-50 border-t border-gray-100 text-center">
                        <a href="{{ route('admin.contracts.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800">Buka Manajemen Katering &rarr;</a>
                    </div>
                </div>

                <!-- Widget Armada Jemputan Hari Ini -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden flex flex-col justify-between">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2.5">
                                <div class="p-2 bg-emerald-50 text-emerald-600 rounded-lg">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                </div>
                                <div>
                                    <h3 class="font-bold text-gray-800 text-base">Armada Jemputan Hari Ini</h3>
                                    <p class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($today)->translatedFormat('l, d F Y') }}</p>
                                </div>
                            </div>
                            <span class="text-lg font-black text-emerald-700 bg-emerald-50 px-3 py-1 rounded-xl border border-emerald-100">
                                {{ $todayTransportTasks->count() }} Siswa
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-1.5 sm:gap-3 my-4">
                            <!-- Antar Pagi -->
                            <div class="bg-blue-50/70 p-3 rounded-xl border border-blue-100">
                                <span class="block text-xs font-bold text-blue-800 uppercase mb-1">Antar Pagi</span>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-emerald-700 font-bold">Selesai: {{ $todayAntarSelesai }}</span>
                                    <span class="text-amber-700 font-bold">Menunggu: {{ $todayAntarPending }}</span>
                                    <span class="text-rose-700 font-bold">Batal: {{ $todayAntarTidakMasuk }}</span>
                                </div>
                            </div>
                            <!-- Jemput Siang -->
                            <div class="bg-emerald-50/70 p-3 rounded-xl border border-emerald-100">
                                <span class="block text-xs font-bold text-emerald-800 uppercase mb-1">Jemput Siang</span>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-emerald-700 font-bold">Selesai: {{ $todayJemputSelesai }}</span>
                                    <span class="text-amber-700 font-bold">Menunggu: {{ $todayJemputPending }}</span>
                                    <span class="text-rose-700 font-bold">Batal: {{ $todayJemputTidakMasuk }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2 mt-4">
                            @forelse($todayTransportTasks->take(4) as $task)
                                <div class="p-3 bg-gray-50/70 rounded-xl border border-gray-100 flex items-center justify-between text-xs">
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-800">{{ $task->contract->student->nama_lengkap ?? '(Siswa)' }}</span>
                                        <span class="text-[10px] text-gray-500">Driver: {{ $task->contract->driver->name ?? '-' }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[10px] font-bold">
                                        <span class="px-2 py-0.5 rounded {{ $task->status_antar === 'selesai' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">Antar: {{ $task->status_antar }}</span>
                                        <span class="px-2 py-0.5 rounded {{ $task->status_jemput === 'selesai' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600' }}">Jemput: {{ $task->status_jemput }}</span>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-6 text-gray-400 text-xs">
                                    Tidak ada jadwal perjalanan armada hari ini (Libur Sekolah).
                                </div>
                            @endforelse
                        </div>
                    </div>
                    <div class="p-3 bg-gray-50 border-t border-gray-100 text-center">
                        <a href="{{ route('admin.transports.index') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-800">Buka Armada Jemputan &rarr;</a>
                    </div>
                </div>
            </div>

            <!-- 6. RIWAYAT TRANSAKSI & KONTRAK TERBARU -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Riwayat Pembayaran Katering Terakhir -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-bold text-gray-800 text-base">Riwayat Pencairan Termin Katering</h3>
                        <a href="{{ route('admin.contracts.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Semua</a>
                    </div>
                    <div class="space-y-3">
                        @forelse($recentPayments as $payment)
                            <div class="p-3 bg-gray-50/70 rounded-xl border border-gray-100 flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-bold text-gray-900 block">{{ $payment->contract->vendor->name ?? 'Vendor' }}</span>
                                    <span class="text-[10px] text-gray-500">{{ $payment->week_label }} • {{ \Carbon\Carbon::parse($payment->created_at)->translatedFormat('d M Y, H:i') }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-emerald-600 block">Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                                    <span class="text-[10px] text-emerald-700 font-semibold uppercase bg-emerald-50 px-2 py-0.5 rounded">Lunas</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-gray-400 text-center py-4 text-xs">Belum ada riwayat pembayaran katering.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Kontrak Jemputan Terbaru -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-bold text-gray-800 text-base">Kontrak Jemputan Terbaru</h3>
                        <a href="{{ route('admin.transports.index') }}" class="text-xs font-bold text-emerald-600 hover:underline">Semua</a>
                    </div>
                    <div class="space-y-3">
                        @forelse($recentTransportContracts as $tc)
                            <div class="p-3 bg-gray-50/70 rounded-xl border border-gray-100 flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-bold text-gray-900 block">{{ $tc->student->nama_lengkap ?? '(Siswa)' }}</span>
                                    <span class="text-[10px] text-gray-500">Driver: {{ $tc->driver->name ?? '-' }} • {{ str_replace('_', ' ', strtoupper($tc->tipe_layanan)) }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-gray-900 block">Rp {{ number_format($tc->tarif_per_jalan, 0, ',', '.') }}/jalan</span>
                                    <span class="text-[10px] font-bold uppercase {{ $tc->payment_status === 'lunas' ? 'text-blue-700 bg-blue-50' : 'text-rose-700 bg-rose-50' }} px-2 py-0.5 rounded">
                                        {{ $tc->payment_status === 'lunas' ? 'Lunas' : 'Belum Lunas' }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <p class="text-gray-400 text-center py-4 text-xs">Belum ada kontrak jemputan.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- SCRIPT CHART.JS INITIALIZATION -->
            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    // 1. Chart Donut: Distribusi Beban Keuangan
                    const ctxDonut = document.getElementById('financialDistributionChart');
                    if (ctxDonut) {
                        new Chart(ctxDonut, {
                            type: 'doughnut',
                            data: {
                                labels: ['Katering Lunas', 'Katering Sisa', 'Jemputan Lunas', 'Jemputan Sisa'],
                                datasets: [{
                                    data: [
                                        {{ $totalCateringDibayar }},
                                        {{ $totalCateringSisa }},
                                        {{ $totalTransportDibayar }},
                                        {{ $totalTransportSisa }}
                                    ],
                                    backgroundColor: ['#2563eb', '#93c5fd', '#059669', '#6ee7b7'],
                                    borderWidth: 2,
                                    borderColor: '#ffffff'
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        callbacks: {
                                            label: function (context) {
                                                const val = context.raw || 0;
                                                return context.label + ': Rp ' + val.toLocaleString('id-ID');
                                            }
                                        }
                                    }
                                },
                                cutout: '70%'
                            }
                        });
                    }

                    // 2. Chart Bar: Tren Operasional Mingguan
                    const ctxBar = document.getElementById('weeklyActivityChart');
                    if (ctxBar) {
                        new Chart(ctxBar, {
                            type: 'bar',
                            data: {
                                labels: {!! json_encode($weeklyLabels) !!},
                                datasets: [
                                    {
                                        label: 'Porsi Katering',
                                        data: {!! json_encode($weeklyCateringData) !!},
                                        backgroundColor: '#138ecb',
                                        borderRadius: 6,
                                        barPercentage: 0.6
                                    },
                                    {
                                        label: 'Trip Jemputan Selesai',
                                        data: {!! json_encode($weeklyTransportData) !!},
                                        backgroundColor: '#059669',
                                        borderRadius: 6,
                                        barPercentage: 0.6
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { display: false }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        grid: { color: '#f1f5f9' },
                                        ticks: { precision: 0 }
                                    },
                                    x: {
                                        grid: { display: false }
                                    }
                                }
                            }
                        });
                    }
                });
            </script>
        @endif
    </div>
</x-app-layout>
