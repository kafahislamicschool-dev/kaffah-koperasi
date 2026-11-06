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

                <!-- Padding kanan menjaga teks tidak tertimpa badge status yang
                     diposisikan absolut di kanan atas kartu. -->
                <div class="pr-32">
                    <h3 class="text-emerald-100 font-semibold mb-1 text-sm tracking-wide">Total Pendapatan Driver</h3>
                    <p class="text-xs text-emerald-50 opacity-90">Kalkulasi otomatis (Trip Selesai x Tarif Dasar)</p>
                </div>
                
                <div class="mt-5">
                    <div>
                        <span class="block text-3xl font-extrabold tracking-tight">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</span>
                        <span class="block text-xs mt-1.5 bg-black/10 px-3 py-1 rounded inline-block font-medium">Total: {{ $totalTripSelesai }}x Trip Selesai</span>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="bg-black/10 rounded-lg px-3 py-2">
                            <span class="block text-[10px] text-emerald-100 uppercase font-bold tracking-wider">Sudah Dicairkan</span>
                            <span class="block font-extrabold text-sm mt-0.5">Rp {{ number_format($totalDibayar, 0, ',', '.') }}</span>
                        </div>
                        <div class="bg-black/10 rounded-lg px-3 py-2">
                            <span class="block text-[10px] text-emerald-100 uppercase font-bold tracking-wider">Sisa</span>
                            <span class="block font-extrabold text-sm mt-0.5">Rp {{ number_format($sisaTagihan, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Pencairan: form dipisah ke section full-width.
             Sebelumnya form 3 kolom ini berada di dalam kartu hijau yang
             overflow-hidden pada grid lg:grid-cols-3, sehingga tombol
             "Bayarkan" terpotong di semua lebar layar. -->
        @if($contract->payment_status === 'belum_lunas')
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
            <div class="flex flex-col gap-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1 flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                            Pencairan Gaji Driver
                        </h4>
                        <p class="text-xs text-gray-500">Nominal dihitung server dari leg selesai yang belum pernah dicairkan.</p>
                    </div>
                    <div class="bg-emerald-50 border border-emerald-100 rounded-xl px-4 py-3 sm:text-right">
                        <span class="block text-[10px] font-bold text-emerald-700 uppercase tracking-wider">Nominal Pencairan Berikutnya</span>
                        <span class="block text-2xl font-extrabold text-emerald-700">Rp {{ number_format($nextPayout['amount'], 0, ',', '.') }}</span>
                        <span class="block text-[11px] text-emerald-600 mt-0.5">
                            {{ $nextPayout['trips'] }} leg
                            (antar {{ $nextPayout['antar'] }} + jemput {{ $nextPayout['jemput'] }})
                            &times; Rp {{ number_format($contract->tarif_per_jalan, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                @if($hasBankInfo)
                    @if($nextPayout['trips'] > 0)
                        <form action="{{ route('admin.transports.pay', $contract->id) }}" method="POST" enctype="multipart/form-data" class="m-0 grid grid-cols-1 md:grid-cols-3 gap-4 items-end border-t border-gray-100 pt-5">
                            @csrf
                            <div>
                                <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Label Termin</label>
                                <input type="text" name="period_label" required maxlength="100" placeholder="cth: Minggu ke-2 (10-16 Nov)"
                                       class="w-full rounded-lg border-gray-300 text-gray-800 text-sm py-2 px-3 focus:border-emerald-500 focus:ring focus:ring-emerald-200">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Bukti Transfer</label>
                                <input type="file" name="payment_proof" required accept="image/jpeg,image/png"
                                       class="w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:text-xs file:font-bold hover:file:bg-emerald-100">
                            </div>
                            <button type="button" onclick="confirmPayment(this)"
                                    data-amount="{{ number_format($nextPayout['amount'], 0, ',', '.') }}"
                                    data-trips="{{ $nextPayout['trips'] }}"
                                    class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-4 rounded-xl shadow-sm transition-colors text-sm flex items-center justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                Bayarkan Rp {{ number_format($nextPayout['amount'], 0, ',', '.') }}
                            </button>
                        </form>
                    @else
                        <div class="border-t border-gray-100 pt-5">
                            <div class="bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm text-gray-600 flex items-center gap-2">
                                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                Belum ada leg selesai yang bisa dicairkan. Tandai perjalanan sebagai selesai terlebih dahulu.
                            </div>
                        </div>
                    @endif
                @else
                    <div class="border-t border-gray-100 pt-5">
                        <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 text-sm text-amber-800 flex items-start gap-3">
                            <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <div>
                                <span class="font-bold block mb-0.5">Pencairan terkunci</span>
                                <span class="text-xs leading-relaxed">Driver belum mengisi data rekening bank. Tombol pencairan aktif setelah rekening dilengkapi.</span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        @endif

        <!-- RIWAYAT PENCAIRAN -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                        Riwayat Pencairan
                    </h4>
                    <p class="text-xs text-gray-500">Setiap transfer yang sudah dicatat, beserta buktinya.</p>
                </div>
                <span class="text-xs font-bold bg-emerald-50 text-emerald-700 px-3 py-1.5 rounded-lg border border-emerald-100 self-start sm:self-auto">
                    {{ $contract->payments->count() }} Pencairan
                </span>
            </div>

            @if($contract->payments->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50/60">
                            <tr>
                                <th class="py-3 px-6 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Tanggal Cair</th>
                                <th class="py-3 px-6 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Periode</th>
                                <th class="py-3 px-6 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Leg</th>
                                <th class="py-3 px-6 text-right text-[10px] font-bold text-gray-400 uppercase tracking-wider">Nominal</th>
                                <th class="py-3 px-6 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Bukti</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            @foreach($contract->payments->sortByDesc('created_at') as $payment)
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="py-3 px-6 whitespace-nowrap text-gray-600 font-medium">
                                        {{ $payment->created_at->translatedFormat('d M Y') }}
                                        <span class="block text-[10px] text-gray-400">{{ $payment->created_at->translatedFormat('H:i') }} WIB</span>
                                    </td>
                                    <td class="py-3 px-6">
                                        <span class="font-bold text-gray-800 block">{{ $payment->periodRange() ?? $payment->period_label }}</span>
                                        <span class="text-[10px] text-gray-400 block">{{ $payment->period_label }}</span>
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-100">
                                            {{ $payment->legCount() }} leg
                                        </span>
                                    </td>
                                    <td class="py-3 px-6 text-right font-extrabold text-emerald-600 whitespace-nowrap">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-6">
                                        @if($payment->hasProof())
                                            <a href="{{ route('payments.proof', ['type' => 'armada', 'id' => $payment->id]) }}" target="_blank"
                                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold transition-colors">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                Lihat
                                            </a>
                                        @else
                                            {{-- Baris lama bisa tersimpan tanpa file nyata (path '0' dari
                                                 upload yang gagal senyap). Admin bisa melampirkan ulang di sini. --}}
                                            <div class="bg-amber-50 border border-amber-200 rounded-lg p-2">
                                                <span class="block text-[10px] font-bold text-amber-800 mb-1">Bukti hilang</span>
                                                <form action="{{ route('admin.transports.attach-proof', $payment->id) }}" method="POST" enctype="multipart/form-data" class="flex items-center gap-1.5">
                                                    @csrf
                                                    <input type="file" name="payment_proof" required accept="image/jpeg,image/png"
                                                           class="block w-32 text-[10px] text-gray-600 file:mr-1 file:py-1 file:px-2 file:rounded file:border-0 file:bg-amber-100 file:text-amber-800 file:text-[10px] file:font-bold">
                                                    <button type="submit" class="px-2 py-1 rounded bg-amber-600 hover:bg-amber-700 text-white text-[10px] font-bold whitespace-nowrap">Lampirkan</button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-8 text-center">
                    <p class="text-sm font-semibold text-gray-700">Belum ada pencairan</p>
                    <p class="text-xs text-gray-500 mt-1">Riwayat muncul setelah pencairan pertama dicatat.</p>
                </div>
            @endif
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
                                    @if (($adjustmentCounts[$task->id] ?? 0) > 0)
                                        <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-600 border border-indigo-200 uppercase tracking-wider"
                                              title="{{ $adjustmentCounts[$task->id] }} koreksi manual tercatat">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                            Dikoreksi {{ $adjustmentCounts[$task->id] }}×
                                        </span>
                                    @endif
                                </td>
                                
                                <td class="py-3 px-3 sm:py-4 sm:px-6 text-center whitespace-nowrap">
                                    @if($task->status_antar === 'abaikan')
                                        <span class="text-gray-300 text-xl font-bold">-</span>
                                    @elseif($task->status_antar === 'selesai')
                                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-700 uppercase tracking-wider border border-emerald-200"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg> Selesai</span>
                                    @elseif($task->status_antar === 'tidak_masuk')
                                        <span class="inline-flex items-center px-3 py-1.5 rounded-md text-[10px] font-bold bg-rose-100 text-rose-700 uppercase tracking-wider border border-rose-200">Dibatalkan</span>
                                    @elseif($task->status_antar === 'libur')
                                        <span class="inline-flex items-center px-3 py-1.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-500 uppercase tracking-wider border border-slate-200" title="Hari libur akademik — tidak ditagihkan">Libur</span>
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
                                    @elseif($task->status_jemput === 'libur')
                                        <span class="inline-flex items-center px-3 py-1.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-500 uppercase tracking-wider border border-slate-200" title="Hari libur akademik — tidak ditagihkan">Libur</span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-700 uppercase tracking-wider border border-amber-200">Menunggu</span>
                                    @endif
                                </td>
                                
                                <td class="py-3 px-3 sm:py-4 sm:px-6 text-right whitespace-nowrap">
                                    @if($task->status_antar === 'libur' || $task->status_jemput === 'libur')
                                        <span class="text-xs font-medium italic text-slate-400">Libur akademik</span>
                                    @elseif($task->status_antar === 'tidak_masuk' || $task->status_jemput === 'tidak_masuk')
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
                                        {{-- Tanggal lampau yang belum selesai: dulu terkunci mati.
                                             Sekarang bisa dikoreksi lewat jalur ber-audit. --}}
                                        <button type="button"
                                                onclick="adjustLeg(this)"
                                                data-action="{{ route('admin.transports.tasks.update', $task->id) }}"
                                                data-date="{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d M Y') }}"
                                                data-antar="{{ $task->status_antar }}"
                                                data-jemput="{{ $task->status_jemput }}"
                                                class="text-xs font-bold text-indigo-700 hover:text-white bg-indigo-50 hover:bg-indigo-600 px-4 py-2 rounded-lg transition-all border border-indigo-200 hover:border-indigo-600 shadow-sm ml-auto flex items-center justify-end gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                            Koreksi
                                        </button>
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
            // Nominal diambil dari server (TransportBilling::nextPayout), bukan
            // diketik ulang di JS, supaya yang dikonfirmasi admin = yang dieksekusi.
            const amount = button.dataset.amount || '0';
            const trips = button.dataset.trips || '0';

            Swal.fire({
                title: 'Konfirmasi Pencairan',
                html: '<div class="text-left text-sm space-y-2">'
                    + '<p>Nominal yang akan dicairkan:</p>'
                    + '<p class="text-2xl font-extrabold text-emerald-700">Rp ' + amount + '</p>'
                    + '<p class="text-xs text-gray-500">' + trips + ' leg selesai yang belum pernah dicairkan.</p>'
                    + '<p class="text-xs text-gray-500 mt-2">Pastikan Anda sudah mentransfer dana ke rekening driver di atas.</p>'
                    + '</div>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#9ca3af',
                confirmButtonText: 'Ya, Catat Pencairan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { popup: 'rounded-xl' }
            }).then((result) => {
                if (result.isConfirmed) {
                    button.closest('form').submit();
                }
            });
        }

        /**
         * Koreksi manual satu leg ber-audit.
         *
         * Alasan disimpan di textarea Swal (bukan prompt bawaan) karena
         * koreksi tanpa alasan tidak bisa dipertanggungjawabkan, dan Swal
         * memberi ruang untuk menjelaskan konsekuensinya lebih dulu.
         */
        function adjustLeg(button) {
            const action = button.dataset.action;
            const date = button.dataset.date;
            const antar = button.dataset.antar;
            const jemput = button.dataset.jemput;

            const LEGS = {
                status_antar: { label: 'Antar (Pagi)', current: antar },
                status_jemput: { label: 'Jemput (Siang)', current: jemput }
            };

            // Leg yang `abaikan` tidak ditawarkan: kontraknya memang tidak
            // menyediakan layanan itu, jadi tidak ada yang perlu dikoreksi.
            const options = Object.entries(LEGS)
                .filter(([, v]) => v.current !== 'abaikan')
                .map(([key, v]) => {
                    const badge = v.current === 'selesai'
                        ? ' <span style="color:#059669">(sudah selesai)</span>'
                        : ' <span style="color:#d97706">(' + v.current + ')</span>';
                    return '<option value="' + key + '">' + v.label + badge + '</option>';
                })
                .join('');

            if (!options) {
                Swal.fire({
                    icon: 'info',
                    title: 'Tidak ada leg untuk dikoreksi',
                    text: 'Kedua leg pada jadwal ini berstatus diabaikan.',
                    customClass: { popup: 'rounded-xl' }
                });
                return;
            }

            Swal.fire({
                title: 'Koreksi Jadwal',
                html:
                    '<div style="text-align:left" class="space-y-3">'
                    + '<p style="font-size:13px;color:#6b7280">Tanggal <strong>' + date + '</strong>. '
                    + 'Koreksi dicatat permanen beserta alasannya.</p>'
                    + '<label style="font-size:12px;font-weight:700;color:#374151">Leg yang dikoreksi</label>'
                    + '<select id="swal-leg" class="swal2-select" style="display:block;width:100%;margin:4px 0 10px">' + options + '</select>'
                    + '<label style="font-size:12px;font-weight:700;color:#374151">Status baru</label>'
                    + '<select id="swal-to" class="swal2-select" style="display:block;width:100%;margin:4px 0 10px">'
                    + '<option value="selesai">Selesai (ditagihkan)</option>'
                    + '<option value="tidak_masuk">Tidak Masuk (tidak ditagihkan)</option>'
                    + '<option value="pending">Pending</option>'
                    + '</select>'
                    + '<label style="font-size:12px;font-weight:700;color:#374151">Alasan koreksi</label>'
                    + '<textarea id="swal-reason" class="swal2-textarea" style="display:block;width:100%;margin:4px 0 0" '
                    + 'placeholder="mis. Siswa terantar 4 Nov, driver lupa menandai"></textarea>'
                    + '</div>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#9ca3af',
                confirmButtonText: 'Simpan Koreksi',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { popup: 'rounded-xl' },
                preConfirm: () => {
                    const reason = document.getElementById('swal-reason').value.trim();
                    if (reason.length < 5) {
                        Swal.showValidationMessage('Alasan wajib diisi minimal 5 karakter.');
                        return false;
                    }
                    return {
                        leg: document.getElementById('swal-leg').value,
                        to: document.getElementById('swal-to').value,
                        reason: reason
                    };
                }
            }).then((result) => {
                if (!result.isConfirmed) return;

                // Form dibuat dinamis: halaman ini tidak punya form per-baris
                // untuk koreksi, dan menaruh 20 form tersembunyi lebih mahal.
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = action;

                const token = document.querySelector('meta[name="csrf-token"]');
                const parts = {
                    _token: token ? token.content : '',
                    _method: 'PUT',
                    adjust_leg: result.value.leg,
                    adjust_to: result.value.to,
                    adjust_reason: result.value.reason
                };

                Object.entries(parts).forEach(([k, v]) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = k;
                    input.value = v;
                    form.appendChild(input);
                });

                document.body.appendChild(form);
                form.submit();
            });
        }

    </script>
</x-app-layout>