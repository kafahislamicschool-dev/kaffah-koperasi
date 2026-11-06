<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Pendaftaran Program Siswa
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <x-step-guide :steps="[
            'Daftarkan siswa ke program',
            'Tentukan tanggal mulai',
            'Hentikan bila siswa berhenti',
            ]" />

            @if (session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm">
                    <span class="font-bold block mb-1">Tidak tersimpan:</span>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                    </ul>
                </div>
            @endif

            {{-- Penjelasan singkat: kenapa halaman ini perlu --}}
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                <p class="text-xs text-blue-900 leading-relaxed">
                    <span class="font-bold">Kenapa harus didaftarkan manual?</span>
                    Kontrak katering hanya menyimpan <span class="font-mono bg-white/60 px-1 rounded">porsi_dasar</span> berupa angka,
                    tanpa menyebut siswa mana. Selama siswa tidak didaftarkan di sini, tagihan per anak dan refund tidak bisa dihitung.
                </p>
            </div>

            {{-- Saran otomatis dari kontrak armada --}}
            @if ($armadaSiap->isNotEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-gray-800 text-sm">Siap diimpor dari kontrak armada</h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                {{ $armadaSiap->count() }} kontrak sudah punya data siswa, tinggal didaftarkan.
                            </p>
                            <p class="text-[11px] text-gray-400 mt-1">
                                {{ $armadaSiap->map(fn($c) => ($c->student->nama_lengkap ?? 'Siswa #'.$c->student_id))->join(', ') }}
                            </p>
                        </div>
                        <form method="POST" action="{{ route('admin.finance.programs.import-armada') }}">
                            @csrf
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-3 min-h-[44px] rounded-lg whitespace-nowrap transition-colors">
                                Daftarkan Otomatis
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            {{-- Form pendaftaran --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-800 mb-1">Daftarkan Siswa ke Program</h3>
                <p class="text-xs text-gray-500 mb-4">Satu siswa hanya boleh punya satu pendaftaran aktif per program.</p>

                <form method="POST" action="{{ route('admin.finance.programs.store') }}"
                      class="grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
                    @csrf

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-600 mb-1">Siswa</label>
                        <select name="student_id" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                            <option value="">— pilih siswa —</option>
                            @foreach ($siswa as $s)
                                <option value="{{ $s->id }}" {{ old('student_id') == $s->id ? 'selected' : '' }}>
                                    {{ $s->nama_lengkap }} ({{ $s->kelas }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Program</label>
                        <select name="program" id="program-select" required
                                class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                            <option value="katering" {{ old('program') === 'katering' ? 'selected' : '' }}>Katering</option>
                            <option value="armada" {{ old('program') === 'armada' ? 'selected' : '' }}>Armada</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Kontrak Katering</label>
                        <select name="catering_contract_id" class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                            <option value="">—</option>
                            @foreach ($cateringContracts as $c)
                                <option value="{{ $c->id }}" {{ old('catering_contract_id') == $c->id ? 'selected' : '' }}>
                                    #{{ $c->id }} {{ $c->judul_kontrak }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Kontrak Armada</label>
                        <select name="transport_contract_id" class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                            <option value="">—</option>
                            @foreach ($transportContracts as $t)
                                <option value="{{ $t->id }}" {{ old('transport_contract_id') == $t->id ? 'selected' : '' }}>
                                    #{{ $t->id }} {{ $t->student->nama_lengkap ?? 'Siswa #'.$t->student_id }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Aktif Dari</label>
                        <input type="date" name="aktif_dari" required
                               value="{{ old('aktif_dari', $periode.'-01') }}"
                               class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                    </div>

                    <div class="md:col-span-5">
                        <label class="block text-xs font-bold text-gray-600 mb-1">Catatan <span class="font-normal text-gray-400">(opsional)</span></label>
                        <input type="text" name="catatan" maxlength="255" value="{{ old('catatan') }}"
                               placeholder="Contoh: ikut mulai semester 2"
                               class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                    </div>

                    <div>
                        <button type="submit"
                                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm py-3 min-h-[44px] rounded-lg transition-colors">
                            Daftarkan
                        </button>
                    </div>
                </form>
            </div>

            {{-- Daftar program terdaftar --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Program Terdaftar</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Hanya yang berstatus aktif yang akan ditagih bulan depan.</p>
                </div>

                @if ($programs->isEmpty())
                    <div class="p-10 text-center">
                        <p class="text-sm font-semibold text-gray-700">Belum ada siswa terdaftar</p>
                        <p class="text-xs text-gray-500 mt-1">Tanpa pendaftaran, invoice tidak bisa diterbitkan.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/60">
                                <tr>
                                    <th class="py-3 px-6 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Siswa</th>
                                    <th class="py-3 px-6 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Program</th>
                                    <th class="py-3 px-6 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Kontrak</th>
                                    <th class="py-3 px-6 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Periode Aktif</th>
                                    <th class="py-3 px-6 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                                    <th class="py-3 px-6 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                @foreach ($programs as $p)
                                    <tr class="hover:bg-gray-50/50">
                                        <td class="py-3 px-6">
                                            <p class="font-semibold text-gray-800">{{ $p->student->nama_lengkap ?? 'Siswa #'.$p->student_id }}</p>
                                            <p class="text-[11px] text-gray-400">{{ $p->student->kelas ?? '—' }}</p>
                                        </td>
                                        <td class="py-3 px-6">
                                            <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-bold
                                                {{ $p->program === 'katering' ? 'bg-blue-50 text-blue-700 border border-blue-100' : 'bg-purple-50 text-purple-700 border border-purple-100' }}">
                                                {{ ucfirst($p->program) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-6 text-gray-600 text-xs">
                                            @if ($p->program === 'katering')
                                                {{ $p->cateringContract->judul_kontrak ?? '—' }}
                                            @else
                                                #{{ $p->transport_contract_id ?? '—' }}
                                            @endif
                                        </td>
                                        <td class="py-3 px-6 text-gray-600 text-xs whitespace-nowrap">
                                            {{ $p->aktif_dari?->format('d M Y') ?? '—' }}
                                            <span class="text-gray-400">–</span>
                                            {{ $p->aktif_sampai?->format('d M Y') ?? 'seterusnya' }}
                                        </td>
                                        <td class="py-3 px-6 text-center">
                                            <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold
                                                {{ $p->status === 'aktif' ? 'bg-emerald-50 text-emerald-700 border border-emerald-100' : 'bg-gray-100 text-gray-500 border border-gray-200' }}">
                                                {{ ucfirst($p->status) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-6 text-center">
                                            @if ($p->status === 'aktif')
                                                <form method="POST" action="{{ route('admin.finance.programs.stop', $p->id) }}"
                                                      class="flex items-center gap-2 justify-center"
                                                      onsubmit="return confirm('Hentikan program ini? Invoice bulan berikutnya tidak akan diterbitkan.')">
                                                    @csrf
                                                    <input type="date" name="aktif_sampai" required
                                                           value="{{ now('Asia/Jakarta')->toDateString() }}"
                                                           class="rounded border-gray-300 text-[11px] py-1 px-2 w-32">
                                                    <button type="submit" class="text-[11px] font-bold text-red-600 hover:text-red-700 whitespace-nowrap">Hentikan</button>
                                                </form>
                                            @else
                                                <span class="text-[11px] text-gray-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
