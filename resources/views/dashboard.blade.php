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
                <div class="relative z-10">
                    <span class="inline-block px-3 py-1 bg-white/20 backdrop-blur-sm rounded-full text-xs font-semibold uppercase tracking-wider mb-3">Portal Vendor Mitra Katering</span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold">Selamat Datang, {{ $vendorProfile->nama_katering ?? $vendorUser->name }}!</h1>
                    <p class="mt-2 text-blue-100 text-sm max-w-2xl leading-relaxed">
                        Kelola jadwal harian menu makanan siswa dan pantau pencairan termin mingguan kerjasama katering Anda dengan Koperasi Sekolah.
                    </p>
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
                                Anda belum melengkapi <strong>Nomor Telepon PIC (WhatsApp)</strong> atau <strong>Nomor Rekening Bank</strong>. Admin Koperasi memerlukan data ini untuk verifikasi menu dan transfer pencairan termin setiap Kamis.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-sm font-bold shadow transition-all whitespace-nowrap self-start md:self-auto">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        Lengkapi Data Sekarang
                    </a>
                </div>
            @endif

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
            <!-- Default Dashboard untuk Admin -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-100">
                <div class="p-6 text-gray-900">
                    {{ __("You're logged in!") }}
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
