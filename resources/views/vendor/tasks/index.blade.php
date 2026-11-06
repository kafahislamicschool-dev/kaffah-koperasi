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
                    const errorMessages = @json($errors->all());
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menyimpan',
                        html: errorMessages.join('<br>'),
                        customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        @php
            $vendorUser = auth()->user();
            $vendorProfile = $vendorUser->vendor;
            $isProfileComplete = !empty($vendorUser->bank_name) && !empty($vendorUser->bank_account) && !empty($vendorProfile?->kontak_pic);
        @endphp

        @if (!$isProfileComplete)
            <!-- Banner Peringatan Lengkapi Rekening & No. HP PIC -->
            <div class="mb-6 bg-gradient-to-r from-amber-50 to-orange-50 border-2 border-amber-300 rounded-xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-start gap-3.5">
                    <div class="p-2.5 bg-amber-500 text-white rounded-xl shadow-sm flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </div>
                    <div>
                        <h4 class="font-bold text-amber-950 text-base">Perhatian: Data Rekening Bank & Nomor WhatsApp Belum Lengkap!</h4>
                        <p class="text-xs sm:text-sm text-amber-800 mt-1 leading-relaxed">
                            Admin Koperasi memerlukan <strong>Nomor WhatsApp PIC</strong> dan <strong>Nomor Rekening Bank</strong> Anda untuk verifikasi dan mentransfer pencairan dana mingguan. Tombol pembayaran Admin terkunci jika data belum diisi.
                        </p>
                    </div>
                </div>
                <a href="{{ route('profile.edit') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-sm font-bold shadow transition-all whitespace-nowrap self-start md:self-auto">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    Lengkapi Profil & Rekening
                </a>
            </div>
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

        @php
            // Kelompokkan semua tugas vendor berdasarkan ID Kontrak
            $groupedByContract = $tasks->groupBy('catering_contract_id');
        @endphp

        @forelse ($groupedByContract as $contractId => $contractTasks)
            @php
                // Ambil data induk kontrak dari task pertama
                $contract = $contractTasks->first()->contract;
                
                // Kelompokkan lagi tugas di dalam kontrak ini berdasarkan Minggu
                $groupedByWeek = $contractTasks->groupBy(function($task) use ($contract) {
                    return $contract->getWeekLabelForDate($task->tanggal);
                });
            @endphp

            <div class="mb-8">
                <!-- Header Kontrak -->
                <div class="mb-4">
                    <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                        <svg class="w-6 h-6 text-[#138ecb]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        {{ $contract->judul_kontrak }}
                    </h3>
                    <p class="text-sm text-gray-500">Periode: <strong class="text-gray-700">{{ \Carbon\Carbon::parse($contract->start_date)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($contract->end_date)->translatedFormat('d M Y') }}</strong> | Harga Dasar: <strong class="text-blue-600">Rp {{ number_format($contract->harga_per_porsi, 0, ',', '.') }} / porsi</strong></p>
                </div>

                <div class="space-y-6">
                    @foreach($groupedByWeek as $weekLabel => $tasksInWeek)
                        @php
                            // Task hari libur tidak ditagihkan — angka vendor harus sama
                            // dengan angka admin (App\Support\CateringBilling).
                            $subTotalPorsi = \App\Support\CateringBilling::portionsOf($tasksInWeek);
                            $subTotalTagihan = $subTotalPorsi * $contract->harga_per_porsi;
                            
                            // Cek apakah Admin sudah bayar minggu ini
                            $payment = $contract->payments->where('week_label', $weekLabel)->first();
                        @endphp
                        
                        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
                            <!-- Header Minggu -->
                            <div class="p-4 bg-gray-50 border-b border-gray-200 flex flex-col sm:flex-row justify-between sm:items-center gap-3">
                                <h4 class="font-bold text-gray-800 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-[#138ecb]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    {{ $weekLabel }}
                                </h4>
                                <div class="flex items-center gap-4 bg-white px-4 py-2 rounded-lg border border-gray-200 shadow-sm">
                                    <span class="text-sm font-semibold text-gray-500">Total: <span class="text-gray-800">{{ $subTotalPorsi }} Porsi</span></span>
                                    <div class="w-px h-4 bg-gray-300"></div>
                                    <span class="text-sm font-bold text-[#138ecb]">Rp {{ number_format($subTotalTagihan, 0, ',', '.') }}</span>
                                </div>
                            </div>
                            
                            <!-- Tabel Jadwal -->
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-white">
                                        <tr>
                                            <th class="py-3 px-6 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Tanggal</th>
                                            <th class="py-3 px-6 text-center text-[11px] font-bold text-gray-400 uppercase tracking-wider">Porsi Fix</th>
                                            <th class="py-3 px-6 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Menu Masakan Anda</th>
                                            <th class="py-3 px-6 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status QC</th>
                                            <th class="py-3 px-6 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Opsi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @foreach ($tasksInWeek as $task)
                                            <tr class="hover:bg-blue-50/30 transition-colors">
                                                <td class="py-3 px-3 sm:py-4 sm:px-6 whitespace-nowrap">
                                                    <span class="text-sm font-bold text-gray-900 block">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('l') }}</span>
                                                    <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d M Y') }}</span>
                                                </td>
                                                
                                                <td class="py-3 px-3 sm:py-4 sm:px-6 text-center whitespace-nowrap">
                                                    <span class="inline-block px-3 py-1 bg-blue-50 text-blue-600 font-bold rounded-lg border border-blue-100 text-sm">
                                                        {{ $task->porsi_final }}
                                                    </span>
                                                </td>
                                                
                                                <td class="py-3 px-3 sm:py-4 sm:px-6">
                                                    @if($task->menu_1)
                                                        <div class="text-xs text-gray-700 font-medium">
                                                            1. {{ $task->menu_1 }} <br>
                                                            @if($task->menu_2) 2. {{ $task->menu_2 }} <br> @endif
                                                            @if($task->menu_3) 3. {{ $task->menu_3 }} <br> @endif
                                                            <span class="text-gray-400 italic">
                                                                + {{ ($task->menu_4 ? 1 : 0) + ($task->menu_5 ? 1 : 0) }} menu lainnya
                                                            </span>
                                                        </div>
                                                    @else
                                                        <span class="text-[11px] italic text-rose-500 font-medium bg-rose-50 px-2 py-0.5 rounded border border-rose-100">Belum diinput Vendor</span>
                                                    @endif
                                                </td>

                                                <td class="py-3 px-3 sm:py-4 sm:px-6">
                                                    <div class="flex flex-col items-start gap-1">
                                                        @if($task->status_menu === 'belum_input')
                                                            <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-gray-100 text-gray-600 uppercase tracking-wider">Belum Input</span>
                                                        @elseif($task->status_menu === 'menunggu_review')
                                                            <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-amber-100 text-amber-800 uppercase tracking-wider">Menunggu Review</span>
                                                        @elseif($task->status_menu === 'revisi')
                                                            <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-rose-100 text-rose-700 uppercase tracking-wider">Revisi</span>
                                                        @elseif($task->status_menu === 'disetujui')
                                                            <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider">Disetujui</span>
                                                        @endif

                                                        <!-- Catatan Revisi dari Admin -->
                                                        @if($task->status_menu === 'revisi' && !empty($task->catatan_admin))
                                                            <div class="mt-1.5 p-2 bg-rose-50 border-l-4 border-rose-500 rounded shadow-sm w-full max-w-[200px]">
                                                                <span class="block text-[10px] font-bold text-rose-700 uppercase mb-0.5">Catatan Admin:</span>
                                                                <span class="block text-[10px] text-rose-600 italic leading-tight">"{{ $task->catatan_admin }}"</span>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </td>

                                                <td class="py-3 px-3 sm:py-4 sm:px-6 text-right whitespace-nowrap">
                                                    @if(!$payment && in_array($task->status_menu, ['belum_input', 'menunggu_review', 'revisi']) && \Carbon\Carbon::parse($task->tanggal)->format('Y-m-d') >= \Carbon\Carbon::now('Asia/Jakarta')->format('Y-m-d'))
                                                        <button @click="taskData = { 
                                                                    id: '{{ $task->id }}', 
                                                                    tanggal: '{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d M Y') }}', 
                                                                    menu_1: '{{ $task->menu_1 ?? '' }}', menu_2: '{{ $task->menu_2 ?? '' }}',
                                                                    menu_3: '{{ $task->menu_3 ?? '' }}', menu_4: '{{ $task->menu_4 ?? '' }}',
                                                                    menu_5: '{{ $task->menu_5 ?? '' }}'
                                                                }; isModalOpen = true" 
                                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 border border-transparent rounded text-xs font-bold text-white hover:bg-blue-700 transition-all shadow-sm">
                                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                            {{ $task->status_menu === 'belum_input' ? 'Input Menu' : 'Ubah Menu' }}
                                                        </button>
                                                    @elseif($task->status_menu === 'disetujui')
                                                        <span class="inline-flex items-center gap-1 px-2 py-1.5 bg-emerald-50 border border-emerald-200 rounded text-[10px] font-bold text-emerald-600">
                                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                                            Siap Masak
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 px-2 py-1.5 bg-gray-50 border border-gray-200 rounded text-[10px] font-bold text-gray-400">
                                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                                            Ditutup
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Indikator Status Pencairan (ReadOnly untuk Vendor) -->
                            @if($payment)
                                <div class="bg-emerald-50 border-t border-emerald-100 p-4 flex flex-col sm:flex-row justify-between items-center gap-4">
                                    <div class="flex items-center gap-2 text-emerald-700 font-bold">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        LUNAS DITRANSFER ({{ \Carbon\Carbon::parse($payment->created_at)->translatedFormat('d M Y, H:i') }})
                                    </div>
                                    <a href="{{ route('payments.proof', ['type'=>'katering','id'=>$payment->id]) }}" target="_blank" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-bold transition-colors shadow-sm w-full sm:w-auto text-center">
                                        Lihat Bukti Transfer
                                    </a>
                                </div>
                            @else
                                <div class="bg-amber-50/50 border-t border-amber-100 p-4 flex items-center justify-center gap-2">
                                    <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span class="text-sm font-semibold text-amber-700">Pencairan termin ini sedang diproses oleh Admin.</span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white shadow-sm rounded-xl border border-gray-100 p-12 text-center">
                <div class="flex flex-col items-center justify-center text-gray-400">
                    <svg class="w-12 h-12 mb-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                    <p class="text-base font-medium text-gray-500">Belum ada penugasan katering dari Koperasi.</p>
                </div>
            </div>
        @endforelse

        <!-- MODAL INPUT MENU (Tidak berubah) -->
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