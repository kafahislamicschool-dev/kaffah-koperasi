<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Pengaturan Harga Jual
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <x-step-guide :steps="[
            'Tentukan harga jual per program',
            'Pilih mulai tanggal berlaku',
            'Simpan',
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

            {{-- Ringkasan: harga jual vs harga vendor vs margin --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @php
                    $kartu = [
                        'katering' => ['label' => 'Katering', 'hari' => $hariKatering, 'satuan' => 'porsi'],
                        'armada'   => ['label' => 'Armada Jemputan', 'hari' => $hariArmada, 'satuan' => 'leg'],
                    ];
                @endphp

                @foreach ($kartu as $key => $info)
                    @php
                        $jual = $acuan[$key] ? (float) $acuan[$key]->harga_jual : null;
                        $vnd  = $vendor[$key];
                        $margin = $jual !== null ? $jual - $vnd : null;
                    @endphp
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                        <div class="flex items-start justify-between mb-3">
                            <div>
                                <h3 class="font-bold text-gray-800">{{ $info['label'] }}</h3>
                                <p class="text-xs text-gray-500">
                                    {{ $info['hari'] }} hari efektif pada {{ $periode }}
                                </p>
                            </div>
                            @if ($jual === null)
                                <span class="text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 px-2 py-1 rounded">
                                    Harga belum diatur
                                </span>
                            @else
                                <span class="text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-1 rounded">
                                    Berlaku
                                </span>
                            @endif
                        </div>

                        <dl class="space-y-1.5 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Harga vendor (kontrak)</dt>
                                <dd class="font-semibold text-gray-800">Rp {{ number_format($vnd, 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Harga jual ke ortu</dt>
                                <dd class="font-semibold {{ $jual === null ? 'text-gray-400' : 'text-emerald-700' }}">
                                    {{ $jual === null ? 'belum diatur' : 'Rp '.number_format($jual, 0, ',', '.') }}
                                </dd>
                            </div>
                            <div class="flex justify-between border-t border-gray-100 pt-1.5">
                                <dt class="text-gray-500">Margin / {{ $info['satuan'] }}</dt>
                                <dd class="font-extrabold {{ $margin === null ? 'text-gray-400' : ($margin < 0 ? 'text-red-600' : 'text-emerald-600') }}">
                                    {{ $margin === null ? '—' : 'Rp '.number_format($margin, 0, ',', '.') }}
                                </dd>
                            </div>
                            @if ($margin !== null)
                                <div class="flex justify-between">
                                    <dt class="text-gray-500">Margin sebulan (est.)</dt>
                                    <dd class="font-bold text-gray-700">
                                        Rp {{ number_format($margin * $info['hari'] * ($key === 'armada' ? 2 : 20), 0, ',', '.') }}
                                    </dd>
                                </div>
                            @endif
                        </dl>

                        @if ($margin !== null && $margin < 0)
                            <p class="mt-3 text-[11px] bg-red-50 border border-red-200 text-red-700 rounded p-2 leading-relaxed">
                                Harga jual lebih rendah dari biaya vendor. Sekolah akan menombok setiap penagihan —
                                periksa lagi sebelum menerbitkan invoice.
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Form tambah harga --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-800 mb-1">Tambah Harga Jual</h3>
                <p class="text-xs text-gray-500 mb-4">
                    Harga berlaku mulai tanggal yang dipilih. Invoice yang sudah terbit tidak berubah.
                </p>

                <form method="POST" action="{{ route('admin.finance.prices.store') }}"
                      class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Program</label>
                        <select name="program" required class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                            <option value="katering" {{ old('program') === 'katering' ? 'selected' : '' }}>Katering</option>
                            <option value="armada" {{ old('program') === 'armada' ? 'selected' : '' }}>Armada</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Harga Jual (Rp)</label>
                        <input type="number" name="harga_jual" required min="0" step="500"
                               value="{{ old('harga_jual') }}" placeholder="35000"
                               class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Berlaku Dari</label>
                        <input type="date" name="berlaku_dari" required
                               value="{{ old('berlaku_dari', $periode.'-01') }}"
                               class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Berlaku Sampai <span class="font-normal text-gray-400">(opsional)</span></label>
                        <input type="date" name="berlaku_sampai" value="{{ old('berlaku_sampai') }}"
                               class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                    </div>

                    <div>
                        <button type="submit"
                                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm py-3 min-h-[44px] rounded-lg transition-colors">
                            Simpan Harga
                        </button>
                    </div>

                    <div class="md:col-span-5">
                        <label class="block text-xs font-bold text-gray-600 mb-1">Catatan <span class="font-normal text-gray-400">(opsional)</span></label>
                        <input type="text" name="catatan" maxlength="255" value="{{ old('catatan') }}"
                               placeholder="Contoh: kenaikan harga vendor semester 2"
                               class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                    </div>
                </form>
            </div>

            {{-- Riwayat harga --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Riwayat Harga</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Harga terbaru yang berlaku dipakai saat menerbitkan invoice.</p>
                </div>

                @if ($prices->isEmpty())
                    <div class="p-10 text-center">
                        <p class="text-sm font-semibold text-gray-700">Belum ada harga jual</p>
                        <p class="text-xs text-gray-500 mt-1">Tambahkan harga di atas sebelum menerbitkan invoice.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-gray-50/60">
                                <tr>
                                    <th class="py-3 px-6 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Program</th>
                                    <th class="py-3 px-6 text-right text-[10px] font-bold text-gray-400 uppercase tracking-wider">Harga Jual</th>
                                    <th class="py-3 px-6 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Berlaku</th>
                                    <th class="py-3 px-6 text-left text-[10px] font-bold text-gray-400 uppercase tracking-wider">Catatan</th>
                                    <th class="py-3 px-6 text-center text-[10px] font-bold text-gray-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                @foreach ($prices as $p)
                                    <tr class="hover:bg-gray-50/50">
                                        <td class="py-3 px-6">
                                            <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-bold
                                                {{ $p->program === 'katering' ? 'bg-blue-50 text-blue-700 border border-blue-100' : 'bg-purple-50 text-purple-700 border border-purple-100' }}">
                                                {{ ucfirst($p->program) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-6 text-right font-extrabold text-emerald-600 whitespace-nowrap">
                                            Rp {{ number_format($p->harga_jual, 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-6 text-gray-600 text-xs whitespace-nowrap">
                                            {{ $p->berlaku_dari->format('d M Y') }}
                                            <span class="text-gray-400">–</span>
                                            {{ $p->berlaku_sampai ? $p->berlaku_sampai->format('d M Y') : 'seterusnya' }}
                                        </td>
                                        <td class="py-3 px-6 text-gray-500 text-xs">{{ $p->catatan ?: '—' }}</td>
                                        <td class="py-3 px-6 text-center">
                                            <form method="POST" action="{{ route('admin.finance.prices.destroy', $p->id) }}"
                                                  onsubmit="return confirm('Hapus harga ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-[11px] font-bold text-red-600 hover:text-red-700">Hapus</button>
                                            </form>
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
