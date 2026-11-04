<section>
    <header class="flex items-start sm:items-center gap-4 mb-6">
        <div class="p-3 bg-purple-50 text-purple-500 rounded-xl shadow-sm border border-purple-100">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-bold text-gray-900">Detail Armada, Kontak & Rekening Pencairan</h2>
            <p class="mt-1 text-sm text-gray-500">Lengkapi data kendaraan, nomor WhatsApp, dan rekening bank untuk pencairan gaji harian dari Koperasi.</p>
        </div>
    </header>

    <form method="post" action="{{ route('profile.updateDetail') }}" class="space-y-6">
        @csrf
        @method('patch')

        <!-- Bagian 1: Data Kendaraan & Kontak -->
        <div class="space-y-4">
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2 border-b border-gray-100 pb-2">
                <svg class="w-4 h-4 text-[#138ecb]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"></path></svg>
                1. Data Kendaraan & Kontak Driver
            </h3>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Nomor WhatsApp / Telepon Pribadi <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="no_telepon" value="{{ old('no_telepon', $user->driver->no_telepon ?? '') }}" required placeholder="Contoh: 081234567890" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all font-mono text-sm">
                <p class="text-xs text-gray-500 mt-1">Nomor ini digunakan Admin Koperasi untuk konfirmasi kehadiran, jadwal, dan pencairan gaji via WhatsApp.</p>
                <x-input-error class="mt-2" :messages="$errors->get('no_telepon')" />
            </div>

            <div class="flex flex-col sm:flex-row gap-5">
                <div class="flex-1">
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nomor SIM (Opsional)</label>
                    <input type="text" name="nomor_sim" value="{{ old('nomor_sim', $user->driver->nomor_sim ?? '') }}" placeholder="Nomor SIM A/B1" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all text-sm">
                    <x-input-error class="mt-2" :messages="$errors->get('nomor_sim')" />
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Plat Nomor Kendaraan <span class="text-rose-500">*</span></label>
                    <input type="text" name="plat_nomor" value="{{ old('plat_nomor', $user->driver->plat_nomor ?? '') }}" required placeholder="Contoh: B 1234 XY" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all uppercase text-sm">
                    <x-input-error class="mt-2" :messages="$errors->get('plat_nomor')" />
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-5">
                <div class="flex-[2]">
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Jenis Kendaraan (Cth: Toyota Avanza Putih)</label>
                    <input type="text" name="jenis_kendaraan" value="{{ old('jenis_kendaraan', $user->driver->jenis_kendaraan ?? '') }}" placeholder="Merek, model, dan warna kendaraan" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all text-sm">
                    <x-input-error class="mt-2" :messages="$errors->get('jenis_kendaraan')" />
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Kapasitas Kursi <span class="text-rose-500">*</span></label>
                    <input type="number" name="kapasitas_kursi" value="{{ old('kapasitas_kursi', $user->driver->kapasitas_kursi ?? 4) }}" required min="1" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all text-sm">
                    <x-input-error class="mt-2" :messages="$errors->get('kapasitas_kursi')" />
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Kontak Darurat (Istri / Keluarga)</label>
                <input type="text" name="kontak_darurat" value="{{ old('kontak_darurat', $user->driver->kontak_darurat ?? '') }}" placeholder="Nomor telepon keluarga yang bisa dihubungi jika darurat" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all text-sm">
                <x-input-error class="mt-2" :messages="$errors->get('kontak_darurat')" />
            </div>
        </div>

        <!-- Bagian 2: Rekening Bank Pencairan Gaji -->
        <div class="space-y-4 pt-4 border-t border-gray-100">
            <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                    2. Rekening Bank Penerima Gaji
                </h3>
                @if(!empty($user->bank_name) && !empty($user->bank_account))
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <svg class="w-3 h-3 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        Tersimpan
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                        Belum Diisi
                    </span>
                @endif
            </div>

            <div class="p-3.5 bg-purple-50/70 border border-purple-100 rounded-xl text-xs text-purple-900 leading-relaxed flex items-start gap-2.5">
                <svg class="w-4 h-4 text-purple-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span>Nomor rekening ini digunakan Admin Koperasi untuk mentransfer gaji harian berdasarkan perjalanan yang berhasil diselesaikan. Tombol pembayaran di Admin terkunci jika rekening belum diisi.</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nama Bank</label>
                    <input list="bankListDriver" type="text" name="bank_name" value="{{ old('bank_name', $user->bank_name ?? '') }}" placeholder="Pilih atau ketik bank (cth: BCA, BRI)" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all text-sm">
                    <datalist id="bankListDriver">
                        <option value="BCA">
                        <option value="Bank Mandiri">
                        <option value="BRI">
                        <option value="BNI">
                        <option value="BSI (Bank Syariah Indonesia)">
                        <option value="CIMB Niaga">
                        <option value="Bank Permata">
                        <option value="Bank Danamon">
                        <option value="Bank Muamalat">
                        <option value="Bank Jatim">
                        <option value="Bank DKI">
                        <option value="Bank BJB">
                    </datalist>
                    <x-input-error class="mt-2" :messages="$errors->get('bank_name')" />
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nomor Rekening</label>
                    <input type="text" name="bank_account" value="{{ old('bank_account', $user->bank_account ?? '') }}" placeholder="Contoh: 1234567890" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all font-mono text-sm">
                    <x-input-error class="mt-2" :messages="$errors->get('bank_account')" />
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Atas Nama Pemilik Rekening</label>
                <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $user->bank_account_name ?? '') }}" placeholder="Sesuai nama yang tertera di buku rekening" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all uppercase text-sm">
                <p class="text-xs text-gray-400 mt-1">Harus sama persis dengan nama yang tertera di rekening bank.</p>
                <x-input-error class="mt-2" :messages="$errors->get('bank_account_name')" />
            </div>
        </div>

        <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
            <button type="submit" class="px-6 py-2.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-bold transition-all shadow-sm hover:shadow text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                Simpan Data Armada & Rekening
            </button>

            @if (session('status') === 'detail-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)" class="text-sm font-bold text-emerald-600 flex items-center gap-1.5 bg-emerald-50 px-3.5 py-2 rounded-lg border border-emerald-100">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    Data armada & rekening berhasil disimpan!
                </p>
            @endif
        </div>
    </form>
</section>
