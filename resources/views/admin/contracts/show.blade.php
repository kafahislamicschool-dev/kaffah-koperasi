<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.contracts.index') }}" class="p-2 text-gray-400 hover:text-blue-500 hover:bg-blue-50 rounded-lg transition-colors">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Rincian Tagihan & Jadwal Katering
            </h2>
        </div>
    </x-slot>

    <!-- Wrapper Alpine.js untuk handle Modal Edit Porsi & Modal Review Menu -->
    <div x-data="{ isModalEditOpen: false, taskData: null, isModalReviewOpen: false, reviewData: null, statusMenuInput: 'disetujui' }" class="h-full w-full pb-10">
        
        @if (session('success'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'success', title: 'Berhasil!', text: "{{ session('success') }}",
                        showConfirmButton: false, timer: 2500, customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        <!-- Card Info Kontrak & Total Tagihan -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="md:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-center">
                <h3 class="text-2xl font-bold text-gray-800 mb-1">{{ $contract->judul_kontrak }}</h3>
                <div class="flex items-center gap-2 text-sm text-gray-500 mb-4">
                    <svg class="w-4 h-4 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                    Vendor: <span class="font-semibold text-gray-700">{{ $contract->vendor->name }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-sm bg-gray-50 p-3 rounded-lg border border-gray-100 w-full max-w-lg">
                    <div>
                        <span class="block text-xs font-bold text-gray-400 uppercase">Periode</span>
                        <span class="font-bold text-gray-700">{{ \Carbon\Carbon::parse($contract->start_date)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($contract->end_date)->translatedFormat('d M Y') }}</span>
                    </div>
                    <div class="hidden sm:block w-px h-8 bg-gray-200"></div>
                    <div>
                        <span class="block text-xs font-bold text-gray-400 uppercase">Harga Porsi</span>
                        <span class="font-bold text-blue-600">Rp {{ number_format($contract->harga_per_porsi, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
            
            <div class="bg-blue-600 rounded-xl shadow-sm border border-blue-700 p-6 text-white flex flex-col justify-center items-center text-center">
                <span class="text-sm font-medium text-blue-100 uppercase tracking-wider mb-2">Total Tagihan Sementara</span>
                <span class="text-4xl font-bold">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</span>
                <span class="text-xs text-blue-100 mt-3 bg-white/20 px-3 py-1 rounded-full border border-blue-400/50">Kalkulasi {{ $contract->tasks->count() }} Hari Aktif</span>
            </div>
        </div>

        <!-- Tabel Daftar Task Harian -->
        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-800">Jadwal Pengiriman Katering</h3>
                    <p class="text-sm text-gray-500">Otomatisasi hari Senin - Kamis. Sesuaikan porsi jika ada siswa yang absen.</p>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50/50">
                        <tr>
                            <th class="py-4 px-6 text-left text-xs font-bold text-gray-500 uppercase">Tanggal</th>
                            <th class="py-4 px-6 text-center text-xs font-bold text-gray-500 uppercase">Total Porsi</th>
                            <th class="py-4 px-6 text-left text-xs font-bold text-gray-500 uppercase">Menu Vendor</th>
                            <th class="py-4 px-6 text-left text-xs font-bold text-gray-500 uppercase">Status</th>
                            <th class="py-4 px-6 text-right text-xs font-bold text-gray-500 uppercase">Opsi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($contract->tasks as $task)
                            @php
                                $taskDate = \Carbon\Carbon::parse($task->tanggal)->startOfDay();
                                $today = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
                                $nowTime = \Carbon\Carbon::now('Asia/Jakarta')->format('H:i');
                                
                                $canEditPorsi = false;
                                if ($taskDate->gt($today)) {
                                    $canEditPorsi = true; // Hari depan bebas edit
                                } elseif ($taskDate->equalTo($today) && $nowTime < '09:00') {
                                    $canEditPorsi = true; // Hari-H bisa edit sebelum jam 09:00
                                }
                            @endphp
                            
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span class="text-sm font-bold text-gray-900 block">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('l') }}</span>
                                    <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d M Y') }}</span>
                                </td>
                                <td class="py-4 px-6 text-center whitespace-nowrap">
                                    <span class="inline-block px-4 py-1.5 bg-blue-50 text-blue-600 font-bold rounded-lg border border-blue-100">
                                        {{ $task->porsi_final }}
                                    </span>
                                </td>
                                <td class="py-4 px-6">
                                    @if($task->menu_1)
                                        <div class="text-xs text-gray-700 font-medium">
                                            1. {{ $task->menu_1 }} <br>
                                            2. {{ $task->menu_2 }} <br>
                                            3. {{ $task->menu_3 }} <br>
                                            <span class="text-gray-400 italic">+ {{ $task->menu_4 ? '2' : '0' }} menu lainnya</span>
                                        </div>
                                    @else
                                        <span class="text-xs italic text-rose-500 font-medium bg-rose-50 px-2.5 py-1 rounded border border-rose-100">Belum diinput Vendor</span>
                                    @endif
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap">
                                    @if($task->status === 'pending')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">Pending</span>
                                    @elseif($task->status === 'siap_dikirim')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">Siap Dikirim</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Selesai</span>
                                    @endif
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        
                                        <!-- Tombol Edit Absen -->
                                        @if($canEditPorsi)
                                            <button @click="taskData = { id: '{{ $task->id }}', tanggal: '{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d M Y') }}', porsi: '{{ $task->porsi_final }}' }; isModalEditOpen = true" 
                                                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-700 hover:bg-gray-50 hover:text-blue-600 transition-all shadow-sm">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                                Edit Absen
                                            </button>
                                        @else
                                            <!-- Indikator Terkunci -->
                                            <span class="inline-flex items-center gap-1.5 px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-xs font-bold text-gray-400 cursor-not-allowed" title="Ditutup setelah 09:00 WIB">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                                Terkunci
                                            </span>
                                        @endif
                                            
                                        <!-- Tombol QC / Review -->
                                        @if(in_array($task->status_menu, ['menunggu_review', 'revisi']))
                                            <button @click="reviewData = { 
                                                        id: '{{ $task->id }}', 
                                                        tanggal: '{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d M Y') }}',
                                                        menu_1: '{{ $task->menu_1 ?? '' }}',
                                                        menu_2: '{{ $task->menu_2 ?? '' }}',
                                                        menu_3: '{{ $task->menu_3 ?? '' }}',
                                                        menu_4: '{{ $task->menu_4 ?? '' }}',
                                                        menu_5: '{{ $task->menu_5 ?? '' }}'
                                                    }; isModalReviewOpen = true" 
                                                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-amber-500 border border-transparent rounded-lg text-xs font-bold text-white hover:bg-amber-600 transition-all shadow-sm">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                Review Menu
                                            </button>
                                        @endif

                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL EDIT PORSI ABSEN -->
        <div x-show="isModalEditOpen" style="display: none;" 
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4 text-left">
            
            <div @click.away="isModalEditOpen = false" class="bg-white w-full max-w-md mx-auto rounded-xl shadow-2xl overflow-hidden cursor-default">
                <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                    <h3 class="text-lg font-bold text-gray-800">Sesuaikan Porsi Harian</h3>
                    <button @click="isModalEditOpen = false" class="text-gray-400 hover:text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg p-1.5 transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                
                <form :action="`/admin/tasks/${taskData?.id}`" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="p-6">
                        <div class="mb-5 text-sm text-gray-600 bg-blue-50/50 p-3.5 rounded-lg border border-blue-100">
                            Ubah porsi untuk tanggal: <strong x-text="taskData?.tanggal" class="text-blue-600 block sm:inline mt-1 sm:mt-0"></strong>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Total Porsi Siswa (Setelah Potong Absen)</label>
                            <input type="number" name="porsi_final" :value="taskData?.porsi" required min="0" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500/20 text-lg font-semibold px-4 py-2.5">
                            <p class="text-xs text-gray-500 mt-2.5 leading-relaxed">* Tagihan ke vendor akan otomatis berkurang menyesuaikan porsi final ini.</p>
                        </div>
                    </div>
                    
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3">
                        <button type="button" @click="isModalEditOpen = false" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-bold hover:bg-gray-50 transition-colors">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold shadow-sm transition-colors">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL REVIEW MENU ADMIN -->
        <div x-show="isModalReviewOpen" style="display: none;" 
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4 text-left">
            
            <div @click.away="isModalReviewOpen = false" class="bg-white w-full max-w-lg mx-auto rounded-xl shadow-2xl overflow-hidden cursor-default flex flex-col max-h-[90vh]">
                <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 flex-shrink-0">
                    <h3 class="text-lg font-bold text-gray-800">Quality Control (Review Menu)</h3>
                    <button @click="isModalReviewOpen = false" class="text-gray-400 hover:text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg p-1.5 transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                
                <form :action="`/admin/tasks/${reviewData?.id}/review`" method="POST" class="flex-1 overflow-y-auto">
                    @csrf
                    @method('PUT')
                    <div class="p-6">
                        <div class="mb-5 text-sm text-gray-600 bg-blue-50 p-3.5 rounded-lg border border-blue-100">
                            Pengajuan vendor untuk tanggal: <strong x-text="reviewData?.tanggal" class="text-blue-600"></strong>
                        </div>
                        
                        <!-- Rincian Menu yang Diajukan -->
                        <div class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Daftar Menu:</h4>
                            <ul class="list-disc list-inside text-sm font-medium text-gray-800 space-y-1">
                                <li x-show="reviewData?.menu_1" x-text="reviewData?.menu_1"></li>
                                <li x-show="reviewData?.menu_2" x-text="reviewData?.menu_2"></li>
                                <li x-show="reviewData?.menu_3" x-text="reviewData?.menu_3"></li>
                                <li x-show="reviewData?.menu_4" x-text="reviewData?.menu_4"></li>
                                <li x-show="reviewData?.menu_5" x-text="reviewData?.menu_5"></li>
                            </ul>
                        </div>

                        <!-- Keputusan Admin -->
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Keputusan Review</label>
                                <select name="status_menu" x-model="statusMenuInput" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500/20 font-semibold">
                                    <option value="disetujui">Setujui Menu Ini (Siap Masak)</option>
                                    <option value="revisi">Tolak & Minta Vendor Revisi</option>
                                </select>
                            </div>

                            <!-- Textarea Alasan Revisi -->
                            <div x-show="statusMenuInput === 'revisi'" style="display: none;">
                                <label class="block text-sm font-semibold text-rose-700 mb-1">Catatan / Alasan Revisi <span class="text-rose-500">*</span></label>
                                <textarea name="catatan_admin" rows="3" :required="statusMenuInput === 'revisi'" class="w-full rounded-lg border-rose-300 shadow-sm focus:border-rose-500 focus:ring focus:ring-rose-500/20 text-sm" placeholder="Contoh: Tolong ganti sosis bakar dengan telur rebus karena..."></textarea>
                                <p class="text-xs text-rose-500 mt-1">Jelaskan secara spesifik menu mana yang harus diganti.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3 flex-shrink-0">
                        <button type="button" @click="isModalReviewOpen = false" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-bold hover:bg-gray-50 transition-colors">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold shadow-sm transition-colors">Simpan Keputusan</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>