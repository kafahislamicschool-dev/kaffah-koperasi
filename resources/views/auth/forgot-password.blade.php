<x-guest-layout>
    <div class="min-h-screen flex flex-col justify-center items-center p-6 bg-slate-50">
        <div class="w-full max-w-md bg-white rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-100 p-8 sm:p-10">
            <!-- Brand -->
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 bg-[#138ecb] rounded-xl flex items-center justify-center text-white shadow-sm font-black">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 14l9-5-9-5-9 5 9 5z"></path></svg>
                </div>
                <div>
                    <h3 class="font-black text-lg text-gray-900 leading-tight">Koperasi Kaffah</h3>
                    <p class="text-xs text-gray-500">Reset Kata Sandi Akun</p>
                </div>
            </div>

            <div class="mb-5 text-xs text-gray-600 leading-relaxed bg-blue-50/60 p-3.5 rounded-xl border border-blue-100">
                Lupa kata sandi Anda? Masukkan alamat email yang terdaftar, dan kami akan mengirimkan tautan reset kata sandi ke email Anda.
            </div>

            <!-- Session Status -->
            <x-auth-session-status class="mb-4" :status="session('status')" />

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf

                <!-- Email Address -->
                <div>
                    <x-input-label for="email" :value="__('Alamat Email Terdaftar')" class="text-xs font-bold uppercase tracking-wider text-gray-700" />
                    <x-text-input id="email" class="block mt-1 w-full rounded-xl py-3 border-gray-200 focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 text-sm" type="email" name="email" :value="old('email')" required autofocus placeholder="nama@email.com" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                    <a href="{{ route('login') }}" class="text-xs font-bold text-gray-500 hover:text-gray-800 transition-colors order-2 sm:order-1">
                        &larr; Kembali ke Login
                    </a>
                    <button type="submit" class="w-full sm:w-auto px-5 py-3 rounded-xl bg-gradient-to-r from-[#138ecb] to-[#107dac] text-white font-bold text-xs tracking-wider uppercase shadow-md hover:shadow-lg transition-all order-1 sm:order-2">
                        Kirim Link Reset
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-guest-layout>
