@props(['steps' => []])

{{--
    Panduan singkat di atas halaman.

    Kenapa ada: pengguna aplikasi ini bukan staf IT, tapi bagian keuangan
    sekolah. Mereka tidak perlu tahu urutan kerja sistem — jadi urutannya
    dituliskan langsung di layar, bukan di buku manual terpisah yang tidak
    pernah dibuka.

    Sengaja memakai nomor besar dan teks pendek. Kalau satu langkah butuh
    lebih dari satu baris untuk dijelaskan, langkah itu terlalu rumit.
--}}
@if (! empty($steps))
    <div class="bg-blue-50/70 border border-blue-100 rounded-xl p-4">
        <p class="text-[10px] font-bold text-blue-500 uppercase tracking-wider mb-2.5">Langkah Kerja</p>
        <ol class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
            @foreach ($steps as $i => $langkah)
                <li class="flex items-center gap-2">
                    <span class="w-6 h-6 shrink-0 rounded-full bg-blue-600 text-white text-[11px] font-bold flex items-center justify-center">{{ $i + 1 }}</span>
                    <span class="text-xs font-semibold text-blue-900">{{ $langkah }}</span>
                </li>
                @if (! $loop->last)
                    <li class="hidden sm:block text-blue-300" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </li>
                @endif
            @endforeach
        </ol>
    </div>
@endif
