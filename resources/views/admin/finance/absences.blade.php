<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Absensi &amp; Refund
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <x-step-guide :steps="[
            'Catat siswa yang tidak hadir',
            'Hitung uang yang harus dikembalikan',
            'Transfer &amp; simpan bukti',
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

            {{-- Kontrol periode --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <form method="GET" action="{{ route('admin.finance.absences') }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Periode</label>
                        <input type="month" name="periode" value="{{ $periode }}"
                               class="rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                    </div>
                    <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-sm px-4 py-2.5 min-h-[44px] rounded-lg transition-colors">
                        Lihat
                    </button>
                    <div class="ml-auto">
                        <form method="POST" action="{{ route('admin.finance.absences.sync') }}">
                            @csrf
                            <input type="hidden" name="periode" value="{{ $periode }}">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-4 py-2.5 min-h-[44px] rounded-lg transition-colors whitespace-nowrap">
                                Tarik Absen Armada
                            </button>
                        </form>
                    </div>
                </form>
                <p class="text-xs text-gray-500 mt-3">
                    Nominal refund = jumlah hari absen &times; <span class="font-semibold">harga jual per hari</span>
                    (bukan harga vendor). Untuk armada antar-jemput, harga per hari sudah mencakup 2 leg.
                    Harga diambil dari yang benar-benar tertagih di invoice periode itu.
                    Uang dikembalikan manual oleh sekolah.
                </p>
            </div>

            {{-- Catat absensi --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-bold text-gray-800 text-sm mb-3">Catat Absensi</h3>
                <form method="POST" action="{{ route('admin.finance.absences.store') }}"
                      class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                    @csrf
                    <input type="hidden" name="periode" value="{{ $periode }}">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-gray-600 mb-1">Siswa</label>
                        <select name="student_id" required
                                class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                            <option value="">— pilih siswa —</option>
                            @foreach ($siswa as $s)
                                <option value="{{ $s->id }}">{{ $s->nama_lengkap }}{{ $s->kelas ? ' — '.$s->kelas : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 mb-1">Program</label>
                        <select name="program" required
                                class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                            <option value="katering">Katering</option>
                            <option value="armada">Armada</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 mb-1">Tanggal</label>
                        <input type="date" name="tanggal" required
                               value="{{ now('Asia/Jakarta')->toDateString() }}"
                               class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                    </div>
                    <div>
                        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm py-2.5 min-h-[44px] rounded-lg transition-colors">
                            Simpan
                        </button>
                    </div>
                    <div class="sm:col-span-5">
                        <label class="block text-[11px] font-bold text-gray-600 mb-1">Keterangan <span class="font-normal text-gray-400">(opsional)</span></label>
                        <input type="text" name="keterangan" maxlength="255" placeholder="mis. sakit, izin, tanpa kabar"
                               class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                    </div>
                </form>
            </div>

            {{-- Rekap: dasar refund --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Rekap Absensi {{ $periode }}</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Satu baris per siswa &amp; program. Refund dihitung dari sini.</p>
                </div>

                @if ($rekap->isEmpty())
                    <div class="p-10 text-center">
                        <p class="text-sm font-semibold text-gray-700">Belum ada absensi pada {{ $periode }}</p>
                        <p class="text-xs text-gray-500 mt-1">Catat lewat form di atas, atau tarik dari jadwal armada.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/60">
                                <tr>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Siswa</th>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Program</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Hari</th>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Tanggal</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase tracking-wider">Harga Jual / Hari</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase tracking-wider">Nilai Refund</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                @foreach ($rekap as $r)
                                    <tr class="hover:bg-gray-50/50">
                                        <td class="py-3 px-5">
                                            <p class="font-semibold text-gray-800">{{ $r['student_name'] }}</p>
                                            <p class="text-[11px] text-gray-400">{{ $r['kelas'] ?? '—' }}</p>
                                        </td>
                                        <td class="py-3 px-5">
                                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold border
                                                {{ $r['program'] === 'katering' ? 'bg-blue-50 text-blue-700 border-blue-100' : 'bg-purple-50 text-purple-700 border-purple-100' }}">
                                                {{ ucfirst($r['program']) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-5 text-center font-bold text-gray-800">{{ $r['hari'] }}</td>
                                        <td class="py-3 px-5 text-xs text-gray-500">{{ $r['tanggal'] }}</td>
                                        <td class="py-3 px-5 text-right text-gray-700 whitespace-nowrap">
                                            Rp {{ number_format($r['hitung']['unit_price'], 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-5 text-right font-bold text-amber-600 whitespace-nowrap">
                                            Rp {{ number_format($r['hitung']['amount'], 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-5 text-center">
                                            @if ($r['sudah_ada_refund'])
                                                <span class="text-[11px] font-bold text-emerald-600">Sudah dihitung</span>
                                            @else
                                                <form method="POST" action="{{ route('admin.finance.absences.refund') }}">
                                                    @csrf
                                                    <input type="hidden" name="student_id" value="{{ $r['student_id'] }}">
                                                    <input type="hidden" name="periode" value="{{ $periode }}">
                                                    <input type="hidden" name="program" value="{{ $r['program'] }}">
                                                    <button type="submit" class="text-[11px] font-bold text-blue-600 hover:text-blue-700">
                                                        Hitung Refund
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Daftar absensi detail --}}
            @if ($absences->isNotEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100">
                        <h3 class="font-bold text-gray-800">Detail Absensi</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/60">
                                <tr>
                                    <th class="py-2.5 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Tanggal</th>
                                    <th class="py-2.5 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Siswa</th>
                                    <th class="py-2.5 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Program</th>
                                    <th class="py-2.5 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Keterangan</th>
                                    <th class="py-2.5 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Sumber</th>
                                    <th class="py-2.5 px-5 text-center text-[10px] font-bold text-gray-400 uppercase">Hapus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                @foreach ($absences as $a)
                                    <tr>
                                        <td class="py-2.5 px-5 text-xs text-gray-600 whitespace-nowrap">{{ $a->tanggal->format('d M Y') }}</td>
                                        <td class="py-2.5 px-5 text-gray-800">{{ $a->student?->nama_lengkap ?? ('Siswa #'.$a->student_id) }}</td>
                                        <td class="py-2.5 px-5 text-xs text-gray-600">{{ ucfirst($a->program) }}</td>
                                        <td class="py-2.5 px-5 text-xs text-gray-500">{{ $a->keterangan ?: '—' }}</td>
                                        <td class="py-2.5 px-5">
                                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold
                                                {{ $a->sumber === 'sync' ? 'bg-blue-50 text-blue-700 border border-blue-100' : 'bg-gray-100 text-gray-600 border border-gray-200' }}">
                                                {{ $a->sumber }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-5 text-center">
                                            <form method="POST" action="{{ route('admin.finance.absences.destroy', $a->id) }}"
                                                  onsubmit="return confirm('Hapus absensi {{ $a->tanggal->format('d M Y') }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[11px] font-bold text-red-500 hover:text-red-600">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- Daftar refund --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Refund {{ $periode }}</h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Alur: <span class="font-semibold">dihitung</span> &rarr;
                        <span class="font-semibold">ditransfer</span> &rarr;
                        <span class="font-semibold">selesai</span>. Transfer dilakukan manual oleh sekolah.
                    </p>
                </div>

                @if ($refunds->isEmpty())
                    <div class="p-10 text-center">
                        <p class="text-sm font-semibold text-gray-700">Belum ada refund dihitung</p>
                        <p class="text-xs text-gray-500 mt-1">Tekan <span class="font-semibold">Hitung Refund</span> pada rekap di atas.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/60">
                                <tr>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Siswa</th>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Program</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Hari</th>
                                    <th class="py-3 px-5 text-right text-[10px] font-bold text-gray-400 uppercase tracking-wider">Nominal</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                                    <th class="py-3 px-5 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Bukti</th>
                                    <th class="py-3 px-5 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                @foreach ($refunds as $r)
                                    <tr>
                                        <td class="py-3 px-5">
                                            <p class="font-semibold text-gray-800">{{ $r->student_name }}</p>
                                            <p class="text-[11px] text-gray-400">{{ $r->transferred_at?->format('d M Y') ?? '—' }}</p>
                                        </td>
                                        <td class="py-3 px-5 text-xs text-gray-600">{{ ucfirst($r->program) }}</td>
                                        <td class="py-3 px-5 text-center text-gray-700">{{ $r->absent_days }}</td>
                                        <td class="py-3 px-5 text-right font-bold text-amber-600 whitespace-nowrap">
                                            Rp {{ number_format($r->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-5 text-center">
                                            @php
                                                $badge = match($r->status) {
                                                    'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                    'ditransfer' => 'bg-blue-50 text-blue-700 border-blue-200',
                                                    'void' => 'bg-gray-100 text-gray-500 border-gray-200',
                                                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                                                };
                                            @endphp
                                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold border {{ $badge }}">
                                                {{ ucfirst($r->status) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-5">
                                            @if ($r->proof_path)
                                                <a href="{{ route('admin.finance.refunds.proof', $r->id) }}" target="_blank"
                                                   class="text-[11px] font-bold text-blue-600 hover:text-blue-700">Lihat</a>
                                            @else
                                                <span class="text-[11px] text-gray-300">—</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-5 text-center">
                                            @if ($r->status === 'dihitung')
                                                <details class="text-left">
                                                    <summary class="text-[11px] font-bold text-blue-600 cursor-pointer">Tandai Transfer</summary>
                                                    <form method="POST" action="{{ route('admin.finance.refunds.transfer', $r->id) }}"
                                                          enctype="multipart/form-data" class="mt-2 space-y-2 w-56">
                                                        @csrf
                                                        <input type="date" name="transferred_at" required
                                                               value="{{ now('Asia/Jakarta')->toDateString() }}"
                                                               class="w-full rounded border-gray-300 text-xs">
                                                        <input type="file" name="proof" required accept="image/jpeg,image/png"
                                                               class="w-full text-[11px]">
                                                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px] py-2.5 rounded">
                                                            Unggah Bukti
                                                        </button>
                                                    </form>
                                                </details>
                                            @elseif ($r->status === 'ditransfer')
                                                <form method="POST" action="{{ route('admin.finance.refunds.selesai', $r->id) }}">
                                                    @csrf
                                                    <button type="submit" class="text-[11px] font-bold text-emerald-600 hover:text-emerald-700">
                                                        Tandai Selesai
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-[11px] text-gray-300">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-gray-50/60">
                                <tr class="text-sm font-bold">
                                    <td colspan="3" class="py-3 px-5 text-gray-600 text-xs uppercase">Total {{ $refunds->count() }} refund</td>
                                    <td class="py-3 px-5 text-right text-amber-600 whitespace-nowrap">
                                        Rp {{ number_format($refunds->sum('amount'), 0, ',', '.') }}
                                    </td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
