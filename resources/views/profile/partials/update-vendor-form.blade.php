<section>
    <header class="flex items-start sm:items-center gap-4 mb-6">
        <div class="p-3 bg-orange-50 text-orange-500 rounded-xl shadow-sm border border-orange-100">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-bold text-gray-900">Detail Usaha Katering & Rekening Pencairan</h2>
            <p class="mt-1 text-sm text-gray-500">Lengkapi data kontak PIC operasional dan nomor rekening bank untuk pencairan termin pembayaran mingguan dari Koperasi.</p>
        </div>
    </header>

    <form method="post" action="{{ route('profile.updateDetail') }}" class="space-y-6">
        @csrf
        @method('patch')

        <!-- Bagian 1: Data Usaha & Kontak PIC -->
        <div class="space-y-4">
            <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2 border-b border-gray-100 pb-2">
                <svg class="w-4 h-4 text-[#138ecb]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                1. Informasi Dapur & Kontak WhatsApp
            </h3>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nama Usaha / Dapur Katering</label>
                <input type="text" name="nama_katering" value="{{ old('nama_katering', $user->vendor->nama_katering ?? '') }}" required placeholder="Contoh: Dapur Berkah Nusantara" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all text-sm">
                <x-input-error class="mt-2" :messages="$errors->get('nama_katering')" />
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">
                    Nomor Telepon / PIC (WhatsApp) <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="text" name="kontak_pic" value="{{ old('kontak_pic', $user->vendor->kontak_pic ?? '') }}" required placeholder="Contoh: 081234567890" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all font-mono text-sm">
                </div>
                <p class="text-xs text-gray-500 mt-1">Admin Koperasi akan langsung menghubungi nomor ini untuk konfirmasi pesanan dan konfirmasi pembayaran via WhatsApp.</p>
                <x-input-error class="mt-2" :messages="$errors->get('kontak_pic')" />
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Alamat Dapur Utama</label>
                <textarea name="alamat" rows="2" placeholder="Alamat lengkap lokasi pengolahan masakan katering" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all text-sm">{{ old('alamat', $user->vendor->alamat ?? '') }}</textarea>
                <x-input-error class="mt-2" :messages="$errors->get('alamat')" />
            </div>
        </div>

        <!-- Bagian 2: Rekening Bank Pencairan Dana -->
        <div class="space-y-4 pt-4 border-t border-gray-100">
            <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                    2. Rekening Bank Pencairan Dana Mingguan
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

            <div class="p-3.5 bg-blue-50/70 border border-blue-100 rounded-xl text-xs text-blue-800 leading-relaxed flex items-start gap-2.5">
                <svg class="w-4 h-4 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span>Nomor rekening ini akan digunakan Admin Koperasi untuk mentransfer pencairan termin mingguan (setiap Kamis). Pastikan data bank dan nama pemilik sesuai dengan buku rekening Anda.</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nama Bank</label>
                    <input list="bankList" type="text" name="bank_name" value="{{ old('bank_name', $user->bank_name ?? '') }}" placeholder="Pilih atau ketik bank (cth: BCA, Mandiri)" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all text-sm">
                    <datalist id="bankList">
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
                <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $user->bank_account_name ?? '') }}" placeholder="Contoh: CV BERKAH KATERING / NAMA PEMILIK" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all uppercase text-sm">
                <p class="text-xs text-gray-400 mt-1">Harus sama persis dengan nama yang tertera di rekening bank.</p>
                <x-input-error class="mt-2" :messages="$errors->get('bank_account_name')" />
            </div>
        </div>

        <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
            <button type="submit" class="px-6 py-2.5 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-bold transition-all shadow-sm hover:shadow text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                Simpan Profil & Rekening
            </button>

            @if (session('status') === 'detail-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)" class="text-sm font-bold text-emerald-600 flex items-center gap-1.5 bg-emerald-50 px-3.5 py-2 rounded-lg border border-emerald-100">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    Data profil & rekening berhasil disimpan!
                </p>
            @endif
        </div>
    </form>
</section>