<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Tagihan Orang Tua
            </h2>
            <a href="{{ route('admin.finance.invoices.export', ['periode' => $periode]) }}"
               class="inline-flex items-center gap-1.5 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-bold px-3 py-2.5 min-h-[44px] rounded-lg transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                Unduh Rekap (CSV)
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <x-step-guide :steps="[
            'Terbitkan tagihan bulan ini',
            'Catat pembayaran yang masuk',
            'Cetak untuk orang tua',
            ]" />

            @if (session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm">
                    <span class="font-bold block mb-1">Tidak bisa diproses:</span>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                    </ul>
                </div>
            @endif

            {{-- Kartu ringkasan periode --}}
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                @php
                    $kartu = [
                        ['label' => 'Ditagihkan', 'nilai' => $ringkasan['diterbitkan'], 'warna' => 'text-gray-800'],
                        ['label' => 'Uang Masuk', 'nilai' => $ringkasan['masuk'], 'warna' => 'text-emerald-600'],
                        ['label' => 'Piutang', 'nilai' => $ringkasan['piutang'], 'warna' => 'text-amber-600'],
                        ['label' => 'Biaya Vendor', 'nilai' => $ringkasan['biaya'], 'warna' => 'text-red-600'],
                        ['label' => 'Margin', 'nilai' => $ringkasan['margin'], 'warna' => 'text-blue-700'],
                    ];
                @endphp
                @foreach ($kartu as $k)
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">{{ $k['label'] }}</p>
                        <p class="text-base font-extrabold {{ $k['warna'] }} mt-1 whitespace-nowrap">
                            Rp {{ number_format($k['nilai'], 0, ',', '.') }}
                        </p>
                    </div>
                @endforeach
            </div>

            {{-- Form periode + terbitkan --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <div class="flex flex-col lg:flex-row lg:items-end gap-4">
                    <form method="GET" action="{{ route('admin.finance.invoices') }}" class="flex items-end gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Periode</label>
                            <input type="month" name="periode" value="{{ $periode }}"
                                   class="rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                        </div>
                        <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-sm px-4 py-2.5 min-h-[44px] rounded-lg transition-colors">
                            Lihat
                        </button>
                    </form>

                    <div class="lg:ml-auto flex items-end gap-3">
                        <form method="POST" action="{{ route('admin.finance.invoices.generate') }}"
                              onsubmit="return confirm('Terbitkan tagihan untuk periode {{ $periode }}? Siswa yang sudah punya tagihan akan dilewati.')">
                            @csrf
                            <input type="hidden" name="periode" value="{{ $periode }}">
                            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm px-4 py-2.5 min-h-[44px] rounded-lg transition-colors whitespace-nowrap">
                                Terbitkan Tagihan {{ $periode }}
                            </button>
                        </form>
                    </div>
                </div>

                @if ($perProgram->isNotEmpty())
                    <div class="mt-4 pt-4 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($perProgram as $prog => $r)
                            <div class="bg-gray-50 rounded-lg p-3">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-[11px] font-bold text-gray-600 uppercase">{{ $prog }}</span>
                                    <span class="text-[10px] text-gray-400">{{ number_format($r['qty'], 0, ',', '.') }} unit</span>
                                </div>
                                <div class="flex justify-between text-xs">
                                    <span class="text-gray-500">Jual</span>
                                    <span class="font-bold text-gray-800">Rp {{ number_format($r['jual'], 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between text-xs">
                                    <span class="text-gray-500">Biaya</span>
                                    <span class="font-semibold text-red-600">Rp {{ number_format($r['biaya'], 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between text-xs border-t border-gray-200 mt-1 pt-1">
                                    <span class="text-gray-500">Margin</span>
                                    <span class="font-extrabold text-emerald-600">Rp {{ number_format($r['margin'], 0, ',', '.') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Daftar tagihan --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Tagihan {{ $periode }}</h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Harga dan hari sudah dibekukan saat terbit — mengubah harga jual tidak mengubah baris ini.
                    </p>
                </div>

                @if ($invoices->isEmpty())
                    <div class="p-10 text-center">
                        <p class="text-sm font-semibold text-gray-700">Belum ada tagihan untuk {{ $periode }}</p>
                        <p class="text-xs text-gray-500 mt-1">
                            Tekan <span class="font-semibold">Terbitkan Tagihan</span> di atas. Pastikan siswa sudah didaftarkan dan harga jual sudah diatur.
                        </p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/60">
                                <tr>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">No. Invoice</th>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Siswa</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase tracking-wider">Tagihan</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase tracking-wider">Dibayar</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase tracking-wider">Sisa</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase tracking-wider">Margin</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                @foreach ($invoices as $inv)
                                    @php $dibayar = $inv->paidAmount(); $sisa = $inv->outstanding(); @endphp
                                    <tr class="hover:bg-gray-50/50">
                                        <td class="py-3 px-5 font-mono text-[11px] text-gray-500 whitespace-nowrap">{{ $inv->invoice_number }}</td>
                                        <td class="py-3 px-5">
                                            <p class="font-semibold text-gray-800">{{ $inv->student_name }}</p>
                                            <p class="text-[11px] text-gray-400">{{ $inv->class_name ?? '—' }}</p>
                                        </td>
                                        <td class="py-3 px-5 text-right font-semibold text-gray-800 whitespace-nowrap">
                                            Rp {{ number_format($inv->total, 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-5 text-right text-emerald-600 font-semibold whitespace-nowrap">
                                            Rp {{ number_format($dibayar, 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-5 text-right font-bold whitespace-nowrap {{ $sisa > 0 ? 'text-amber-600' : 'text-gray-300' }}">
                                            Rp {{ number_format($sisa, 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-5 text-right text-[12px] text-blue-700 whitespace-nowrap">
                                            Rp {{ number_format($inv->margin(), 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-5 text-center">
                                            @php
                                                $badge = match($inv->status) {
                                                    'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                    'partial' => 'bg-amber-50 text-amber-700 border-amber-200',
                                                    'void' => 'bg-gray-100 text-gray-500 border-gray-200',
                                                    default => 'bg-blue-50 text-blue-700 border-blue-200',
                                                };
                                                $teks = match($inv->status) {
                                                    'paid' => 'Lunas',
                                                    'partial' => 'Sebagian',
                                                    'void' => 'Batal',
                                                    default => 'Belum Bayar',
                                                };
                                            @endphp
                                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold border {{ $badge }}">{{ $teks }}</span>
                                            @if ($inv->isOverdue())
                                                <span class="block text-[10px] text-red-500 font-bold mt-0.5">Lewat tempo</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-5 text-center">
                                            <a href="{{ route('admin.finance.invoices.show', $inv->id) }}"
                                               class="text-[11px] font-bold text-blue-600 hover:text-blue-700">Detail</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-gray-50/60">
                                <tr class="text-sm font-bold">
                                    <td colspan="2" class="py-3 px-5 text-gray-600 text-xs uppercase">Total {{ $invoices->count() }} tagihan</td>
                                    <td class="py-3 px-5 text-right text-gray-800 whitespace-nowrap">Rp {{ number_format($invoices->sum('total'), 0, ',', '.') }}</td>
                                    <td class="py-3 px-5 text-right text-emerald-600 whitespace-nowrap">Rp {{ number_format($ringkasan['masuk'], 0, ',', '.') }}</td>
                                    <td class="py-3 px-5 text-right text-amber-600 whitespace-nowrap">Rp {{ number_format($ringkasan['piutang'], 0, ',', '.') }}</td>
                                    <td class="py-3 px-5 text-right text-blue-700 whitespace-nowrap">Rp {{ number_format($ringkasan['margin'], 0, ',', '.') }}</td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
