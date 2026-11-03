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

        <!-- Card Informasi Kontrak & Tagihan -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            
            <!-- Info Card -->
            <div class="lg:col-span-2 bg-white shadow-sm rounded-xl border border-gray-100 p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4 border-b border-gray-100 pb-3">
                        <h3 class="text-lg font-bold text-gray-800">Informasi Layanan</h3>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-extrabold bg-emerald-100 text-emerald-700 uppercase tracking-wider">
                            {{ str_replace('_', ' ', $contract->tipe_layanan) }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-y-5 gap-x-6">
                        <div>
                            <span class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Nama Siswa</span>
                            <span class="block text-base font-bold text-gray-900 mt-0.5">{{ $contract->student->name ?? 'Siswa Dummy' }}</span>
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
                        <form action="{{ route('admin.transports.pay', $contract->id) }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" onclick="return confirm('Tandai tagihan/gaji ini sebagai LUNAS?')" class="bg-white text-emerald-600 hover:bg-emerald-50 font-bold py-2.5 px-4 rounded-xl shadow-sm transition-colors text-sm flex items-center gap-2 border border-white">
                                Tandai Lunas
                            </button>
                        </form>
                    @endif
                </div>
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
                            <th class="py-4 px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="py-4 px-6 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status Antar (Pagi)</th>
                            <th class="py-4 px-6 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status Jemput (Siang)</th>
                            <th class="py-4 px-6 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Intervensi Admin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($tasks as $task)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span class="text-sm font-bold text-gray-900 block">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('l') }}</span>
                                    <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d F Y') }}</span>
                                </td>
                                
                                <td class="py-4 px-6 text-center whitespace-nowrap">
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
                                
                                <td class="py-4 px-6 text-center whitespace-nowrap">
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
                                
                                <td class="py-4 px-6 text-right whitespace-nowrap">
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
</x-app-layout>