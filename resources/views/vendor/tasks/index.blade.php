<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Jadwal & Pengajuan Menu Katering
        </h2>
    </x-slot>

    <div x-data="{ isModalOpen: false, taskData: null }" class="h-full w-full pb-10">
        
        @if (session('success'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'success', title: 'Berhasil!', text: "{{ session('success') }}",
                        showConfirmButton: false, timer: 3000, customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        @if ($errors->any())
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'error', title: 'Gagal Menyimpan', html: '{!! implode("<br>", $errors->all()) !!}',
                        customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        <!-- Banner Informasi Flow QC -->
        <div class="mb-6 bg-blue-50 border border-blue-200 rounded-xl p-4 flex items-start gap-4">
            <div class="p-2 bg-blue-100 rounded-lg text-blue-600">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
            <div>
                <h4 class="font-bold text-blue-900">Alur Pengajuan Menu (Quality Control)</h4>
                <p class="text-sm text-blue-800 mt-1">
                    Silakan input daftar menu masakan Anda untuk setiap tanggal penugasan. Setelah disimpan, status akan menjadi <strong class="text-amber-600">Menunggu Review</strong>. Admin Koperasi akan mengecek gizi dan kesesuaian menu. Jika disetujui, Anda dapat mulai memasak sesuai porsi yang tertera.
                </p>
            </div>
        </div>

        <!-- Tabel Daftar Penugasan -->
        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            <div class="p-6 sm:p-8 border-b border-gray-100">
                <h3 class="text-lg font-bold text-gray-800">Daftar Jadwal Penugasan Aktif</h3>
                <p class="text-sm text-gray-500">Lihat porsi harian dan input menu masakan Anda di sini.</p>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50/50">
                        <tr>
                            <th class="py-4 px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Tanggal Penugasan</th>
                            <th class="py-4 px-6 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Porsi Fix</th>
                            <th class="py-4 px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Menu Masakan Anda</th>
                            <th class="py-4 px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Status Menu</th>
                            <th class="py-4 px-6 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Opsi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($tasks as $task)
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span class="text-sm font-bold text-gray-900 block">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('l') }}</span>
                                    <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d F Y') }}</span>
                                    <span class="text-[10px] font-bold text-blue-500 uppercase block mt-1">{{ $task->contract->judul_kontrak }}</span>
                                </td>
                                
                                <td class="py-4 px-6 text-center whitespace-nowrap">
                                    <span class="inline-block px-4 py-1.5 bg-blue-50 text-blue-600 font-bold rounded-lg border border-blue-100 text-lg shadow-sm">
                                        {{ $task->porsi_final }}
                                    </span>
                                </td>
                                
                                <td class="py-4 px-6">
                                    @if($task->menu_1)
                                        <div class="text-sm text-gray-700 font-medium">
                                            <ul class="list-disc list-inside">
                                                <li>{{ $task->menu_1 }}</li>
                                                @if($task->menu_2) <li>{{ $task->menu_2 }}</li> @endif
                                                @if($task->menu_3) <li>{{ $task->menu_3 }}</li> @endif
                                                @if($task->menu_4) <li>{{ $task->menu_4 }}</li> @endif
                                                @if($task->menu_5) <li>{{ $task->menu_5 }}</li> @endif
                                            </ul>
                                        </div>
                                    @else
                                        <span class="text-xs italic text-gray-400">Belum ada menu yang diinput.</span>
                                    @endif
                                </td>

                                <td class="py-4 px-6">
                                    <div class="flex flex-col items-start gap-1">
                                        @if($task->status_menu === 'belum_input')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-600 border border-gray-200">Belum Input</span>
                                        @elseif($task->status_menu === 'menunggu_review')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">Menunggu Review Admin</span>
                                        @elseif($task->status_menu === 'revisi')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200">Perlu Revisi Menu</span>
                                        @elseif($task->status_menu === 'disetujui')
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Menu Disetujui</span>
                                        @endif

                                        <!-- Blok Menampilkan Catatan Revisi Admin -->
                                        @if($task->status_menu === 'revisi' && !empty($task->catatan_admin))
                                            <div class="mt-2 p-3 bg-rose-50 border-l-4 border-rose-500 rounded-r shadow-sm w-full max-w-sm">
                                                <div class="flex items-start gap-2">
                                                    <svg class="w-4 h-4 text-rose-500 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                                                    <div>
                                                        <span class="block text-xs font-bold text-rose-700 uppercase mb-0.5">Catatan Admin:</span>
                                                        <span class="block text-xs text-rose-600 italic">"{{ $task->catatan_admin }}"</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </td>

                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    @if(in_array($task->status_menu, ['belum_input', 'menunggu_review', 'revisi']) && \Carbon\Carbon::parse($task->tanggal)->format('Y-m-d') >= \Carbon\Carbon::now('Asia/Jakarta')->format('Y-m-d'))
                                        <button @click="taskData = { 
                                                    id: '{{ $task->id }}', 
                                                    tanggal: '{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d M Y') }}', 
                                                    menu_1: '{{ $task->menu_1 ?? '' }}',
                                                    menu_2: '{{ $task->menu_2 ?? '' }}',
                                                    menu_3: '{{ $task->menu_3 ?? '' }}',
                                                    menu_4: '{{ $task->menu_4 ?? '' }}',
                                                    menu_5: '{{ $task->menu_5 ?? '' }}'
                                                }; isModalOpen = true" 
                                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 border border-transparent rounded-lg text-xs font-bold text-white hover:bg-blue-700 transition-all shadow-sm">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                            {{ $task->status_menu === 'belum_input' ? 'Input Menu' : 'Revisi/Ubah Menu' }}
                                        </button>
                                    @elseif($task->status_menu === 'disetujui')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-50 border border-emerald-200 rounded-lg text-xs font-bold text-emerald-600 cursor-default">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                            Sudah Disetujui (Terkunci)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs font-bold text-gray-400 cursor-not-allowed">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                            Terkunci (Jadwal Lewat)
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center">
                                    <div class="flex flex-col items-center justify-center text-gray-400">
                                        <svg class="w-12 h-12 mb-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                                        <p class="text-base font-medium text-gray-500">Belum ada penugasan dari Koperasi.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL INPUT MENU -->
        <div x-show="isModalOpen" style="display: none;" 
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4 text-left">
            
            <div @click.away="isModalOpen = false" class="bg-white w-full max-w-lg mx-auto rounded-xl shadow-2xl overflow-hidden cursor-default flex flex-col max-h-[90vh]">
                <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 flex-shrink-0">
                    <h3 class="text-lg font-bold text-gray-800">Ajukan Daftar Menu</h3>
                    <button @click="isModalOpen = false" class="text-gray-400 hover:text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg p-1.5 transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                
                <form :action="`/vendor/tasks/${taskData?.id}/menu`" method="POST" class="flex-1 overflow-y-auto">
                    @csrf
                    @method('PUT')
                    <div class="p-6">
                        <div class="mb-5 text-sm text-gray-600 bg-blue-50 p-3.5 rounded-lg border border-blue-100">
                            Silakan masukkan menu untuk tanggal: <strong x-text="taskData?.tanggal" class="text-blue-600"></strong>
                        </div>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Menu Utama 1 <span class="text-red-500">*</span></label>
                                <input type="text" name="menu_1" :value="taskData?.menu_1" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500/20" placeholder="Contoh: Nasi Putih">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Menu Utama 2</label>
                                <input type="text" name="menu_2" :value="taskData?.menu_2" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500/20" placeholder="Contoh: Ikan Kakap Asam Manis">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Menu Pendamping / Sayur</label>
                                <input type="text" name="menu_3" :value="taskData?.menu_3" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500/20" placeholder="Contoh: Capcay Sayur">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Camilan / Lauk Tambahan</label>
                                <input type="text" name="menu_4" :value="taskData?.menu_4" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500/20" placeholder="Contoh: Sosis Bakar">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Buah / Minuman</label>
                                <input type="text" name="menu_5" :value="taskData?.menu_5" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500/20" placeholder="Contoh: Buah Apel">
                            </div>
                        </div>
                    </div>
                    
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3 flex-shrink-0">
                        <button type="button" @click="isModalOpen = false" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-bold hover:bg-gray-50 transition-colors">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold shadow-sm transition-colors">Ajukan Menu</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>