<section>
    <header class="flex items-start sm:items-center gap-4 mb-6">
        <div class="p-3 bg-orange-50 text-orange-500 rounded-xl shadow-sm border border-orange-100">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-bold text-gray-900">Detail Usaha Katering</h2>
            <p class="mt-1 text-sm text-gray-500">Lengkapi data operasional kemitraan katering Anda.</p>
        </div>
    </header>

    <form method="post" action="{{ route('profile.updateDetail') }}" class="space-y-5">
        @csrf
        @method('patch')

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nama Katering / Dapur</label>
            <input type="text" name="nama_katering" value="{{ old('nama_katering', $user->vendor->nama_katering ?? '') }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
            <x-input-error class="mt-2" :messages="$errors->get('nama_katering')" />
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Kontak Penanggung Jawab (WhatsApp)</label>
            <input type="text" name="kontak_pic" value="{{ old('kontak_pic', $user->vendor->kontak_pic ?? '') }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
            <x-input-error class="mt-2" :messages="$errors->get('kontak_pic')" />
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Alamat Dapur Utama</label>
            <textarea name="alamat" rows="3" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">{{ old('alamat', $user->vendor->alamat ?? '') }}</textarea>
            <x-input-error class="mt-2" :messages="$errors->get('alamat')" />
        </div>

        <div class="flex items-center gap-4 pt-3">
            <button type="submit" class="px-5 py-2.5 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-semibold transition-all shadow-sm hover:shadow">Simpan Detail</button>

            @if (session('status') === 'detail-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)" class="text-sm font-bold text-emerald-600 flex items-center gap-1.5 bg-emerald-50 px-3 py-1.5 rounded-lg border border-emerald-100">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    Berhasil disimpan
                </p>
            @endif
        </div>
    </form>
</section>