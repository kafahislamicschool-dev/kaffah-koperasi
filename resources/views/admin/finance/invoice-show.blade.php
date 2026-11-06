<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Tagihan {{ $invoice->invoice_number }}
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.finance.invoices.print', $invoice->id) }}"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3 py-2.5 min-h-[44px] rounded-lg transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak untuk Orang Tua
                </a>
                <a href="{{ route('admin.finance.invoices', ['periode' => $invoice->periode]) }}"
                   class="text-xs font-bold text-gray-500 hover:text-gray-700">&larr; Kembali</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                    </ul>
                </div>
            @endif

            {{-- Identitas tagihan --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Siswa</p>
                        <p class="font-bold text-gray-800 mt-1">{{ $invoice->student_name }}</p>
                        <p class="text-xs text-gray-500">{{ $invoice->class_name ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Periode</p>
                        <p class="font-bold text-gray-800 mt-1">{{ $invoice->periode }}</p>
                        <p class="text-xs text-gray-500">Jatuh tempo {{ $invoice->due_date?->format('d M Y') ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Status</p>
                        @php
                            // Label status memakai bahasa Indonesia, bukan nilai enum
                            // mentah. "posted/partial/paid" itu istilah database, dan
                            // admin yang membacanya tidak perlu tahu istilah itu.
                            $badge = match($invoice->status) {
                                'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'partial' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default => 'bg-blue-50 text-blue-700 border-blue-200',
                            };
                            $labelStatus = match($invoice->status) {
                                'paid' => 'Lunas',
                                'partial' => 'Dibayar Sebagian',
                                'posted' => 'Belum Dibayar',
                                default => ucfirst($invoice->status),
                            };
                        @endphp
                        <span class="inline-flex mt-1 px-2 py-0.5 rounded text-[11px] font-bold border {{ $badge }}">
                            {{ $labelStatus }}
                        </span>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Sisa Tagihan</p>
                        <p class="font-extrabold text-amber-600 mt-1">Rp {{ number_format($invoice->outstanding(), 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>

            {{-- Rincian item --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Rincian Tagihan</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Harga jual dan biaya vendor dibekukan saat invoice diterbitkan.</p>
                </div>
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50/60">
                        <tr>
                            <th class="py-2.5 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Program</th>
                            <th class="py-2.5 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Keterangan</th>
                            <th class="py-2.5 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Qty</th>
                            <th class="py-2.5 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Harga Jual</th>
                            <th class="py-2.5 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Subtotal</th>
                            <th class="py-2.5 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Biaya</th>
                            <th class="py-2.5 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Margin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        @foreach ($invoice->items as $it)
                            <tr>
                                <td class="py-3 px-5">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold
                                        {{ $it->program === 'katering' ? 'bg-blue-50 text-blue-700 border border-blue-100' : 'bg-purple-50 text-purple-700 border border-purple-100' }}">
                                        {{ ucfirst($it->program) }}
                                    </span>
                                </td>
                                <td class="py-3 px-5 text-gray-600 text-xs">{{ $it->keterangan }}</td>
                                <td class="py-3 px-5 text-right text-gray-700">{{ number_format($it->qty, 0, ',', '.') }}</td>
                                <td class="py-3 px-5 text-right text-gray-700 whitespace-nowrap">Rp {{ number_format($it->unit_price, 0, ',', '.') }}</td>
                                <td class="py-3 px-5 text-right font-semibold text-gray-800 whitespace-nowrap">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</td>
                                <td class="py-3 px-5 text-right text-red-600 whitespace-nowrap">Rp {{ number_format($it->cost_total, 0, ',', '.') }}</td>
                                <td class="py-3 px-5 text-right font-bold text-emerald-600 whitespace-nowrap">Rp {{ number_format($it->margin(), 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50/60 font-bold text-sm">
                        <tr>
                            <td colspan="4" class="py-3 px-5 text-right text-gray-600 text-xs uppercase">Total</td>
                            <td class="py-3 px-5 text-right text-gray-800 whitespace-nowrap">Rp {{ number_format($invoice->total, 0, ',', '.') }}</td>
                            <td class="py-3 px-5 text-right text-red-600 whitespace-nowrap">Rp {{ number_format($invoice->total_cost, 0, ',', '.') }}</td>
                            <td class="py-3 px-5 text-right text-emerald-600 whitespace-nowrap">Rp {{ number_format($invoice->margin(), 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Absensi tercatat: dasar refund --}}
            @if ($absences->isNotEmpty() || $refunds->isNotEmpty())
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-5">
                    <h3 class="font-bold text-amber-900 text-sm mb-2">Absensi &amp; Refund</h3>
                    @if ($absences->isNotEmpty())
                        <p class="text-xs text-amber-800 mb-1">
                            Tercatat {{ $absences->count() }} hari tidak masuk:
                            {{ $absences->map(fn($a) => $a->tanggal->format('d M').' ('.$a->program.')')->join(', ') }}
                        </p>
                    @endif
                    @if ($refunds->isNotEmpty())
                        <p class="text-xs text-amber-900 font-semibold">
                            Refund dihitung: Rp {{ number_format($refunds->sum('amount'), 0, ',', '.') }}
                            — dikembalikan manual oleh sekolah, bukan dipotong otomatis.
                        </p>
                    @else
                        <p class="text-xs text-amber-700">Refund belum dihitung untuk periode ini.</p>
                    @endif
                </div>
            @endif

            {{-- Riwayat pembayaran --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100">
                    <h3 class="font-bold text-gray-800">Riwayat Pembayaran</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Boleh dicicil. Status invoice mengikuti total yang benar-benar masuk.</p>
                </div>

                @if ($invoice->payments->isEmpty())
                    <div class="p-8 text-center">
                        <p class="text-sm text-gray-500">Belum ada pembayaran tercatat.</p>
                    </div>
                @else
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50/60">
                            <tr>
                                <th class="py-2.5 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Tanggal</th>
                                <th class="py-2.5 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Metode</th>
                                <th class="py-2.5 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Referensi</th>
                                <th class="py-2.5 px-5 text-left text-[10px] font-bold text-gray-400 uppercase">Dicatat oleh</th>
                                <th class="py-2.5 px-5 text-right text-[10px] font-bold text-gray-400 uppercase">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            @foreach ($invoice->payments as $p)
                                <tr>
                                    <td class="py-2.5 px-5 text-gray-600 text-xs whitespace-nowrap">{{ $p->paid_at->format('d M Y H:i') }}</td>
                                    <td class="py-2.5 px-5 text-gray-700 text-xs">{{ ucfirst($p->method) }}</td>
                                    <td class="py-2.5 px-5 text-gray-500 text-xs">{{ $p->reference ?: '—' }}</td>
                                    <td class="py-2.5 px-5 text-gray-500 text-xs">{{ $p->recorder->name ?? '—' }}</td>
                                    <td class="py-2.5 px-5 text-right font-semibold text-emerald-600 whitespace-nowrap">
                                        Rp {{ number_format($p->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                @if ($invoice->outstanding() > 0)
                    <div class="p-5 border-t border-gray-100 bg-gray-50/40">
                        <h4 class="font-bold text-gray-700 text-sm mb-3">Catat Pembayaran</h4>
                        <form method="POST" action="{{ route('admin.finance.invoices.pay', $invoice->id) }}"
                              class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                            @csrf
                            <div>
                                <label class="block text-[11px] font-bold text-gray-600 mb-1">Nominal</label>
                                <input type="number" name="amount" required min="1" step="1"
                                       value="{{ (int) $invoice->outstanding() }}"
                                       class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-600 mb-1">Tanggal</label>
                                <input type="date" name="paid_at" required value="{{ now('Asia/Jakarta')->toDateString() }}"
                                       class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-600 mb-1">Metode</label>
                                <select name="method" class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                                    <option value="transfer">Transfer</option>
                                    <option value="tunai">Tunai</option>
                                    <option value="wallet">Dompet Digital</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-600 mb-1">Referensi <span class="font-normal text-gray-400">(ops.)</span></label>
                                <input type="text" name="reference" maxlength="100"
                                       class="w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500/20">
                            </div>
                            <div>
                                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm py-2.5 min-h-[44px] rounded-lg transition-colors">
                                    Simpan
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
