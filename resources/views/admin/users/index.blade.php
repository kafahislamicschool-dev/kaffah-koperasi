<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manajemen Data Pengguna') }}
        </h2>
    </x-slot>

    <!-- Wrapper Alpine.js Utama -->
    <div x-data="{ isModalCreateOpen: false }" class="h-full w-full pb-10">
        
        <!-- Script SweetAlert untuk Notifikasi Sukses -->
        @if (session('success'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: "{{ session('success') }}",
                        showConfirmButton: false,
                        timer: 2500,
                        customClass: {
                            popup: 'rounded-xl'
                        }
                    });
                });
            </script>
        @endif

        <!-- Script SweetAlert untuk Error Validasi -->
        @if ($errors->any())
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menyimpan',
                        html: '{!! implode("<br>", $errors->all()) !!}',
                        customClass: {
                            popup: 'rounded-xl'
                        }
                    });
                });
            </script>
        @endif

        <!-- Container Utama (Desain Clean & Modern) -->
        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            <div class="p-6 sm:p-8">
                
                <!-- Header Tabel & Tombol Tambah -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-800">Daftar Kemitraan & Akses</h3>
                        <p class="text-sm text-gray-500 mt-1">Kelola akun operasional untuk vendor katering dan armada jemputan.</p>
                    </div>
                    <button @click="isModalCreateOpen = true" class="flex items-center gap-2 bg-[#138ecb] hover:bg-[#107dac] text-white font-semibold py-2.5 px-5 rounded-lg transition-all shadow-sm hover:shadow-md">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Pengguna
                    </button>
                </div>

                <!-- Tabel Data -->
                <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <table class="min-w-full divide-y divide-gray-200 bg-white">
                        <thead class="bg-gray-50/50">
                            <tr>
                                <th scope="col" class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Nama & Email</th>
                                <th scope="col" class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Peran (Role)</th>
                                <th scope="col" class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Status Akses</th>
                                <th scope="col" class="py-3 px-3 sm:py-4 sm:px-6 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Opsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($users as $user)
                                <!-- Alpine Component per Baris untuk Modal Edit -->
                                <tr x-data="{ isModalEditOpen: false }" class="hover:bg-blue-50/30 transition-colors group">
                                    <td class="py-3 px-3 sm:py-4 sm:px-6">
                                        <div class="flex flex-col">
                                            <span class="text-sm font-bold text-gray-900">{{ $user->name }}</span>
                                            <span class="text-sm text-gray-500">{{ $user->email }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 whitespace-nowrap">
                                        @if($user->role === 'vendor')
                                            <span class="inline-flex items-center gap-1.5 bg-orange-50 text-orange-700 text-xs font-bold px-3 py-1 rounded-full border border-orange-200">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                                                Vendor Katering
                                            </span>
                                        @elseif($user->role === 'driver')
                                            <span class="inline-flex items-center gap-1.5 bg-purple-50 text-purple-700 text-xs font-bold px-3 py-1 rounded-full border border-purple-200">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                                                Driver Jemputan
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 whitespace-nowrap">
                                        @if($user->is_active)
                                            <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 text-xs font-bold px-3 py-1 rounded-full border border-emerald-200">
                                                <div class="w-1.5 h-1.5 rounded-full bg-emerald-500"></div>
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 bg-rose-50 text-rose-700 text-xs font-bold px-3 py-1 rounded-full border border-rose-200">
                                                <div class="w-1.5 h-1.5 rounded-full bg-rose-500"></div>
                                                Diblokir
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex items-center justify-end gap-2">
                                            
                                            <!-- Tombol Trigger Modal Edit -->
                                            <button @click="isModalEditOpen = true" title="Edit Data" class="p-2 text-gray-400 hover:text-[#138ecb] hover:bg-blue-50 rounded-lg transition-all">
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>
                                            
                                            <!-- Form Delete & Trigger SweetAlert -->
                                            <form id="delete-form-{{ $user->id }}" action="{{ route('users.destroy', $user->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" onclick="confirmDelete('{{ $user->id }}')" title="Hapus Permanen" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-all">
                                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </form>
                                            
                                        </div>

                                        <!-- ========================================== -->
                                        <!-- MODAL EDIT PENGGUNA -->
                                        <!-- ========================================== -->
                                        <div x-show="isModalEditOpen" 
                                             style="display: none;" 
                                             x-transition:enter="transition ease-out duration-200"
                                             x-transition:enter-start="opacity-0 scale-95"
                                             x-transition:enter-end="opacity-100 scale-100"
                                             x-transition:leave="transition ease-in duration-150"
                                             x-transition:leave-start="opacity-100 scale-100"
                                             x-transition:leave-end="opacity-0 scale-95"
                                             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4 text-left">
                                            
                                            <div @click.away="isModalEditOpen = false" class="bg-white w-full max-w-lg rounded-xl shadow-2xl overflow-hidden cursor-default max-h-[95vh] flex flex-col">
                                                <div class="px-4 py-4 sm:px-6 sm:py-5 border-b border-gray-100 flex justify-between items-center flex-shrink-0">
                                                    <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                                                        <svg class="w-5 h-5 text-[#138ecb]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                                        Edit Pengguna
                                                    </h3>
                                                    <button @click="isModalEditOpen = false" class="text-gray-400 hover:text-gray-600 transition-colors bg-gray-50 hover:bg-gray-100 rounded-lg p-1">
                                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                                    </button>
                                                </div>
                                                
                                                <form action="{{ route('users.update', $user->id) }}" method="POST" class="flex-1 min-h-0 flex flex-col">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="p-4 sm:p-6 space-y-4 sm:space-y-5 overflow-y-auto flex-1">
                                                        <div>
                                                            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nama Lengkap</label>
                                                            <input type="text" name="name" value="{{ $user->name }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Alamat Email</label>
                                                            <input type="email" name="email" value="{{ $user->email }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Ganti Password <span class="text-xs text-gray-400 font-normal ml-1">(Kosongkan jika tidak diubah)</span></label>
                                                            <input type="password" name="password" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all" placeholder="••••••••">
                                                        </div>
                                                        <div class="flex flex-col sm:flex-row gap-5">
                                                            <div class="flex-1">
                                                                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Peran Sistem</label>
                                                                <select name="role" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
                                                                    <option value="vendor" {{ $user->role == 'vendor' ? 'selected' : '' }}>Vendor Katering</option>
                                                                    <option value="driver" {{ $user->role == 'driver' ? 'selected' : '' }}>Driver Jemputan</option>
                                                                </select>
                                                            </div>
                                                            <div class="flex-1">
                                                                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Status Akses</label>
                                                                <select name="is_active" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
                                                                    <option value="1" {{ $user->is_active ? 'selected' : '' }}>Aktif</option>
                                                                    <option value="0" {{ !$user->is_active ? 'selected' : '' }}>Blokir</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="px-4 py-3 sm:px-6 sm:py-4 bg-gray-50 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3 rounded-b-xl flex-shrink-0">
                                                        <button type="button" @click="isModalEditOpen = false" class="w-full sm:w-auto px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition-colors">Batal</button>
                                                        <button type="submit" class="px-5 py-2.5 bg-[#138ecb] hover:bg-[#107dac] text-white rounded-lg font-semibold transition-all shadow-sm hover:shadow">Simpan Perubahan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-12 text-center">
                                        <div class="flex flex-col items-center justify-center text-gray-400">
                                            <svg class="w-12 h-12 mb-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                            </svg>
                                            <p class="text-base font-medium text-gray-500">Belum ada pengguna yang terdaftar</p>
                                            <p class="text-sm">Klik tombol tambah pengguna untuk memulai.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL CREATE PENGGUNA BARU -->
        <!-- ========================================== -->
        <div x-show="isModalCreateOpen" 
             style="display: none;" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4 text-left">
            
            <div @click.away="isModalCreateOpen = false" class="bg-white w-full max-w-lg rounded-xl shadow-2xl overflow-hidden cursor-default max-h-[95vh] flex flex-col">
                <div class="px-4 py-4 sm:px-6 sm:py-5 border-b border-gray-100 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#138ecb]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                        Tambah Pengguna Baru
                    </h3>
                    <button @click="isModalCreateOpen = false" class="text-gray-400 hover:text-gray-600 transition-colors bg-gray-50 hover:bg-gray-100 rounded-lg p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                
                <form action="{{ route('users.store') }}" method="POST" class="flex-1 min-h-0 flex flex-col">
                    @csrf
                    <div class="p-4 sm:p-6 space-y-4 sm:space-y-5 overflow-y-auto flex-1">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Nama Lengkap</label>
                            <input type="text" name="name" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all" placeholder="Masukkan nama lengkap">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Alamat Email</label>
                            <input type="email" name="email" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all" placeholder="email@contoh.com">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Password Default</label>
                            <input type="password" name="password" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all" placeholder="Buat kata sandi awal">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Peran Sistem</label>
                            <select name="role" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
                                <option value="vendor">Vendor Katering</option>
                                <option value="driver">Driver Jemputan</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="px-4 py-3 sm:px-6 sm:py-4 bg-gray-50 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3 rounded-b-xl flex-shrink-0">
                        <button type="button" @click="isModalCreateOpen = false" class="w-full sm:w-auto px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition-colors">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-[#138ecb] hover:bg-[#107dac] text-white rounded-lg font-semibold transition-all shadow-sm hover:shadow">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- Script SweetAlert Konfirmasi Hapus -->
    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Konfirmasi Penghapusan',
                text: "Aksi ini tidak dapat dibatalkan. Yakin ingin melanjutkan?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#9ca3af',
                confirmButtonText: 'Ya, Hapus Data',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-xl'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            })
        }
    </script>
</x-app-layout>