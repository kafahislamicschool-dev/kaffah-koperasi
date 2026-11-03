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
        
        @if ($errors->any())
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'error', title: 'Terjadi Kesalahan', html: '{!! implode("<br>", $errors->all()) !!}',
                        customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        <!-- Card Info Kontrak -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
            <h3 class="text-2xl font-bold text-gray-800 mb-1">{{ $contract->judul_kontrak }}</h3>
            <div class="flex items-center gap-2 text-sm text-gray-500 mb-4">
                <svg class="w-4 h-4 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                Vendor: <span class="font-semibold text-gray-700">{{ $contract->vendor->name }}</span>
            </div>
            
            <!-- Grid 3 Kolom Ringkasan Tagihan -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-gray-100">
                <div class="bg-blue-50 p-4 rounded-xl border border-blue-100">
                    <span class="block text-xs font-bold text-blue-500 uppercase tracking-wider mb-1">Total Tagihan (Estimasi)</span>
                    <span class="text-2xl font-bold text-blue-700">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</span>
                </div>
                <div class="bg-emerald-50 p-4 rounded-xl border border-emerald-100">
                    <span class="block text-xs font-bold text-emerald-500 uppercase tracking-wider mb-1">Total Sudah Dibayar</span>
                    <span class="text-2xl font-bold text-emerald-700">Rp {{ number_format($totalDibayar, 0, ',', '.') }}</span>
                </div>
                <div class="bg-amber-50 p-4 rounded-xl border border-amber-100">
                    <span class="block text-xs font-bold text-amber-500 uppercase tracking-wider mb-1">Sisa Tagihan</span>
                    <span class="text-2xl font-bold text-amber-700">Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- INFO REKENING -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8 flex flex-col md:flex-row justify-between gap-6">
            <div class="flex-1">
                <h4 class="text-sm font-bold text-gray-500 uppercase tracking-wider mb-3">Informasi Rekening Vendor</h4>
                @if($contract->vendor->bank_name && $contract->vendor->bank_account)
                    <div class="bg-blue-50 p-4 rounded-lg border border-blue-100 flex items-start gap-3 w-max">
                        <div class="p-2 bg-white rounded shadow-sm text-blue-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                        </div>
                        <div>
                            <div class="font-bold text-gray-900 text-lg">{{ $contract->vendor->bank_name }}</div>
                            <div class="font-mono text-blue-700 font-semibold tracking-wider text-lg">{{ $contract->vendor->bank_account }}</div>
                            <div class="text-sm text-gray-600 mt-1">a.n. <span class="font-bold uppercase">{{ $contract->vendor->bank_account_name }}</span></div>
                        </div>
                    </div>
                @else
                    <div class="bg-amber-50 p-4 rounded-lg border border-amber-100 text-amber-700 text-sm font-medium flex items-center gap-2">
                        Vendor belum melengkapi data rekening bank di profilnya.
                    </div>
                @endif
            </div>
        </div>

        <div class="mb-4">
            <h3 class="text-lg font-bold text-gray-800">Rincian Jadwal & Tagihan (Per Minggu)</h3>
            <p class="text-sm text-gray-500">Tagihan dikalkulasi per minggu untuk mempermudah pencairan termin.</p>
        </div>

        @php
            $groupedTasks = $contract->tasks->groupBy(function($task) use ($contract) {
                $start = \Carbon\Carbon::parse($contract->start_date)->startOfWeek(\Carbon\Carbon::MONDAY);
                $taskDate = \Carbon\Carbon::parse($task->tanggal)->startOfWeek(\Carbon\Carbon::MONDAY);
                $weekNumber = $start->diffInWeeks($taskDate) + 1;
                $weekStartStr = $taskDate->translatedFormat('d M');
                $weekEndStr = $taskDate->copy()->endOfWeek(\Carbon\Carbon::SUNDAY)->translatedFormat('d M Y');
                return "Minggu ke-{$weekNumber} ({$weekStartStr} - {$weekEndStr})";
            });
        @endphp

        <div class="space-y-6">
            @foreach($groupedTasks as $weekLabel => $tasksInWeek)
                @php
                    $subTotalPorsi = $tasksInWeek->sum('porsi_final');
                    $subTotalTagihan = $subTotalPorsi * $contract->harga_per_porsi;
                    
                    // Cek apakah minggu ini sudah dibayar di tabel contract_payments
                    $payment = $contract->payments->where('week_label', $weekLabel)->first();
                @endphp
                
                <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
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
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-white">
                                <tr>
                                    <th class="py-3 px-6 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Tanggal</th>
                                    <th class="py-3 px-6 text-center text-[11px] font-bold text-gray-400 uppercase tracking-wider">Porsi</th>
                                    <th class="py-3 px-6 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Menu Vendor</th>
                                    <th class="py-3 px-6 text-left text-[11px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                                    <th class="py-3 px-6 text-right text-[11px] font-bold text-gray-400 uppercase tracking-wider">Opsi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($tasksInWeek as $task)
                                    @php
                                        $taskDateStr = \Carbon\Carbon::parse($task->tanggal)->format('Y-m-d');
                                        $todayStr = \Carbon\Carbon::now('Asia/Jakarta')->format('Y-m-d');
                                        $nowTime = \Carbon\Carbon::now('Asia/Jakarta')->format('H:i');
                                        
                                        $canEditPorsi = false;
                                        // Porsi bisa diedit asalkan MINGGU INI BELUM DIBAYAR
                                        if (!$payment && $taskDateStr > $todayStr) {
                                            $canEditPorsi = true;
                                        } elseif (!$payment && $taskDateStr === $todayStr && $nowTime < '09:00') {
                                            $canEditPorsi = true;
                                        }
                                    @endphp
                                    <tr class="hover:bg-blue-50/30 transition-colors">
                                        <td class="py-3 px-6 whitespace-nowrap">
                                            <span class="text-sm font-bold text-gray-900 block">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('l') }}</span>
                                            <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d M Y') }}</span>
                                        </td>
                                        <td class="py-3 px-6 text-center whitespace-nowrap">
                                            <span class="inline-block px-3 py-1 bg-blue-50 text-blue-600 font-bold rounded-lg border border-blue-100 text-sm">
                                                {{ $task->porsi_final }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-6">
                                            @if($task->menu_1)
                                                <div class="text-xs text-gray-700 font-medium">
                                                    1. {{ $task->menu_1 }} <br>
                                                    2. {{ $task->menu_2 }} <br>
                                                    3. {{ $task->menu_3 }}
                                                </div>
                                            @else
                                                <span class="text-[11px] italic text-rose-500 font-medium bg-rose-50 px-2 py-0.5 rounded border border-rose-100">Belum diinput Vendor</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-6 whitespace-nowrap">
                                            @if($task->status === 'pending')
                                                <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-amber-100 text-amber-800 uppercase tracking-wider">Pending</span>
                                            @elseif($task->status === 'siap_dikirim')
                                                <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-blue-100 text-blue-800 uppercase tracking-wider">Siap Dikirim</span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-1 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider">Selesai</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-6 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-2">
                                                @if($canEditPorsi)
                                                    <button @click="taskData = { id: '{{ $task->id }}', tanggal: '{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d M Y') }}', porsi: '{{ $task->porsi_final }}' }; isModalEditOpen = true" 
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-300 rounded text-xs font-bold text-gray-700 hover:bg-gray-50 hover:text-blue-600 transition-all shadow-sm">
                                                        Edit
                                                    </button>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2 py-1.5 bg-gray-50 border border-gray-200 rounded text-[11px] font-bold text-gray-400 cursor-not-allowed">
                                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                                        Terkunci
                                                    </span>
                                                @endif
                                                    
                                                @if(in_array($task->status_menu, ['menunggu_review', 'revisi']))
                                                    <button @click="reviewData = { 
                                                                id: '{{ $task->id }}', 
                                                                tanggal: '{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d M Y') }}',
                                                                menu_1: '{{ $task->menu_1 ?? '' }}', menu_2: '{{ $task->menu_2 ?? '' }}', menu_3: '{{ $task->menu_3 ?? '' }}',
                                                                menu_4: '{{ $task->menu_4 ?? '' }}', menu_5: '{{ $task->menu_5 ?? '' }}'
                                                            }; isModalReviewOpen = true" 
                                                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-amber-500 rounded text-xs font-bold text-white hover:bg-amber-600 transition-all shadow-sm">
                                                        Review
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- FOOTER MINGGUAN (Tombol Bayar / Status Lunas) -->
                    @if($payment)
                        <div class="bg-emerald-50 border-t border-emerald-100 p-4 flex flex-col sm:flex-row justify-between items-center gap-4">
                            <div class="flex items-center gap-2 text-emerald-700 font-bold">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                LUNAS DIBAYARKAN ({{ \Carbon\Carbon::parse($payment->created_at)->translatedFormat('d M Y, H:i') }})
                            </div>
                            <a href="{{ Storage::url($payment->payment_proof_path) }}" target="_blank" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-bold transition-colors shadow-sm w-full sm:w-auto text-center">
                                Lihat Bukti Transfer
                            </a>
                        </div>
                    @else
                        <form action="{{ route('admin.contracts.pay', $contract->id) }}" method="POST" enctype="multipart/form-data" class="bg-white border-t border-gray-200 p-4 flex flex-col md:flex-row items-center justify-between gap-4">
                            @csrf
                            <input type="hidden" name="week_label" value="{{ $weekLabel }}">
                            <input type="hidden" name="amount" value="{{ $subTotalTagihan }}">
                            
                            <div class="flex-1 w-full">
                                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Upload Bukti Transfer Termin Ini (JPG/PNG)</label>
                                <input type="file" name="payment_proof" required accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition-all cursor-pointer border border-gray-300 rounded-lg">
                            </div>
                            
                            <button type="submit" onclick="return confirm('Apakah Anda yakin tagihan Rp {{ number_format($subTotalTagihan, 0, ',', '.') }} untuk {{ $weekLabel }} sudah ditransfer?')" class="w-full md:w-auto mt-4 md:mt-6 px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold whitespace-nowrap shadow-sm transition-colors">
                                Bayar Minggu Ini
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>

        <!-- MODAL EDIT PORSI ABSEN & MODAL REVIEW MENU -->
        <!-- (Kode Modal Sama Persis Seperti Sebelumnya) -->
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
                        </div>
                    </div>
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3">
                        <button type="button" @click="isModalEditOpen = false" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-bold hover:bg-gray-50 transition-colors">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold shadow-sm transition-colors">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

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
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Keputusan Review</label>
                                <select name="status_menu" x-model="statusMenuInput" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500/20 font-semibold">
                                    <option value="disetujui">Setujui Menu Ini (Siap Masak)</option>
                                    <option value="revisi">Tolak & Minta Vendor Revisi</option>
                                </select>
                            </div>
                            <div x-show="statusMenuInput === 'revisi'" style="display: none;">
                                <label class="block text-sm font-semibold text-rose-700 mb-1">Catatan / Alasan Revisi <span class="text-rose-500">*</span></label>
                                <textarea name="catatan_admin" rows="3" :required="statusMenuInput === 'revisi'" class="w-full rounded-lg border-rose-300 shadow-sm focus:border-rose-500 focus:ring focus:ring-rose-500/20 text-sm"></textarea>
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