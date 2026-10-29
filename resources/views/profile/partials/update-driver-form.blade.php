<section>
    <header class="flex items-start sm:items-center gap-4 mb-6">
        <div class="p-3 bg-purple-50 text-purple-500 rounded-xl shadow-sm border border-purple-100">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-bold text-gray-900">Detail Armada & Driver</h2>
            <p class="mt-1 text-sm text-gray-500">Lengkapi data kendaraan dan kontak darurat Anda di lapangan.</p>
        </div>
    </header>

    <form method="post" action="{{ route('profile.updateDetail') }}" class="space-y-5">
        @csrf
        @method('patch')

        <div class="flex flex-col sm:flex-row gap-5">
            <div class="flex-1">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nomor SIM (Opsional)</label>
                <input type="text" name="nomor_sim" value="{{ old('nomor_sim', $user->driver->nomor_sim ?? '') }}" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
                <x-input-error class="mt-2" :messages="$errors->get('nomor_sim')" />
            </div>
            <div class="flex-1">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Plat Nomor Kendaraan</label>
                <input type="text" name="plat_nomor" value="{{ old('plat_nomor', $user->driver->plat_nomor ?? '') }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all uppercase">
                <x-input-error class="mt-2" :messages="$errors->get('plat_nomor')" />
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-5">
            <div class="flex-[2]">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Jenis Kendaraan (Cth: Avanza Putih)</label>
                <input type="text" name="jenis_kendaraan" value="{{ old('jenis_kendaraan', $user->driver->jenis_kendaraan ?? '') }}" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
                <x-input-error class="mt-2" :messages="$errors->get('jenis_kendaraan')" />
            </div>
            <div class="flex-1">
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Kapasitas Kursi</label>
                <input type="number" name="kapasitas_kursi" value="{{ old('kapasitas_kursi', $user->driver->kapasitas_kursi ?? 4) }}" required min="1" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
                <x-input-error class="mt-2" :messages="$errors->get('kapasitas_kursi')" />
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Kontak Darurat (Istri / Keluarga)</label>
            <input type="text" name="kontak_darurat" value="{{ old('kontak_darurat', $user->driver->kontak_darurat ?? '') }}" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
            <x-input-error class="mt-2" :messages="$errors->get('kontak_darurat')" />
        </div>

        <div class="flex items-center gap-4 pt-3">
            <button type="submit" class="px-5 py-2.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-semibold transition-all shadow-sm hover:shadow">Simpan Detail</button>

            @if (session('status') === 'detail-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)" class="text-sm font-bold text-emerald-600 flex items-center gap-1.5 bg-emerald-50 px-3 py-1.5 rounded-lg border border-emerald-100">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    Berhasil disimpan
                </p>
            @endif
        </div>
    </form>
</section>