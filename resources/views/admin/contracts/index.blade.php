<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Manajemen Kontrak Katering
        </h2>
    </x-slot>

    <div x-data="{ 
            isModalCreateOpen: false, 
            search: '', 
            statusFilter: 'all',
            matches(title, vendor, status) {
                const q = this.search.toLowerCase().trim();
                const textMatch = !q || title.includes(q) || vendor.includes(q);
                const statusMatch = this.statusFilter === 'all' || status === this.statusFilter;
                return textMatch && statusMatch;
            }
         }" 
         class="h-full w-full pb-10">
        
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

        <!-- Banner Informasi Magic Generate -->
        <div class="mb-6 bg-blue-50 border border-blue-200 rounded-xl p-4 flex items-start gap-4">
            <div class="p-2 bg-blue-100 rounded-lg text-[#138ecb]">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
            </div>
            <div>
                <h4 class="font-bold text-blue-900">Sistem Otomatisasi Jadwal Aktif</h4>
                <p class="text-sm text-blue-800 mt-1">
                    Saat Anda membuat atau mengimpor kontrak baru, sistem akan otomatis menjadwalkan tugas harian untuk Vendor khusus hari <strong>Senin - Kamis</strong>. Tanggal yang tercatat di <a href="{{ route('admin.calendar.index') }}" class="font-bold underline text-[#138ecb] hover:text-[#107dac]">Kalender Akademik</a> sebagai hari libur akan otomatis dilewati.
                </p>
            </div>
        </div>

        <!-- 3 CARD RINGKASAN: TOTAL TAGIHAN, SUDAH DIBAYARKAN, BELUM DIBAYARKAN -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
            <!-- Card 1: Total Nilai Kontrak -->
            <div class="bg-white p-5 rounded-xl border border-blue-100 shadow-sm flex items-center gap-4">
                <div class="p-3 bg-blue-50 text-[#138ecb] rounded-xl">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                </div>
                <div>
                    <span class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Total Nilai Tagihan</span>
                    <span class="text-2xl font-bold text-gray-900">Rp {{ number_format($grandTotalTagihan, 0, ',', '.') }}</span>
                    <span class="block text-[11px] text-gray-500 mt-0.5">{{ $contracts->count() }} Kontrak Kerjasama</span>
                </div>
            </div>

            <!-- Card 2: Sudah Dibayarkan -->
            <div class="bg-white p-5 rounded-xl border border-emerald-100 shadow-sm flex items-center gap-4">
                <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <span class="block text-xs font-bold text-emerald-600 uppercase tracking-wider">Sudah Dibayarkan (Kas Keluar)</span>
                    <span class="text-2xl font-bold text-emerald-700">Rp {{ number_format($grandTotalDibayar, 0, ',', '.') }}</span>
                    <span class="block text-[11px] text-gray-500 mt-0.5">Telah ditransfer ke rekening vendor</span>
                </div>
            </div>

            <!-- Card 3: Belum Dibayarkan -->
            <div class="bg-white p-5 rounded-xl border border-amber-100 shadow-sm flex items-center gap-4">
                <div class="p-3 bg-amber-50 text-amber-600 rounded-xl">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <span class="block text-xs font-bold text-amber-600 uppercase tracking-wider">Belum Dibayarkan (Sisa Tagihan)</span>
                    <span class="text-2xl font-bold text-amber-700">Rp {{ number_format($grandTotalSisa, 0, ',', '.') }}</span>
                    <span class="block text-[11px] text-gray-500 mt-0.5">Kewajiban pencairan termin</span>
                </div>
            </div>
        </div>

        <!-- Container Utama Tabel -->
        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            <div class="p-6 sm:p-8">
                
                <!-- Header Toolbar: Judul & Tombol-tombol Aksi -->
                <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-6 gap-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-800">Daftar Kontrak Berjalan</h3>
                        <p class="text-sm text-gray-500 mt-1">Kelola periode kerjasama katering, pemantauan tagihan, dan jadwal pengiriman.</p>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                        <!-- Dropdown Export Seluruh Data -->
                        <div x-data="{ openExport: false }" class="relative">
                            <button @click="openExport = !openExport" @click.away="openExport = false" type="button" class="flex items-center gap-2 bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 font-semibold py-2.5 px-4 rounded-lg transition-all shadow-sm text-sm">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                <span>Ekspor Semua</span>
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </button>
                            <div x-show="openExport" style="display: none;" class="absolute right-0 mt-2 w-52 bg-white rounded-xl shadow-xl border border-gray-100 z-30 py-1.5 text-xs font-semibold">
                                <a href="{{ route('admin.contracts.export-all.xlsx') }}" class="flex items-center gap-2 px-4 py-2.5 text-gray-700 hover:bg-emerald-50 hover:text-emerald-700 transition-colors">
                                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    Format Excel (.xlsx)
                                </a>
                                <a href="{{ route('admin.contracts.export-all.csv') }}" class="flex items-center gap-2 px-4 py-2.5 text-gray-700 hover:bg-blue-50 hover:text-blue-700 transition-colors">
                                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                    Format CSV (.csv)
                                </a>
                            </div>
                        </div>

                        <!-- Tombol Tambah Kontrak Baru -->
                        <button @click="isModalCreateOpen = true" class="flex items-center gap-2 bg-[#138ecb] hover:bg-[#107dac] text-white font-semibold py-2.5 px-5 rounded-lg transition-all shadow-sm hover:shadow text-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                            Buat Kontrak Baru
                        </button>
                    </div>
                </div>

                <!-- SEARCH BAR & STATUS FILTER -->
                <div class="mb-6 flex flex-col sm:flex-row items-center gap-3">
                    <div class="relative flex-1 w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text" x-model="search" placeholder="Cari judul kontrak atau nama vendor mitra..." class="w-full pl-10 pr-10 py-2.5 rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 text-sm">
                        <button x-show="search" @click="search = ''" type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <div class="w-full sm:w-56">
                        <select x-model="statusFilter" class="w-full py-2.5 rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 text-sm font-medium">
                            <option value="all">Semua Status Pelunasan</option>
                            <option value="lunas">Hanya Lunas</option>
                            <option value="nyicil">Sebagian (Nyicil)</option>
                            <option value="belum_lunas">Belum Lunas</option>
                        </select>
                    </div>
                </div>

                <!-- Tabel Data Kontrak -->
                <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <table class="min-w-full divide-y divide-gray-200 bg-white">
                        <thead class="bg-gray-50/50">
                            <tr>
                                <th class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Judul Kontrak & Vendor</th>
                                <th class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Periode</th>
                                <th class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Porsi & Harga</th>
                                <th class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Total & Status</th>
                                <th class="py-3 px-3 sm:py-4 sm:px-6 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Opsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($contracts as $contract)
                                @php
                                    // Hitung tagihan lewat CateringBilling (satu pintu dengan
                                    // controller & export; task hari libur tidak ditagihkan).
                                    $totalTagihan = \App\Support\CateringBilling::amount($contract);
                                    $totalDibayar = \App\Support\CateringBilling::paidAmount($contract);
                                    $sisaTagihan = max(0, $totalTagihan - $totalDibayar);
                                    
                                    // Tentukan Status Dinamis
                                    $status = 'belum_lunas';
                                    $statusBadge = '<span class="inline-flex items-center gap-1 w-max px-2 py-1 rounded text-[10px] font-bold bg-amber-100 text-amber-700 border border-amber-200 uppercase"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Belum Lunas</span>';
                                    
                                    if ($sisaTagihan <= 0 && $totalTagihan > 0) {
                                        $status = 'lunas';
                                        $statusBadge = '<span class="inline-flex items-center gap-1 w-max px-2 py-1 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200 uppercase"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Lunas</span>';
                                    } elseif ($totalDibayar > 0 && $sisaTagihan > 0) {
                                        $status = 'nyicil';
                                        $statusBadge = '<span class="inline-flex items-center gap-1 w-max px-2 py-1 rounded text-[10px] font-bold bg-blue-100 text-blue-700 border border-blue-200 uppercase"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Nyicil</span>';
                                    }

                                    $safeJudul = strtolower(addslashes($contract->judul_kontrak));
                                    $safeVendor = strtolower(addslashes($contract->vendor->name ?? ''));
                                @endphp
                                <tr x-show="matches('{{ $safeJudul }}', '{{ $safeVendor }}', '{{ $status }}')"
                                    class="hover:bg-blue-50/30 transition-colors">
                                    <td class="py-3 px-3 sm:py-4 sm:px-6">
                                        <div class="flex flex-col">
                                            <span class="text-sm font-bold text-gray-900">{{ $contract->judul_kontrak }}</span>
                                            <span class="text-xs font-medium text-[#138ecb] mt-0.5 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                                {{ $contract->vendor->name }}
                                                @if($contract->vendor->vendor?->nama_katering)
                                                    <span class="text-gray-400">({{ $contract->vendor->vendor->nama_katering }})</span>
                                                @endif
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 text-sm font-medium text-gray-800 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($contract->start_date)->translatedFormat('d M y') }} 
                                        <span class="text-gray-400 mx-1">-</span> 
                                        {{ \Carbon\Carbon::parse($contract->end_date)->translatedFormat('d M y') }}
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 whitespace-nowrap">
                                        <div class="flex flex-col">
                                            <span class="text-sm font-bold text-gray-900">{{ $contract->porsi_dasar }} Porsi / hari</span>
                                            <span class="text-xs text-gray-500">Rp {{ number_format($contract->harga_per_porsi, 0, ',', '.') }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 whitespace-nowrap">
                                        <div class="flex flex-col gap-1.5">
                                            @if($status === 'lunas')
                                                <span class="text-sm font-bold text-gray-400 line-through">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</span>
                                            @elseif($status === 'nyicil')
                                                <div class="flex flex-col">
                                                    <span class="text-[10px] text-gray-400 line-through">Total: Rp {{ number_format($totalTagihan, 0, ',', '.') }}</span>
                                                    <span class="text-sm font-bold text-amber-600">Sisa: Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</span>
                                                </div>
                                            @else
                                                <span class="text-sm font-bold text-gray-900">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</span>
                                            @endif
                                            
                                            {!! $statusBadge !!}
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 whitespace-nowrap text-sm font-medium">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.contracts.export.xlsx', $contract->id) }}" title="Export Excel (.xlsx)" class="p-2 text-emerald-600 hover:text-white hover:bg-emerald-600 bg-emerald-50 rounded-lg transition-all shadow-sm">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                            </a>
                                            <a href="{{ route('admin.contracts.export.csv', $contract->id) }}" title="Export CSV (.csv)" class="p-2 text-blue-600 hover:text-white hover:bg-blue-600 bg-blue-50 rounded-lg transition-all shadow-sm">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                            </a>
                                            <a href="{{ route('admin.contracts.show', $contract->id) }}" title="Lihat Jadwal & Tagihan" class="px-3 py-2 text-[#138ecb] hover:text-white hover:bg-[#138ecb] bg-blue-50 rounded-lg transition-all flex items-center gap-1.5 shadow-sm">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                <span class="text-xs font-bold">Detail</span>
                                            </a>

                                            <form id="delete-form-{{ $contract->id }}" action="{{ route('admin.contracts.destroy', $contract->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" onclick="confirmDelete('{{ $contract->id }}')" title="Hapus Kontrak" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-all">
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
                                            <svg class="w-12 h-12 mb-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                            <p class="text-base font-medium text-gray-500">Belum ada kontrak kerjasama.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>


        <!-- MODAL CREATE KONTRAK MANUAL -->
        <div x-show="isModalCreateOpen" style="display: none;" 
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4 text-left">
            
            <div @click.away="isModalCreateOpen = false" class="bg-white w-full max-w-2xl rounded-xl shadow-2xl overflow-hidden cursor-default max-h-[95vh] flex flex-col">
                <div class="px-4 py-4 sm:px-6 sm:py-5 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 flex-shrink-0">
                    <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#138ecb]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                        Buat Kontrak Kerjasama Katering
                    </h3>
                    <button @click="isModalCreateOpen = false" class="text-gray-400 hover:text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg p-1 transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                
                <form action="{{ route('admin.contracts.store') }}" method="POST" class="flex-1 min-h-0 flex flex-col">
                    @csrf
                    <div class="p-4 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5 overflow-y-auto flex-1">
                        
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Judul Kontrak</label>
                            <input type="text" name="judul_kontrak" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 text-sm" placeholder="Contoh: Katering Siswa Kelas 1 - Bulan Desember 2026">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Pilih Vendor Mitra</label>
                            <select name="vendor_id" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 text-sm">
                                <option value="">-- Pilih Vendor --</option>
                                @foreach($vendors as $vendor)
                                    <option value="{{ $vendor->id }}">
                                        {{ $vendor->name }} ({{ $vendor->email }})
                                        @if($vendor->vendor?->nama_katering) - Dapur: {{ $vendor->vendor->nama_katering }} @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Mulai (Start Date)</label>
                            <input type="date" name="start_date" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 text-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Berakhir (End Date)</label>
                            <input type="date" name="end_date" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 text-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Target Porsi Dasar / Hari</label>
                            <input type="number" name="porsi_dasar" required min="1" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 text-sm" placeholder="Contoh: 100">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Harga Kesepakatan / Porsi (Rp)</label>
                            <input type="number" name="harga_per_porsi" required min="0" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 text-sm" placeholder="Contoh: 15000">
                        </div>

                    </div>
                    
                    <div class="px-4 py-3 sm:px-6 sm:py-4 bg-gray-50 border-t border-gray-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3 flex-shrink-0">
                        <button type="button" @click="isModalCreateOpen = false" class="w-full sm:w-auto px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition-colors text-sm">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-[#138ecb] hover:bg-[#107dac] text-white rounded-lg font-semibold shadow-sm hover:shadow text-sm">Simpan & Generate Jadwal</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- Script SweetAlert Konfirmasi Hapus -->
    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Hapus Kontrak?',
                text: "Semua jadwal pengiriman harian dan riwayat pencairan yang terhubung dengan kontrak ini akan ikut terhapus permanen!",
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
