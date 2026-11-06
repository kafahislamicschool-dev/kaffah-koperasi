<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Manajemen Paket Katering
        </h2>
    </x-slot>

    <!-- Wrapper Alpine.js Utama -->
    <div x-data="{ isModalCreateOpen: false }" class="h-full w-full pb-10">
        
        <!-- Notifikasi SweetAlert -->
        @if (session('success'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: "{{ session('success') }}",
                        showConfirmButton: false,
                        timer: 2500,
                        customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        @if ($errors->any())
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menyimpan',
                        html: '{!! implode("<br>", $errors->all()) !!}',
                        customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        <!-- Container Utama -->
        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            <div class="p-6 sm:p-8">
                
                <!-- Header Tabel & Tombol Tambah -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-800">Katalog Paket Menu</h3>
                        <p class="text-sm text-gray-500 mt-1">Kelola daftar paket makanan yang akan ditawarkan kepada siswa.</p>
                    </div>
                    <button @click="isModalCreateOpen = true" class="flex items-center gap-2 bg-[#138ecb] hover:bg-[#107dac] text-white font-semibold py-2.5 px-5 rounded-lg transition-all shadow-sm hover:shadow-md">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Paket Baru
                    </button>
                </div>

                <!-- Tabel Data -->
                <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <table class="min-w-full divide-y divide-gray-200 bg-white">
                        <thead class="bg-gray-50/50">
                            <tr>
                                <th scope="col" class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Nama Paket</th>
                                <th scope="col" class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Harga (Rp)</th>
                                <th scope="col" class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                <th scope="col" class="py-3 px-3 sm:py-4 sm:px-6 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Opsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($packages as $package)
                                <tr x-data="{ isModalEditOpen: false }" class="hover:bg-blue-50/30 transition-colors group">
                                    <td class="py-3 px-3 sm:py-4 sm:px-6">
                                        <div class="flex flex-col">
                                            <span class="text-sm font-bold text-gray-900">{{ $package->nama_paket }}</span>
                                            <span class="text-xs text-gray-500 truncate max-w-[200px]">{{ $package->deskripsi ?? 'Tidak ada deskripsi' }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 text-sm font-bold text-[#138ecb]">
                                        Rp {{ number_format($package->harga, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 whitespace-nowrap">
                                        @if($package->is_active)
                                            <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 text-xs font-bold px-3 py-1 rounded-full border border-emerald-200">
                                                <div class="w-1.5 h-1.5 rounded-full bg-emerald-500"></div> Tersedia
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 bg-rose-50 text-rose-700 text-xs font-bold px-3 py-1 rounded-full border border-rose-200">
                                                <div class="w-1.5 h-1.5 rounded-full bg-rose-500"></div> Tidak Aktif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex items-center justify-end gap-2">
                                            <button @click="isModalEditOpen = true" title="Edit Paket" class="p-2 text-gray-400 hover:text-[#138ecb] hover:bg-blue-50 rounded-lg transition-all">
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>
                                            <form id="delete-form-{{ $package->id }}" action="{{ route('vendor.packages.destroy', $package->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" onclick="confirmDelete('{{ $package->id }}')" title="Hapus Paket" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-all">
                                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>

                                        <!-- MODAL EDIT PAKET -->
                                        <div x-show="isModalEditOpen" style="display: none;" 
                                             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                                             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4 text-left">
                                            
                                            <div @click.away="isModalEditOpen = false" class="bg-white w-full max-w-md rounded-xl shadow-2xl overflow-hidden cursor-default max-h-[95vh] flex flex-col">
                                                <div class="px-4 py-4 sm:px-6 sm:py-5 border-b border-gray-100 flex justify-between items-center flex-shrink-0">
                                                    <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                                                        <svg class="w-5 h-5 text-[#138ecb]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                                        Edit Paket Menu
                                                    </h3>
                                                    <button @click="isModalEditOpen = false" class="text-gray-400 hover:text-gray-600 bg-gray-50 hover:bg-gray-100 rounded-lg p-1">
                                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                                    </button>
                                                </div>
                                                
                                                <form action="{{ route('vendor.packages.update', $package->id) }}" method="POST" class="flex-1 min-h-0 flex flex-col">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1">
                                                        <div>
                                                            <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Paket</label>
                                                            <input type="text" name="nama_paket" value="{{ $package->nama_paket }}" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20">
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-semibold text-gray-700 mb-1">Harga (Rp)</label>
                                                            <input type="number" name="harga" value="{{ round($package->harga) }}" required min="0" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20">
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi / Catatan Menu</label>
                                                            <textarea name="deskripsi" rows="3" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20">{{ $package->deskripsi }}</textarea>
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-semibold text-gray-700 mb-1">Status Ketersediaan</label>
                                                            <select name="is_active" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20">
                                                                <option value="1" {{ $package->is_active ? 'selected' : '' }}>Tersedia / Aktif</option>
                                                                <option value="0" {{ !$package->is_active ? 'selected' : '' }}>Tidak Aktif</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3">
                                                        <button type="button" @click="isModalEditOpen = false" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition-colors">Batal</button>
                                                        <button type="submit" class="px-5 py-2.5 bg-[#138ecb] hover:bg-[#107dac] text-white rounded-lg font-semibold shadow-sm hover:shadow">Simpan Perubahan</button>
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
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                            </svg>
                                            <p class="text-base font-medium text-gray-500">Belum ada paket katering</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL CREATE PAKET BARU -->
        <div x-show="isModalCreateOpen" style="display: none;" 
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4 text-left">
            
            <div @click.away="isModalCreateOpen = false" class="bg-white w-full max-w-md rounded-xl shadow-2xl overflow-hidden cursor-default max-h-[95vh] flex flex-col">
                <div class="px-4 py-4 sm:px-6 sm:py-5 border-b border-gray-100 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#138ecb]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                        Tambah Paket Baru
                    </h3>
                    <button @click="isModalCreateOpen = false" class="text-gray-400 hover:text-gray-600 bg-gray-50 hover:bg-gray-100 rounded-lg p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                
                <form action="{{ route('vendor.packages.store') }}" method="POST" class="flex-1 min-h-0 flex flex-col">
                    @csrf
                    <div class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Paket</label>
                            <input type="text" name="nama_paket" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20" placeholder="Contoh: Paket Sehat Bulanan">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Harga (Rp)</label>
                            <input type="number" name="harga" required min="0" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20" placeholder="0">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi / Catatan Menu</label>
                            <textarea name="deskripsi" rows="3" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20" placeholder="Jelaskan isi paket atau ketentuan menu..."></textarea>
                        </div>
                    </div>
                    
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3">
                        <button type="button" @click="isModalCreateOpen = false" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition-colors">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-[#138ecb] hover:bg-[#107dac] text-white rounded-lg font-semibold shadow-sm hover:shadow">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- Script SweetAlert Konfirmasi Hapus -->
    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Hapus Paket?',
                text: "Data paket yang dihapus tidak dapat dikembalikan.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#9ca3af',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { popup: 'rounded-xl' }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            })
        }
    </script>
</x-app-layout>