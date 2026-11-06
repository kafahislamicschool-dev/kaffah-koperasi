<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.transports.index') }}" class="text-gray-400 hover:text-emerald-600 transition-colors bg-white p-1.5 rounded-lg border border-gray-200 shadow-sm hover:shadow">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Kontrak Jemputan</h2>
        </div>
    </x-slot>

    <div class="h-full w-full pb-10">
        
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

        @php
            $hasBankInfo = !empty($contract->driver->bank_name) && !empty($contract->driver->bank_account);
            $driverDetail = $contract->driver->driver;
            $phoneRaw = $driverDetail->no_telepon ?? '';
            $waUrl = null;
            if (!empty($phoneRaw)) {
                $cleanPhone = preg_replace('/[^0-9]/', '', $phoneRaw);
                if (str_starts_with($cleanPhone, '0')) {
                    $cleanPhone = '62' . substr($cleanPhone, 1);
                }
                if (!empty($cleanPhone)) {
                    $waMsg = rawurlencode("Halo {$contract->driver->name}, saya Admin Koperasi Sekolah ingin mengonfirmasi terkait rekening & pencairan pendapatan armada jemputan siswa: " . ($contract->student->nama_lengkap ?? 'Siswa') . ".");
                    $waUrl = "https://wa.me/{$cleanPhone}?text={$waMsg}";
                }
            }
        @endphp

        <!-- Card Informasi Kontrak & Tagihan -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            
            <!-- Info Card -->
            <div class="lg:col-span-2 bg-white shadow-sm rounded-xl border border-gray-100 p-6 flex flex-col justify-between">
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-4 border-b border-gray-100 pb-3 gap-2">
                        <div class="flex items-center gap-2">
                            <h3 class="text-lg font-bold text-gray-800">Informasi Layanan</h3>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-extrabold bg-emerald-100 text-emerald-700 uppercase tracking-wider">
                                {{ str_replace('_', ' ', $contract->tipe_layanan) }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.transports.export.xlsx', $contract->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition-all shadow-sm">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                Export Excel
                            </a>
                            <a href="{{ route('admin.transports.export.csv', $contract->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition-all shadow-sm">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                Export CSV
                            </a>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-y-5 gap-x-6">
                        <div>
                            <span class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Nama Siswa</span>
                            <span class="block text-base font-bold text-gray-900 mt-0.5">{{ $contract->student->nama_lengkap ?? '(Siswa)' }}</span>
                        </div>
                        <div>
                            <span class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Driver Armada</span>
                            <span class="block text-base font-bold text-gray-900 mt-0.5 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                {{ $contract->driver->name }}
                            </span>
                        </div>
                        <div>
                            <span class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Periode Aktif</span>
                            <span class="block text-sm font-bold text-gray-800 mt-0.5 bg-gray-50 border border-gray-200 px-2 py-1 rounded inline-block">
                                {{ \Carbon\Carbon::parse($contract->start_date)->translatedFormat('d M y') }} - {{ \Carbon\Carbon::parse($contract->end_date)->translatedFormat('d M y') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kalkulasi Biaya & Status Pembayaran Card -->
            <div class="bg-emerald-600 shadow-sm rounded-xl p-6 text-white flex flex-col justify-between relative overflow-hidden">
                <!-- Badge Status -->
                <div class="absolute top-4 right-4">
                    @if($contract->payment_status === 'lunas')
                        <span class="bg-white text-emerald-600 text-[10px] font-extrabold px-3 py-1.5 rounded-full uppercase tracking-wider shadow-sm flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            Sudah Dibayar
                        </span>
                    @else
                        <span class="bg-rose-500 text-white border border-rose-400 text-[10px] font-extrabold px-3 py-1.5 rounded-full uppercase tracking-wider shadow-sm flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Belum Dibayar
                        </span>
                    @endif
                </div>

                <div>
                    <h3 class="text-emerald-100 font-semibold mb-1 text-sm tracking-wide">Total Pendapatan Driver</h3>
                    <p class="text-xs text-emerald-50 opacity-90">Kalkulasi otomatis (Trip Selesai x Tarif Dasar)</p>
                </div>
                
                <div class="mt-5 flex items-end justify-between">
                    <div>
                        <span class="block text-3xl font-extrabold tracking-tight">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</span>
                        <span class="block text-xs mt-1.5 bg-black/10 px-3 py-1 rounded inline-block font-medium">Total: {{ $totalTripSelesai }}x Trip Selesai</span>
                    </div>
                    
                    @if($contract->payment_status === 'belum_lunas')
                        @if($hasBankInfo)
                            <form action="{{ route('admin.transports.pay', $contract->id) }}" method="POST" enctype="multipart/form-data" class="m-0 flex items-end gap-2">
                                @csrf
                                <div>
                                    <label class="block text-[10px] font-bold text-white/80 uppercase mb-1">Label Termin</label>
                                    <input type="text" name="period_label" required maxlength="100" placeholder="cth: Minggu ke-2 (10-16 Nov)"
                                           class="rounded-lg border-white/40 bg-white/95 text-gray-800 text-xs py-1.5 px-2 w-44 focus:border-white focus:ring focus:ring-white/30">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-white/80 uppercase mb-1">Bukti Transfer</label>
                                    <input type="file" name="payment_proof" required accept="image/jpeg,image/png"
                                           class="text-xs text-white file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-white file:text-emerald-700 file:text-xs file:font-bold">
                                </div>
                                <button type="button" onclick="confirmPayment(this)" class="bg-white text-emerald-600 hover:bg-emerald-50 font-bold py-2.5 px-4 rounded-xl shadow-sm transition-colors text-sm flex items-center gap-2 border border-white">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                    Bayarkan
                                </button>
                            </form>
                        @else
                            <button type="button" onclick="alertRekeningKosong()" class="bg-white/30 cursor-not-allowed text-white font-bold py-2.5 px-4 rounded-xl text-sm flex items-center gap-2 border border-white/40 backdrop-blur-sm" title="Driver belum melengkapi data rekening">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                Rekening Belum Diisi
                            </button>
                        @endif
                    @endif
                </div>
            </div>
            
        </div>

        <!-- INFO REKENING & KONTAK DRIVER -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Kolom 1: Rekening Pencairan Driver -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
                <div>
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                        Rekening Pencairan Driver
                    </h4>
                    @if($hasBankInfo)
                        <div class="bg-emerald-50/70 p-4 rounded-xl border border-emerald-100 flex items-start gap-3">
                            <div class="p-2.5 bg-white rounded-lg shadow-sm text-emerald-600 flex-shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                            </div>
                            <div>
                                <div class="font-bold text-gray-900 text-lg">{{ $contract->driver->bank_name }}</div>
                                <div class="font-mono text-emerald-700 font-bold tracking-wider text-xl">{{ $contract->driver->bank_account }}</div>
                                <div class="text-xs text-gray-600 mt-1">a.n. <span class="font-bold uppercase text-gray-900">{{ $contract->driver->bank_account_name ?? $contract->driver->name }}</span></div>
                            </div>
                        </div>
                    @else
                        <div class="bg-amber-50 p-4 rounded-xl border border-amber-200 text-amber-800 text-sm flex items-start gap-3">
                            <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <div>
                                <span class="font-bold block mb-1">Driver belum menginput rekening bank!</span>
                                <span class="text-xs text-amber-700 leading-relaxed block">Tombol pencairan / tandai lunas <strong>otomatis dikunci</strong> sampai driver melengkapi data rekening bank di profilnya.</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kolom 2: Kontak WhatsApp & Detail Armada -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
                <div>
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                        Kontak & Armada Driver
                    </h4>
                    
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500">Nama Driver:</span>
                            <span class="font-bold text-gray-800">{{ $contract->driver->name }}</span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-500">Nomor Telepon:</span>
                            <span class="font-bold {{ !empty($phoneRaw) ? 'text-gray-900 font-mono' : 'text-rose-500 italic text-xs' }}">
                                {{ !empty($phoneRaw) ? $phoneRaw : 'Belum diisi di profil driver' }}
                            </span>
                        </div>
                        @if(!empty($driverDetail?->plat_nomor))
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-500">Kendaraan & Plat:</span>
                                <span class="font-bold text-gray-800">{{ $driverDetail->jenis_kendaraan ?? 'Kendaraan' }} - <span class="font-mono bg-gray-100 px-1.5 py-0.5 rounded text-xs">{{ $driverDetail->plat_nomor }}</span></span>
                            </div>
                        @endif
                    </div>
                </div>

                @if(!empty($waUrl))
                    <div class="mt-4 pt-4 border-t border-gray-100">
                        <a href="{{ $waUrl }}" target="_blank" class="w-full inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2 px-4 rounded-xl shadow-sm text-sm transition-colors">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                            Hubungi Driver via WhatsApp
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <!-- Tabel Jadwal Harian -->
        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                <div>
                    <h3 class="text-lg font-bold text-gray-800">Riwayat & Jadwal Harian</h3>
                    <p class="text-sm text-gray-500 mt-0.5">Pantau dan update kehadiran siswa secara *real-time*.</p>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50/50">
                        <tr>
                            <th class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="py-3 px-3 sm:py-4 sm:px-6 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status Antar (Pagi)</th>
                            <th class="py-3 px-3 sm:py-4 sm:px-6 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status Jemput (Siang)</th>
                            <th class="py-3 px-3 sm:py-4 sm:px-6 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Intervensi Admin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($tasks as $task)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="py-3 px-3 sm:py-4 sm:px-6 whitespace-nowrap">
                                    <span class="text-sm font-bold text-gray-900 block">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('l') }}</span>
                                    <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d F Y') }}</span>
                                </td>
                                
                                <td class="py-3 px-3 sm:py-4 sm:px-6 text-center whitespace-nowrap">
                                    @if($task->status_antar === 'abaikan')
                                        <span class="text-gray-300 text-xl font-bold">-</span>
                                    @elseif($task->status_antar === 'selesai')
                                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-700 uppercase tracking-wider border border-emerald-200"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg> Selesai</span>
                                    @elseif($task->status_antar === 'tidak_masuk')
                                        <span class="inline-flex items-center px-3 py-1.5 rounded-md text-[10px] font-bold bg-rose-100 text-rose-700 uppercase tracking-wider border border-rose-200">Dibatalkan</span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-700 uppercase tracking-wider border border-amber-200">Menunggu</span>
                                    @endif
                                </td>
                                
                                <td class="py-3 px-3 sm:py-4 sm:px-6 text-center whitespace-nowrap">
                                    @if($task->status_jemput === 'abaikan')
                                        <span class="text-gray-300 text-xl font-bold">-</span>
                                    @elseif($task->status_jemput === 'selesai')
                                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md text-[10px] font-bold bg-blue-100 text-blue-700 uppercase tracking-wider border border-blue-200"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg> Selesai</span>
                                    @elseif($task->status_jemput === 'tidak_masuk')
                                        <span class="inline-flex items-center px-3 py-1.5 rounded-md text-[10px] font-bold bg-rose-100 text-rose-700 uppercase tracking-wider border border-rose-200">Dibatalkan</span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-700 uppercase tracking-wider border border-amber-200">Menunggu</span>
                                    @endif
                                </td>
                                
                                <td class="py-3 px-3 sm:py-4 sm:px-6 text-right whitespace-nowrap">
                                    @if($task->status_antar === 'tidak_masuk' || $task->status_jemput === 'tidak_masuk')
                                        <form action="{{ route('admin.transports.tasks.update', $task->id) }}" method="POST">
                                            @csrf @method('PUT')
                                            <button type="submit" name="reset_status" value="1" class="text-xs font-bold text-gray-600 hover:text-gray-800 bg-white hover:bg-gray-100 px-4 py-2 rounded-lg transition-colors border border-gray-300 shadow-sm flex items-center justify-end gap-1 ml-auto">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                                Reset Absen
                                            </button>
                                        </form>
                                    @elseif($task->status_antar !== 'selesai' && $task->status_jemput !== 'selesai' && \Carbon\Carbon::parse($task->tanggal)->format('Y-m-d') >= \Carbon\Carbon::now('Asia/Jakarta')->format('Y-m-d'))
                                        <form action="{{ route('admin.transports.tasks.update', $task->id) }}" method="POST">
                                            @csrf @method('PUT')
                                            <button type="submit" name="mark_absent" value="1" class="text-xs font-bold text-rose-600 hover:text-white bg-rose-50 hover:bg-rose-600 px-4 py-2 rounded-lg transition-all border border-rose-200 hover:border-rose-600 shadow-sm ml-auto block">
                                                Tandai Tidak Masuk
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs font-medium italic text-gray-400">Terkunci</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
        function confirmPayment(button) {
            Swal.fire({
                title: 'Tandai Lunas Tagihan?',
                text: 'Pastikan Anda telah mentransfer pendapatan driver ke rekening yang tertera di atas.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#9ca3af',
                confirmButtonText: 'Ya, Tandai Lunas',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { popup: 'rounded-xl' }
            }).then((result) => {
                if (result.isConfirmed) {
                    button.closest('form').submit();
                }
            });
        }

        function alertRekeningKosong() {
            Swal.fire({
                icon: 'warning',
                title: 'Rekening Bank Belum Diisi',
                text: 'Driver belum mengisi data rekening bank di profilnya. Silakan hubungi driver via WhatsApp agar melengkapi data rekening.',
                confirmButtonColor: '#059669',
                customClass: { popup: 'rounded-xl' }
            });
        }
    </script>
</x-app-layout>