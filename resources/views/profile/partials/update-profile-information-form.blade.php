<section>
    <header class="flex items-start sm:items-center gap-4 mb-6">
        <div class="p-3 bg-blue-50 text-[#138ecb] rounded-xl shadow-sm border border-blue-100">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-bold text-gray-900">Informasi Profil</h2>
            <p class="mt-1 text-sm text-gray-500">Perbarui informasi nama dan alamat email akun Anda.</p>
        </div>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-5">
        @csrf
        @method('patch')

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nama Lengkap</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Alamat Email</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="username" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
            <x-input-error class="mt-2" :messages="$errors->get('email')" />
        </div>

        <div class="flex items-center gap-4 pt-4 mt-2 border-t border-gray-100">
            <button type="submit" class="px-5 py-2.5 bg-[#138ecb] hover:bg-[#107dac] text-white rounded-lg font-semibold transition-all shadow-sm hover:shadow">Simpan Perubahan</button>
        </div>
        
        <!-- Notifikasi SweetAlert -->
        @if (session('status') === 'profile-updated')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'success', 
                        title: 'Berhasil!', 
                        text: 'Informasi profil berhasil diperbarui.',
                        showConfirmButton: false, 
                        timer: 2500, 
                        customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif
    </form>
</section>