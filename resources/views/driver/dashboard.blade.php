<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Pengantaran
        </h2>
    </x-slot>

    <div class="h-full w-full pb-20">
        
        @if (session('success'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'success', title: 'Update Berhasil', text: "{{ session('success') }}",
                        showConfirmButton: false, timer: 2000, customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        @if(!$isProfileComplete)
            <div class="mb-6 bg-amber-50 border-2 border-amber-300 rounded-xl p-4 flex items-start gap-4">
                <div class="p-2 bg-amber-100 rounded-lg text-amber-600 flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                </div>
                <div class="flex-1">
                    <h4 class="font-bold text-amber-900">Profil Belum Lengkap!</h4>
                    <p class="text-sm text-amber-800 mt-1">Nomor telepon atau rekening bank Anda belum diisi. Admin tidak dapat mentransfer pembayaran sebelum data rekening dilengkapi.</p>
                    <a href="{{ route('profile.edit') }}" class="mt-2 inline-flex items-center gap-1.5 text-sm font-bold text-amber-700 hover:text-amber-900 underline underline-offset-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                        Lengkapi Profil & Rekening Sekarang
                    </a>
                </div>
            </div>
        @endif

        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4 bg-emerald-600 p-6 rounded-xl text-white shadow-lg">
            <div>
                <h3 class="text-2xl font-bold">Halo, {{ Auth::user()->name }}!</h3>
                <p class="text-emerald-100 mt-1">Berikut adalah jadwal penjemputan & pengantaran Anda untuk hari ini.</p>
            </div>
            <div class="bg-white/20 px-4 py-2 rounded-lg inline-flex items-center gap-2 w-max backdrop-blur-sm">
                <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                <span class="font-bold tracking-wide">{{ \Carbon\Carbon::parse($today)->translatedFormat('l, d M Y') }}</span>
            </div>
        </div>

        <!-- 3 CARD RINGKASAN PENDAPATAN DRIVER -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
            <!-- Card 1: Sudah Dicairkan -->
            <div class="bg-white p-5 rounded-xl border border-emerald-100 shadow-sm flex items-center gap-4">
                <div class="p-3 bg-emerald-50 text-emerald-600 rounded-xl">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <span class="block text-xs font-bold text-emerald-600 uppercase tracking-wider">Sudah Dicairkan</span>
                    <span class="text-2xl font-bold text-gray-900">Rp {{ number_format($totalSudahDicairkan, 0, ',', '.') }}</span>
                    <span class="block text-[11px] text-gray-500 mt-0.5">Telah ditransfer Admin Koperasi</span>
                </div>
            </div>

            <!-- Card 2: Pendapatan Berjalan -->
            <div class="bg-white p-5 rounded-xl border border-blue-100 shadow-sm flex items-center gap-4">
                <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <span class="block text-xs font-bold text-blue-600 uppercase tracking-wider">Pendapatan Berjalan</span>
                    <span class="text-2xl font-bold text-gray-900">Rp {{ number_format($totalBelumDicairkan, 0, ',', '.') }}</span>
                    <span class="block text-[11px] text-gray-500 mt-0.5">Akumulasi trip yang belum dicairkan</span>
                </div>
            </div>

            <!-- Card 3: Total Trip Selesai -->
            <div class="bg-white p-5 rounded-xl border border-purple-100 shadow-sm flex items-center gap-4">
                <div class="p-3 bg-purple-50 text-purple-600 rounded-xl">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                </div>
                <div>
                    <span class="block text-xs font-bold text-purple-600 uppercase tracking-wider">Total Trip Selesai</span>
                    <span class="text-2xl font-bold text-gray-900">{{ $totalTripSelesai }}x Trip</span>
                    <span class="block text-[11px] text-gray-500 mt-0.5">Perjalanan antar & jemput sukses</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($tasks as $task)
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden flex flex-col">
                    <div class="p-5 border-b border-gray-100 flex justify-between items-start">
                        <div>
                            <h4 class="font-bold text-lg text-gray-800">{{ $task->contract->student->nama_lengkap ?? 'Siswa' }}</h4>
                            <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-2 py-1 rounded-md uppercase tracking-wider mt-1 inline-block">
                                {{ str_replace('_', ' ', $task->contract->tipe_layanan) }}
                            </span>
                        </div>
                    </div>
                    
                    <div class="p-5 bg-gray-50/50 flex-1 flex flex-col gap-4">
                        <!-- Cek Kondisi: Tidak Masuk -->
                        @if($task->status_antar === 'libur' || $task->status_jemput === 'libur')
                            <div class="flex items-center gap-2 text-slate-600 bg-slate-100 p-3 rounded-lg border border-slate-200">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                <span class="font-bold text-sm">Libur Akademik — tidak ada jadwal</span>
                            </div>
                        @elseif($task->status_antar === 'tidak_masuk' || $task->status_jemput === 'tidak_masuk')
                            <div class="flex items-center gap-2 text-rose-600 bg-rose-50 p-3 rounded-lg border border-rose-200">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                                <span class="font-bold text-sm">Siswa Tidak Masuk (Dibatalkan)</span>
                            </div>
                        @else
                            
                            <!-- Blok Antar Pagi -->
                            @if($task->status_antar !== 'abaikan')
                                <div class="flex flex-col gap-2">
                                    <span class="text-xs font-bold text-gray-500 uppercase">Perjalanan Antar (Pagi)</span>
                                    @if($task->status_antar === 'selesai')
                                        <div class="bg-emerald-100 text-emerald-700 p-3 rounded-lg flex items-center justify-between border border-emerald-200">
                                            <span class="font-bold text-sm">Selesai Diantar</span>
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                        </div>
                                    @else
                                        <form action="{{ route('driver.transports.status', $task->id) }}" method="POST">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="status_antar" value="selesai">
                                            <button type="button" onclick="confirmTaskCompletion(this, 'antar')" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg transition-all shadow-sm">
                                                Konfirmasi Selesai Antar
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif

                            <!-- Blok Jemput Siang -->
                            @if($task->status_jemput !== 'abaikan')
                                <div class="flex flex-col gap-2 {{ $task->status_antar !== 'abaikan' ? 'mt-2 pt-4 border-t border-gray-200' : '' }}">
                                    <span class="text-xs font-bold text-gray-500 uppercase">Perjalanan Jemput (Siang)</span>
                                    @if($task->status_jemput === 'selesai')
                                        <div class="bg-emerald-100 text-emerald-700 p-3 rounded-lg flex items-center justify-between border border-emerald-200">
                                            <span class="font-bold text-sm">Selesai Dijemput</span>
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                        </div>
                                    @else
                                        <form action="{{ route('driver.transports.status', $task->id) }}" method="POST">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="status_jemput" value="selesai">
                                            <button type="button" onclick="confirmTaskCompletion(this, 'jemput')" class="w-full bg-[#138ecb] hover:bg-[#107dac] text-white font-bold py-3 rounded-lg transition-all shadow-sm">
                                                Konfirmasi Selesai Jemput
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif

                        @endif
                    </div>

                    <!-- Footer Kontak -->
                    <div class="bg-gray-100 p-3 flex gap-2">
                        @if($task->contract->maps_link)
                            <a href="{{ $task->contract->maps_link }}" target="_blank" class="flex-1 flex justify-center items-center gap-2 bg-white text-gray-700 font-semibold py-2 rounded-lg shadow-sm border border-gray-200 hover:bg-gray-50">
                                <svg class="w-4 h-4 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                Maps
                            </a>
                        @endif
                        @if($task->contract->no_wa_ortu)
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $task->contract->no_wa_ortu) }}" target="_blank" class="flex-1 flex justify-center items-center gap-2 bg-emerald-500 text-white font-semibold py-2 rounded-lg shadow-sm hover:bg-emerald-600">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                                Chat Ortu
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white p-10 rounded-xl shadow-sm border border-gray-200 text-center">
                    <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <h3 class="text-xl font-bold text-gray-800">Tidak ada jadwal hari ini</h3>
                    <p class="text-gray-500 mt-1">Anda bisa bersantai, tidak ada siswa yang harus diantar atau dijemput.</p>
                </div>
            @endforelse
        </div>

        {{-- PENGISIAN MUNDUR 7 HARI ----------------------------------------
             Driver sering lupa menekan "selesai" saat di lapangan. Tanpa
             bagian ini, perjalanan yang benar-benar terjadi kemarin tidak
             bisa diklaim siapa pun kecuali admin. --}}
        @if(isset($backfillTasks) && $backfillTasks->count() > 0)
            <div class="mt-10 bg-amber-50 border border-amber-200 rounded-2xl overflow-hidden">
                <div class="p-6 border-b border-amber-200">
                    <h3 class="font-bold text-lg text-amber-900">Perjalanan Belum Ditandai</h3>
                    <p class="text-xs text-amber-700 mt-1">
                        Jadwal 7 hari terakhir yang masih <strong>pending</strong>. Jika perjalanan benar-benar terjadi,
                        tandai selesai di sini agar ikut diperhitungkan dalam pencairan.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-amber-200">
                        <thead class="bg-amber-100/50">
                            <tr>
                                <th class="py-3 px-4 text-left text-xs font-bold text-amber-800 uppercase tracking-wider">Tanggal</th>
                                <th class="py-3 px-4 text-left text-xs font-bold text-amber-800 uppercase tracking-wider">Siswa</th>
                                <th class="py-3 px-4 text-center text-xs font-bold text-amber-800 uppercase tracking-wider">Antar</th>
                                <th class="py-3 px-4 text-center text-xs font-bold text-amber-800 uppercase tracking-wider">Jemput</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-amber-100">
                            @foreach($backfillTasks as $task)
                                <tr class="hover:bg-amber-100/30 transition-colors">
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="text-sm font-bold text-gray-900 block">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('l') }}</span>
                                        <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($task->tanggal)->translatedFormat('d M Y') }}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="text-sm font-semibold text-gray-800">{{ $task->contract->student->nama_lengkap ?? 'Siswa' }}</span>
                                    </td>
                                    @foreach(['status_antar' => 'Antar', 'status_jemput' => 'Jemput'] as $field => $label)
                                        <td class="py-3 px-4 text-center whitespace-nowrap">
                                            @if($task->{$field} === 'pending')
                                                <form action="{{ route('driver.transports.status', $task->id) }}" method="POST" class="inline">
                                                    @csrf @method('PUT')
                                                    <input type="hidden" name="{{ $field }}" value="selesai">
                                                    <button type="submit" class="text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 px-3 py-1.5 rounded-lg transition-colors shadow-sm">
                                                        Tandai Selesai
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs font-medium italic text-gray-400">{{ $task->{$field} }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- RIWAYAT PENCAIRAN ----------------------------------------------
             Driver berhak melihat apa yang sudah dibayarkan, bukan hanya
             totalnya. Tanpa ini, sengketa "sudah/belum dibayar" hanya bisa
             diselesaikan lewat panel admin. --}}
        <div class="mt-10 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="font-bold text-lg text-gray-800">Riwayat Pencairan</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Catatan transfer yang sudah dilakukan Admin Koperasi.</p>
                </div>
                <span class="text-xs font-bold bg-emerald-50 text-emerald-700 px-3 py-1.5 rounded-lg border border-emerald-100 self-start sm:self-auto">
                    {{ isset($payoutHistory) ? $payoutHistory->count() : 0 }} Pencairan
                </span>
            </div>

            @if(isset($payoutHistory) && $payoutHistory->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50/60">
                            <tr>
                                <th class="py-3.5 px-6 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Tanggal Cair</th>
                                <th class="py-3.5 px-6 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Periode</th>
                                <th class="py-3.5 px-6 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Siswa</th>
                                <th class="py-3.5 px-6 text-center text-xs font-bold text-gray-400 uppercase tracking-wider">Leg</th>
                                <th class="py-3.5 px-6 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">Nominal</th>
                                <th class="py-3.5 px-6 text-center text-xs font-bold text-gray-400 uppercase tracking-wider">Bukti</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            @foreach($payoutHistory as $payment)
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="py-3 px-6 whitespace-nowrap text-gray-600 font-medium">
                                        {{ $payment->created_at->translatedFormat('d M Y') }}
                                        <span class="block text-[10px] text-gray-400">{{ $payment->created_at->translatedFormat('H:i') }} WIB</span>
                                    </td>
                                    <td class="py-3 px-6">
                                        {{-- Rentang tanggal diturunkan dari task_ids, bukan dari
                                             ketikan admin — label manual bisa sesingkat "minggu". --}}
                                        <span class="font-bold text-gray-800 block">
                                            {{ $payment->periodRange() ?? $payment->period_label }}
                                        </span>
                                        @if($payment->periodRange() && $payment->periodRange() !== $payment->period_label)
                                            <span class="text-[10px] text-gray-400 block">{{ $payment->period_label }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-6 text-gray-600">
                                        {{ $payment->contract->student->nama_lengkap ?? '-' }}
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-100">
                                            {{ $payment->legCount() }} leg
                                        </span>
                                    </td>
                                    <td class="py-3 px-6 text-right font-extrabold text-emerald-600 whitespace-nowrap">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        @if($payment->hasProof())
                                            <a href="{{ route('payments.proof', ['type' => 'armada', 'id' => $payment->id]) }}"
                                               target="_blank"
                                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold transition-colors">
                                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                Lihat
                                            </a>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold"
                                                  title="Bukti transfer belum tersedia — hubungi Admin Koperasi.">
                                                Belum ada
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-10 text-center">
                    <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    <p class="text-sm font-semibold text-gray-700">Belum ada pencairan</p>
                    <p class="text-xs text-gray-500 mt-1">Riwayat akan muncul setelah admin mencatat transfer pertama.</p>
                </div>
            @endif
        </div>

        <!-- KONTRAK SISWA BINAAN ARMADA -->
        <div class="mt-10 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="font-bold text-lg text-gray-800">Daftar Kontrak Siswa Binaan</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Daftar seluruh siswa dalam tanggung jawab antar-jemput armada Anda.</p>
                </div>
                <span class="text-xs font-bold bg-emerald-50 text-emerald-700 px-3 py-1.5 rounded-lg border border-emerald-100 self-start sm:self-auto">
                    {{ isset($allContracts) ? $allContracts->count() : 0 }} Siswa Terdaftar
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50/60">
                        <tr>
                            <th class="py-3.5 px-6 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Nama Siswa</th>
                            <th class="py-3.5 px-6 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Layanan</th>
                            <th class="py-3.5 px-6 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Periode Kontrak</th>
                            <th class="py-3.5 px-6 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Tarif Dasar</th>
                            <th class="py-3.5 px-6 text-center text-xs font-bold text-gray-400 uppercase tracking-wider">Status Pencairan</th>
                            <th class="py-3.5 px-6 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">Kontak & Alamat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @if(isset($allContracts) && $allContracts->count() > 0)
                            @foreach($allContracts as $contract)
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 font-bold text-gray-900">
                                        {{ $contract->student->nama_lengkap ?? '(Siswa)' }}
                                        <span class="block text-[10px] text-gray-400 font-normal">Kelas: {{ $contract->student->kelas ?? '-' }}</span>
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $contract->tipe_layanan === 'antar_jemput' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }}">
                                            {{ str_replace('_', ' ', $contract->tipe_layanan) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 text-gray-600 font-medium whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($contract->start_date)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($contract->end_date)->format('d/m/Y') }}
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 font-bold text-emerald-600 whitespace-nowrap">
                                        Rp {{ number_format($contract->tarif_per_jalan, 0, ',', '.') }}/jalan
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-extrabold uppercase {{ $contract->payment_status === 'lunas' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                            {{ $contract->payment_status === 'lunas' ? 'Lunas Dicairkan' : 'Berjalan (Belum Cair)' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 text-right whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-1.5">
                                            @if($contract->maps_link)
                                                <a href="{{ $contract->maps_link }}" target="_blank" class="px-2.5 py-1 bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white rounded-md font-bold transition-colors">Maps</a>
                                            @endif
                                            @if($contract->no_wa_ortu)
                                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $contract->no_wa_ortu) }}" target="_blank" class="px-2.5 py-1 bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white rounded-md font-bold transition-colors">WA Ortu</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="6" class="py-6 text-center text-gray-400">Belum ada kontrak siswa binaan terdaftar.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function confirmTaskCompletion(button, type) {
            const label = type === 'antar' ? 'Perjalanan Antar (Pagi)' : 'Perjalanan Jemput (Siang)';
            Swal.fire({
                title: 'Konfirmasi ' + label + '?',
                text: 'Pastikan siswa sudah sampai di tujuan dengan selamat.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: type === 'antar' ? '#2563eb' : '#138ecb',
                cancelButtonColor: '#9ca3af',
                confirmButtonText: 'Ya, Selesai!',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { popup: 'rounded-xl' }
            }).then((result) => {
                if (result.isConfirmed) {
                    button.closest('form').submit();
                }
            });
        }
    </script>
</x-app-layout>