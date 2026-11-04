<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Manajemen Kontrak Jemputan
        </h2>
    </x-slot>

    <div x-data="{ isModalCreateOpen: false }" class="h-full w-full pb-10">
        
        <!-- Notifikasi SweetAlert -->
        @if (session('success'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'success', title: 'Berhasil!', text: "{{ session('success') }}",
                        showConfirmButton: false, timer: 3500, customClass: { popup: 'rounded-xl' }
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

        <!-- Banner Informasi -->
        <div class="mb-6 bg-emerald-50 border border-emerald-200 rounded-xl p-4 flex items-start gap-4">
            <div class="p-2 bg-emerald-100 rounded-lg text-emerald-600">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
            </div>
            <div>
                <h4 class="font-bold text-emerald-900">Otomatisasi Jadwal & Tagihan Aktif</h4>
                <p class="text-sm text-emerald-800 mt-1">
                    Sistem otomatis menjadwalkan tugas harian untuk Driver (Senin-Jumat). Hari libur di Kalender Akademik akan diabaikan. Pendapatan driver dihitung secara *real-time* berdasarkan perjalanan yang telah selesai.
                </p>
            </div>
        </div>

        <!-- Container Utama -->
        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            <div class="p-6 sm:p-8">
                
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-800">Daftar Kontrak Jemputan</h3>
                        <p class="text-sm text-gray-500 mt-1">Kelola tugas antar-jemput dan tagihan armada driver.</p>
                    </div>
                    <button @click="isModalCreateOpen = true" class="flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-5 rounded-lg transition-all shadow-sm hover:shadow-md">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                        Buat Kontrak Baru
                    </button>
                </div>

                <!-- Tabel Data -->
                <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <table class="min-w-full divide-y divide-gray-200 bg-white">
                        <thead class="bg-gray-50/50">
                            <tr>
                                <th class="py-4 px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Siswa & Kontak</th>
                                <th class="py-4 px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Driver & Layanan</th>
                                <th class="py-4 px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Periode</th>
                                <th class="py-4 px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Tagihan & Status</th>
                                <th class="py-4 px-6 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Opsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($contracts as $contract)
                                @php
                                    // Kalkulasi real-time (butuh relation 'tasks' di-load dari Controller)
                                    $tripAntarSelesai = $contract->tasks ? $contract->tasks->where('status_antar', 'selesai')->count() : 0;
                                    $tripJemputSelesai = $contract->tasks ? $contract->tasks->where('status_jemput', 'selesai')->count() : 0;
                                    $totalTripSelesai = $tripAntarSelesai + $tripJemputSelesai;
                                    
                                    $akumulasiPendapatan = $totalTripSelesai * $contract->tarif_per_jalan;
                                    $tarifHarian = $contract->tipe_layanan === 'antar_jemput' ? ($contract->tarif_per_jalan * 2) : $contract->tarif_per_jalan;
                                @endphp
                                <tr class="hover:bg-emerald-50/30 transition-colors">
                                    <td class="py-4 px-6">
                                        <div class="flex flex-col">
                                            <span class="text-sm font-bold text-gray-900">{{ $contract->student->nama_lengkap ?? '(Siswa)' }}</span>
                                            <div class="flex items-center gap-2 mt-2">
                                                @if($contract->no_wa_ortu)
                                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $contract->no_wa_ortu) }}" target="_blank" title="Chat WA Ortu" class="flex items-center gap-1 text-[10px] font-bold text-emerald-600 hover:text-emerald-700 bg-emerald-50 px-2 py-1 rounded-md border border-emerald-100 transition-colors">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                                                        WhatsApp
                                                    </a>
                                                @endif
                                                @if($contract->maps_link)
                                                    <a href="{{ $contract->maps_link }}" target="_blank" title="Buka Google Maps" class="flex items-center gap-1 text-[10px] font-bold text-blue-600 hover:text-blue-700 bg-blue-50 px-2 py-1 rounded-md border border-blue-100 transition-colors">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                                        Maps
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 whitespace-nowrap">
                                        <div class="flex flex-col gap-1.5 items-start">
                                            <span class="text-sm font-bold text-gray-800 flex items-center gap-1.5">
                                                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                                {{ $contract->driver->name }}
                                            </span>
                                            
                                            @if($contract->tipe_layanan === 'antar_jemput')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-700 border border-purple-200 uppercase tracking-wide">Antar & Jemput</span>
                                            @elseif($contract->tipe_layanan === 'antar_saja')
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-700 border border-blue-200 uppercase tracking-wide">Antar Pagi Saja</span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200 uppercase tracking-wide">Jemput Siang Saja</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-800 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($contract->start_date)->translatedFormat('d M Y') }} 
                                        <span class="text-gray-400 mx-1">-</span> 
                                        {{ \Carbon\Carbon::parse($contract->end_date)->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="py-4 px-6 whitespace-nowrap">
                                        <div class="flex flex-col items-start gap-1">
                                            <span class="text-base font-bold text-emerald-600">Rp {{ number_format($akumulasiPendapatan, 0, ',', '.') }}</span>
                                            
                                            <div class="flex items-center gap-2 mt-0.5">
                                                <span class="text-[10px] text-gray-500 font-medium">Dasar: Rp {{ number_format($tarifHarian, 0, ',', '.') }}/hari</span>
                                                
                                                @if($contract->payment_status === 'lunas')
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[9px] font-extrabold bg-blue-100 text-blue-700 uppercase tracking-wider">Lunas</span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[9px] font-extrabold bg-rose-100 text-rose-700 border border-rose-200 uppercase tracking-wider">Belum Lunas</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 whitespace-nowrap text-sm font-medium">
                                        <div class="flex items-center justify-end gap-2">
                                            <!-- Tombol Detail -->
                                            <a href="{{ route('admin.transports.show', $contract->id) }}" title="Lihat Detail & Kelola" class="p-2 text-emerald-600 hover:text-white hover:bg-emerald-500 rounded-lg transition-all shadow-sm border border-emerald-100 hover:border-emerald-500">
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            </a>
                                            
                                            <!-- Tombol Hapus -->
                                            <form id="delete-form-{{ $contract->id }}" action="{{ route('admin.transports.destroy', $contract->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" onclick="confirmDelete('{{ $contract->id }}')" title="Hapus Kontrak" class="p-2 text-gray-400 hover:text-white hover:bg-rose-500 rounded-lg transition-all shadow-sm border border-transparent hover:border-rose-500">
                                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center">
                                        <div class="flex flex-col items-center justify-center text-gray-400">
                                            <svg class="w-12 h-12 mb-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                            <p class="text-base font-medium text-gray-500">Belum ada kontrak layanan antar-jemput.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL CREATE KONTRAK JEMPUTAN -->
        <div x-show="isModalCreateOpen" style="display: none;" 
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4 text-left">
            
            <div @click.away="isModalCreateOpen = false" class="bg-white w-full max-w-3xl rounded-xl shadow-2xl overflow-hidden cursor-default max-h-[95vh] flex flex-col">
                <div class="px-6 py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 flex-shrink-0">
                    <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                        <svg class="w-5 h-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                        Buat Kontrak Transport (Antar-Jemput)
                    </h3>
                    <button type="button" @click="isModalCreateOpen = false" class="text-gray-400 hover:text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg p-1 transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                
                <form action="{{ route('admin.transports.store') }}" method="POST" class="flex-1 overflow-y-auto">
                    @csrf
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                        
                        <!-- Kolom Driver & Siswa -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Pilih Driver <span class="text-rose-500">*</span></label>
                            <select name="driver_id" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-500/20">
                                <option value="">-- Pilih Armada / Driver --</option>
                                @foreach($drivers as $driver)
                                    <option value="{{ $driver->id }}">{{ $driver->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Pilih Siswa <span class="text-rose-500">*</span></label>
                            <select name="student_id" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-500/20">
                                <option value="">-- Cari Nama Siswa --</option>
                                @foreach($students as $student)
                                    <option value="{{ $student->id }}">{{ $student->nis }} - {{ $student->nama_lengkap }} (Kelas {{ $student->kelas ?? '-' }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Kolom Layanan & Harga -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Tipe Layanan <span class="text-rose-500">*</span></label>
                            <select name="tipe_layanan" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-500/20">
                                <option value="antar_jemput">Antar & Jemput (PP)</option>
                                <option value="antar_saja">Antar Pagi Saja (1x)</option>
                                <option value="jemput_saja">Jemput Siang Saja (1x)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Tarif (Per 1x Jalan) <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <span class="absolute left-3 top-2.5 text-gray-500 font-bold">Rp</span>
                                <input type="number" name="tarif_per_jalan" required min="0" class="w-full pl-10 rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-500/20" placeholder="20000">
                            </div>
                            <p class="text-[10px] text-gray-500 mt-1 font-medium">Jika tipe PP, tarif ini otomatis dikali 2 per hari.</p>
                        </div>

                        <!-- Kolom Tanggal -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Tgl Mulai Berlaku <span class="text-rose-500">*</span></label>
                            <input type="date" name="start_date" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-500/20">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Tgl Kontrak Berakhir <span class="text-rose-500">*</span></label>
                            <input type="date" name="end_date" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-500/20">
                        </div>

                        <!-- Kolom Kontak / Maps -->
                        <div class="md:col-span-2 bg-gray-50 p-4 rounded-xl border border-gray-200 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Link Google Maps Rumah (Opsional)</label>
                                <input type="text" name="maps_link" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-500/20 text-sm" placeholder="https://maps.google.com/...">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Nomor WhatsApp Ortu (Opsional)</label>
                                <input type="text" name="no_wa_ortu" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-500/20 text-sm" placeholder="08123456789">
                            </div>
                        </div>

                    </div>
                    
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3 flex-shrink-0">
                        <button type="button" @click="isModalCreateOpen = false" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition-colors">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-semibold shadow-sm hover:shadow">Simpan & Generate Jadwal</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- Script Konfirmasi Hapus -->
    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Hapus Kontrak Jemputan?',
                text: "Semua riwayat jadwal antar-jemput anak ini akan terhapus permanen!",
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