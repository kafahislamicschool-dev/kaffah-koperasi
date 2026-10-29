<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Pengaturan Akun & Keamanan
        </h2>
    </x-slot>

    <div class="w-full space-y-6 pb-10">
        
        <!-- Card 1: Informasi Profil -->
        <div class="p-6 sm:p-8 bg-white shadow-sm rounded-xl border border-gray-100">
            <div class="max-w-3xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <!-- Card 2: Ubah Password -->
        <div class="p-6 sm:p-8 bg-white shadow-sm rounded-xl border border-gray-100">
            <div class="max-w-3xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <!-- Card 3: Detail Operasional (Hanya Muncul untuk Vendor dan Driver) -->
        @if(auth()->user()->role === 'vendor' || auth()->user()->role === 'driver')
            <div class="p-6 sm:p-8 bg-white shadow-sm rounded-xl border border-gray-100">
                <div class="max-w-3xl">
                    @if(auth()->user()->role === 'vendor')
                        @include('profile.partials.update-vendor-form')
                    @elseif(auth()->user()->role === 'driver')
                        @include('profile.partials.update-driver-form')
                    @endif
                </div>
            </div>
        @endif

    </div>
</x-app-layout>