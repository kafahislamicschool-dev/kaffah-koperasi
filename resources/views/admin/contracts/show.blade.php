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
                    const errorMessages = @json($errors->all());
                    Swal.fire({
                        icon: 'error',
                        title: 'Terjadi Kesalahan',
                        html: errorMessages.join('<br>'),
                        customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        <!-- Card Info Kontrak -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-4">
                <div>
                    <h3 class="text-2xl font-bold text-gray-800 mb-1">{{ $contract->judul_kontrak }}</h3>
                    <div class="flex items-center gap-2 text-sm text-gray-500">
                        <svg class="w-4 h-4 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        Vendor Mitra: <span class="font-semibold text-gray-700">{{ $contract->vendor->name }}</span>
                    </div>
                </div>
                
                <!-- Tombol Export Data (XLSX & CSV) -->
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.contracts.export.xlsx', $contract->id) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition-all shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Export Excel (.xlsx)
                    </a>
                    <a href="{{ route('admin.contracts.export.csv', $contract->id) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition-all shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        Export CSV (.csv)
                    </a>
                </div>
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

        @php
            $hasBankInfo = !empty($contract->vendor->bank_name) && !empty($contract->vendor->bank_account);
            $vendorDetail = $contract->vendor->vendor;
            $phoneRaw = $vendorDetail->kontak_pic ?? '';
            $waUrl = null;
            if (!empty($phoneRaw)) {
                $cleanPhone = preg_replace('/[^0-9]/', '', $phoneRaw);
                if (str_starts_with($cleanPhone, '0')) {
                    $cleanPhone = '62' . substr($cleanPhone, 1);
                }
                if (!empty($cleanPhone)) {
                    $waMsg = rawurlencode("Halo {$contract->vendor->name}, saya Admin Koperasi Sekolah ingin mengonfirmasi terkait rekening & pencairan katering kontrak: {$contract->judul_kontrak}.");
                    $waUrl = "https://wa.me/{$cleanPhone}?text={$waMsg}";
                }
            }
        @endphp

        <!-- INFO REKENING & KONTAK VENDOR -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Kolom 1: Rekening Pencairan -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
                <div>
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#138ecb]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                        Rekening Pencairan Bank
                    </h4>
                    @if($hasBankInfo)
                        <div class="bg-blue-50/70 p-4 rounded-xl border border-blue-100 flex items-start gap-3">
                            <div class="p-2.5 bg-white rounded-lg shadow-sm text-blue-600 flex-shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                            </div>
                            <div>
                                <div class="font-bold text-gray-900 text-lg">{{ $contract->vendor->bank_name }}</div>
                                <div class="font-mono text-blue-700 font-bold tracking-wider text-xl">{{ $contract->vendor->bank_account }}</div>
                                <div class="text-xs text-gray-600 mt-1">a.n. <span class="font-bold uppercase text-gray-900">{{ $contract->vendor->bank_account_name ?? $contract->vendor->name }}</span></div>
                            </div>
                        </div>
                    @else
                        <div class="bg-amber-50 p-4 rounded-xl border border-amber-200 text-amber-800 text-sm flex items-start gap-3">
                            <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <div>
                                <span class="font-bold block mb-1">Vendor belum menginput rekening bank!</span>
                                <span class="text-xs text-amber-700 leading-relaxed block">Tombol pencairan termin mingguan <strong>otomatis dikunci</strong> sampai pihak vendor melengkapi data nomor rekening di profilnya.</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kolom 2: Kontak WhatsApp & Dapur Vendor -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
                <div>
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                        Kontak & Informasi Vendor
                    </h4>
                    
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500">Nama Usaha / Dapur:</span>
                            <span class="font-bold text-gray-800">{{ $vendorDetail->nama_katering ?? $contract->vendor->name }}</span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500">Email Akun:</span>
                            <span class="font-semibold text-gray-700">{{ $contract->vendor->email }}</span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500">Nomor Telepon / PIC:</span>
                            <span class="font-bold {{ !empty($phoneRaw) ? 'text-gray-900 font-mono' : 'text-rose-500 italic text-xs' }}">
                                {{ !empty($phoneRaw) ? $phoneRaw : 'Belum diisi di profil vendor' }}
                            </span>
                        </div>
                        @if(!empty($vendorDetail->alamat))
                            <div class="text-xs text-gray-500 pt-1 border-t border-gray-100 truncate">
                                Alamat: {{ $vendorDetail->alamat }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="pt-4 mt-4 border-t border-gray-100 flex items-center justify-between gap-3">
                    @if($waUrl)
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-bold shadow-sm transition-all">
                            <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                            Hubungi Vendor via WhatsApp
                        </a>
                    @else
                        <div class="text-xs text-gray-400 italic flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Vendor belum mengisi nomor WhatsApp di profil.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="mb-4">
            <h3 class="text-lg font-bold text-gray-800">Rincian Jadwal & Tagihan (Per Minggu)</h3>
            <p class="text-sm text-gray-500">Tagihan dikalkulasi per minggu untuk mempermudah pencairan termin.</p>
        </div>

        @php
            $groupedTasks = $contract->getWeeklyTasks();
        @endphp

        <div class="space-y-6">
            @foreach($groupedTasks as $weekLabel => $tasksInWeek)
                @php
                    // Task hari libur tidak ditagihkan (App\Support\CateringBilling).
                    $subTotalPorsi = \App\Support\CateringBilling::portionsOf($tasksInWeek);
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
                            <a href="{{ route('payments.proof', ['type'=>'katering','id'=>$payment->id]) }}" target="_blank" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-bold transition-colors shadow-sm w-full sm:w-auto text-center">
                                Lihat Bukti Transfer
                            </a>
                        </div>
                    @elseif(!$hasBankInfo)
                        <div class="bg-amber-50/70 border-t border-amber-200 p-4 flex flex-col sm:flex-row justify-between items-center gap-3">
                            <div class="flex items-center gap-2 text-amber-800 text-sm font-medium">
                                <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                <span>Pencairan termin terkunci karena Vendor belum melengkapi data rekening bank di profilnya.</span>
                            </div>
                            @if($waUrl)
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition-all shadow-sm flex items-center gap-1.5 whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                                    Konfirmasi via WA
                                </a>
                            @endif
                        </div>
                    @else
                        <form action="{{ route('admin.contracts.pay', $contract->id) }}" method="POST" enctype="multipart/form-data" class="bg-white border-t border-gray-200 p-4 flex flex-col md:flex-row items-center justify-between gap-4">
                            @csrf
                            <input type="hidden" name="week_label" value="{{ $weekLabel }}">
                            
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
            <div @click.away="isModalEditOpen = false" class="bg-white w-full max-w-md mx-auto rounded-xl shadow-2xl overflow-hidden cursor-default max-h-[95vh] flex flex-col">
                <div class="px-4 py-4 sm:px-6 sm:py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 flex-shrink-0">
                    <h3 class="text-lg font-bold text-gray-800">Sesuaikan Porsi Harian</h3>
                    <button @click="isModalEditOpen = false" class="text-gray-400 hover:text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg p-1.5 transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                <form :action="`/admin/tasks/${taskData?.id}`" method="POST" class="flex-1 min-h-0 flex flex-col">
                    @csrf
                    @method('PUT')
                    <div class="p-4 sm:p-6 overflow-y-auto flex-1">
                        <div class="mb-5 text-sm text-gray-600 bg-blue-50/50 p-3.5 rounded-lg border border-blue-100">
                            Ubah porsi untuk tanggal: <strong x-text="taskData?.tanggal" class="text-blue-600 block sm:inline mt-1 sm:mt-0"></strong>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1.5">Total Porsi Siswa (Setelah Potong Absen)</label>
                            <input type="number" name="porsi_final" :value="taskData?.porsi" required min="0" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500/20 text-lg font-semibold px-4 py-2.5">
                        </div>
                    </div>
                    <div class="px-4 py-3 sm:px-6 sm:py-4 bg-gray-50 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3 flex-shrink-0">
                        <button type="button" @click="isModalEditOpen = false" class="w-full sm:w-auto px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-sm font-bold hover:bg-gray-50 transition-colors">Batal</button>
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