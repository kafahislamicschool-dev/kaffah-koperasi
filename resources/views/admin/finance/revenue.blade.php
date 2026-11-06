<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Pendapatan
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <x-step-guide :steps="[
            'Pilih bulan yang ingin dilihat',
            'Cek uang masuk dan tunggakan',
            'Unduh rekap bila perlu',
            ]" />

            {{-- Kontrol periode --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <form method="GET" action="{{ route('admin.finance.revenue') }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Periode</label>
                        <input type="month" name="periode" value="{{ $periode }}"
                               class="rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                    </div>
                    <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-sm px-4 py-2.5 min-h-[44px] rounded-lg transition-colors">
                        Lihat
                    </button>
                    <p class="ml-auto text-xs text-gray-400">
                        Angka dihitung ulang dari invoice &amp; pembayaran, tidak disimpan.
                    </p>
                </form>
            </div>

            {{-- Kartu utama --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                @php
                    $kartu = [
                        ['label' => 'Uang Masuk', 'nilai' => $ringkasan['masuk'], 'warna' => 'text-emerald-600'],
                        ['label' => 'Piutang', 'nilai' => $ringkasan['piutang'], 'warna' => 'text-amber-600'],
                        ['label' => 'Keuntungan Tagihan', 'nilai' => $ringkasan['margin'], 'warna' => 'text-blue-700'],
                        ['label' => 'Uang Kembali', 'nilai' => $ringkasan['refund'], 'warna' => 'text-red-600'],
                    ];
                @endphp
                @foreach ($kartu as $k)
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">{{ $k['label'] }}</p>
                        <p class="text-lg font-extrabold {{ $k['warna'] }} mt-1 whitespace-nowrap">
                            Rp {{ number_format($k['nilai'], 0, ',', '.') }}
                        </p>
                    </div>
                @endforeach
            </div>

            {{-- Per program --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Uang Masuk per Program</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Diambil dari invoice yang sudah diterbitkan pada {{ $periode }}.</p>
                </div>
                @if ($perProgram->isEmpty())
                    <div class="p-8 text-center text-sm text-gray-500">
                        Belum ada tagihan terbit pada {{ $periode }}.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/60">
                                <tr>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Program</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase">Invoice</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase">Qty</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Ditagihkan</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Biaya ke Vendor</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Keuntungan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                @foreach ($perProgram as $p)
                                    <tr>
                                        <td class="py-3 px-5">
                                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold border
                                                {{ $p['program'] === 'katering' ? 'bg-blue-50 text-blue-700 border-blue-100' : 'bg-purple-50 text-purple-700 border-purple-100' }}">
                                                {{ ucfirst($p['program']) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-5 text-center text-gray-700">{{ $p['jumlah_invoice'] }}</td>
                                        <td class="py-3 px-5 text-center text-gray-700">{{ number_format($p['qty'], 0, ',', '.') }}</td>
                                        <td class="py-3 px-5 text-right font-semibold text-gray-800 whitespace-nowrap">Rp {{ number_format($p['jual'], 0, ',', '.') }}</td>
                                        <td class="py-3 px-5 text-right text-red-600 whitespace-nowrap">Rp {{ number_format($p['biaya'], 0, ',', '.') }}</td>
                                        <td class="py-3 px-5 text-right font-bold text-emerald-600 whitespace-nowrap">Rp {{ number_format($p['margin'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Tren 6 bulan --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-bold text-gray-800 mb-1">Tren 6 Bulan</h3>
                <p class="text-xs text-gray-500 mb-4">Batang gelap = yang ditagihkan, batang hijau = yang benar-benar masuk.</p>
                <div class="space-y-3">
                    @foreach ($tren as $t)
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-semibold text-gray-600">{{ $t['label'] }}</span>
                                <span class="text-gray-500">
                                    Rp {{ number_format($t['masuk'], 0, ',', '.') }}
                                    <span class="text-gray-300">/</span>
                                    Rp {{ number_format($t['diterbitkan'], 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="h-2 bg-gray-100 rounded-full overflow-hidden relative">
                                <div class="absolute inset-y-0 left-0 bg-gray-300 rounded-full"
                                     style="width: {{ max(1, round(($t['diterbitkan'] / $trenMaks) * 100)) }}%"></div>
                                <div class="absolute inset-y-0 left-0 bg-emerald-500 rounded-full"
                                     style="width: {{ max(0, round(($t['masuk'] / $trenMaks) * 100)) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Laba rugi --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Laba Rugi {{ $periode }}</h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Margin tagihan = hak sekolah di atas kertas. Kas bersih = uang yang benar-benar tersisa.
                    </p>
                </div>
                <div class="p-5 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Uang masuk dari orang tua</span>
                        <span class="font-semibold text-emerald-600">Rp {{ number_format($labaRugi['masuk'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Biaya ke vendor (di dalam tagihan)</span>
                        <span class="font-semibold text-red-600">− Rp {{ number_format($labaRugi['biaya_tagihan'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between border-t border-gray-100 pt-2">
                        <span class="font-semibold text-gray-700">Margin tagihan</span>
                        <span class="font-bold text-blue-700">Rp {{ number_format($labaRugi['margin_tagihan'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Uang Kembali (kembali ke ortu)</span>
                        <span class="font-semibold text-red-600">− Rp {{ number_format($labaRugi['refund'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between border-t border-gray-100 pt-2">
                        <span class="font-semibold text-gray-700">Keuntungan bersih bulan ini</span>
                        <span class="font-extrabold text-emerald-600">Rp {{ number_format($labaRugi['margin_bersih'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            {{-- Arus kas: rentang waktunya beda dari laba rugi periode, jadi dipisah --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Uang Masuk &amp; Keluar (Total)</h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Semua uang masuk dikurangi semua yang sudah keluar — tidak dibatasi periode,
                        supaya bisa dibandingkan setara. Saldo ini gambaran kas terkini.
                    </p>
                </div>
                <div class="p-5 space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total uang masuk dari orang tua</span>
                        <span class="font-semibold text-emerald-600">Rp {{ number_format($kas['masuk_total'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total pencairan ke vendor/driver</span>
                        <span class="font-semibold text-orange-600">− Rp {{ number_format($kas['keluar_total'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total refund ke orang tua</span>
                        <span class="font-semibold text-red-600">− Rp {{ number_format($kas['refund_total'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between bg-gray-50 rounded-lg px-3 py-2 -mx-1 mt-2">
                        <span class="font-bold text-gray-700">Sisa Uang di Kas</span>
                        <span class="font-extrabold {{ $kas['saldo'] >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                            Rp {{ number_format($kas['saldo'], 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-400 pt-1">
                        Catatan: tabel pembayaran vendor belum punya kolom periode tagihan, jadi pencairan
                        tidak bisa dipecah per bulan. Selama itu belum ada, arus kas hanya valid sebagai total.
                    </p>
                </div>
            </div>

            {{-- Aging piutang --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-bold text-gray-800 mb-1">Tunggakan per Umur</h3>
                <p class="text-xs text-gray-500 mb-4">Umur tunggakan dihitung sejak jatuh tempo, seluruh periode.</p>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    @php
                        $agingKartu = [
                            ['label' => 'Belum tempo', 'nilai' => $aging['belum_jatuh_tempo'], 'warna' => 'text-gray-600'],
                            ['label' => '0–30 hari', 'nilai' => $aging['0-30'], 'warna' => 'text-amber-600'],
                            ['label' => '31–60 hari', 'nilai' => $aging['31-60'], 'warna' => 'text-orange-600'],
                            ['label' => '> 60 hari', 'nilai' => $aging['>60'], 'warna' => 'text-red-600'],
                        ];
                    @endphp
                    @foreach ($agingKartu as $a)
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-[10px] font-bold text-gray-400 uppercase">{{ $a['label'] }}</p>
                            <p class="font-extrabold {{ $a['warna'] }} mt-1 whitespace-nowrap text-sm">
                                Rp {{ number_format($a['nilai'], 0, ',', '.') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Status bayar per kelas --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Tagihan per Kelas</h3>
                </div>
                @if ($perKelas->isEmpty())
                    <div class="p-8 text-center text-sm text-gray-500">Belum ada tagihan.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/60">
                                <tr>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Kelas</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase">Siswa</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Ditagihkan</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Dibayar</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Sisa</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                @foreach ($perKelas as $k)
                                    <tr>
                                        <td class="py-3 px-5 font-semibold text-gray-800">{{ $k['kelas'] }}</td>
                                        <td class="py-3 px-5 text-center text-gray-700">{{ $k['siswa'] }}</td>
                                        <td class="py-3 px-5 text-right text-gray-800 whitespace-nowrap">Rp {{ number_format($k['total'], 0, ',', '.') }}</td>
                                        <td class="py-3 px-5 text-right text-emerald-600 whitespace-nowrap">Rp {{ number_format($k['dibayar'], 0, ',', '.') }}</td>
                                        <td class="py-3 px-5 text-right font-bold whitespace-nowrap {{ $k['sisa'] > 0 ? 'text-amber-600' : 'text-gray-300' }}">
                                            Rp {{ number_format($k['sisa'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Kandidat suspend --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Siswa Menunggak</h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Nunggak lebih dari 30 hari. Suspend mengisi <span class="font-semibold">aktif_sampai</span>,
                        tidak menghapus kontrak — riwayat tetap utuh.
                    </p>
                </div>
                @if (empty($kandidatSuspend))
                    <div class="p-8 text-center text-sm text-gray-500">Tidak ada tunggakan di atas 30 hari.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/60">
                                <tr>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Siswa</th>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Kelas</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Nunggak</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase">Lewat</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                @foreach ($kandidatSuspend as $k)
                                    <tr>
                                        <td class="py-3 px-5 font-semibold text-gray-800">{{ $k['student_name'] }}</td>
                                        <td class="py-3 px-5 text-gray-600 text-xs">{{ $k['class_name'] ?? '—' }}</td>
                                        <td class="py-3 px-5 text-right font-bold text-red-600 whitespace-nowrap">Rp {{ number_format($k['total_nunggak'], 0, ',', '.') }}</td>
                                        <td class="py-3 px-5 text-center text-xs text-gray-600">{{ $k['hari'] }} hari</td>
                                        <td class="py-3 px-5 text-center">
                                            <a href="{{ route('admin.finance.programs', ['periode' => $periode]) }}"
                                               class="text-[11px] font-bold text-blue-600 hover:text-blue-700">Kelola Program</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Program aktif --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-bold text-gray-800 mb-3">Siswa Terdaftar Program</h3>
                <div class="grid grid-cols-2 gap-3">
                    @foreach (['katering', 'armada'] as $prog)
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-[10px] font-bold text-gray-400 uppercase">{{ ucfirst($prog) }}</p>
                            <p class="text-lg font-extrabold text-gray-800">{{ $programAktif[$prog] ?? 0 }} <span class="text-xs font-semibold text-gray-400">siswa</span></p>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
