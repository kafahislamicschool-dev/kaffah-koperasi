<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Master Data Siswa
        </h2>
    </x-slot>

    <div class="h-full w-full pb-10">
        
        <!-- Banner Informasi Sinkronisasi -->
        <div class="mb-6 bg-blue-50 border border-blue-200 rounded-xl p-4 flex items-start gap-4">
            <div class="p-2 bg-blue-100 rounded-lg text-[#138ecb]">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
            <div>
                <h4 class="font-bold text-blue-900">Sinkronisasi Otomatis Aktif</h4>
                <p class="text-sm text-blue-700 mt-1">
                    Data siswa ditarik secara <strong>real-time (Read-Only)</strong> dari Sistem Kantin Utama. Penambahan, pengubahan, atau penghapusan data siswa hanya dapat dilakukan melalui Administrator Kantin demi menjaga konsistensi data.
                </p>
            </div>
        </div>

        <div class="bg-white shadow-sm rounded-xl border border-gray-100 overflow-hidden">
            <div class="p-6 sm:p-8">
                
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                    <div>
                        <h3 class="text-xl font-bold text-gray-800">Direktori Siswa</h3>
                        <p class="text-sm text-gray-500 mt-1">Acuan data untuk layanan Katering dan Jemputan.</p>
                    </div>
                    
                    <!-- Form Pencarian -->
                    <form action="{{ route('students.index') }}" method="GET" class="w-full sm:w-auto relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari NIS atau Nama..." class="w-full sm:w-64 pl-10 pr-4 py-2.5 rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20 transition-all">
                        <svg class="w-5 h-5 text-gray-400 absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </form>
                </div>

                <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <table class="min-w-full divide-y divide-gray-200 bg-white">
                        <thead class="bg-gray-50/50">
                            <tr>
                                <th scope="col" class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">NIS</th>
                                <th scope="col" class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Nama Lengkap Siswa</th>
                                <th scope="col" class="py-3 px-3 sm:py-4 sm:px-6 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Kelas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <!-- Contoh statis sementara sebelum connect ke DB Kantin -->
                            @forelse ($students ?? [] as $student)
                                <tr class="hover:bg-blue-50/30 transition-colors">
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 text-sm font-bold text-gray-900">{{ $student->nis }}</td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6 text-sm font-medium text-gray-800">{{ $student->name }}</td>
                                    <td class="py-3 px-3 sm:py-4 sm:px-6">
                                        <span class="inline-flex items-center bg-gray-100 text-gray-700 text-xs font-bold px-3 py-1 rounded-full border border-gray-200">
                                            {{ $student->class_name }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-12 text-center">
                                        <div class="flex flex-col items-center justify-center text-gray-400">
                                            <svg class="w-12 h-12 mb-3 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                            </svg>
                                            <p class="text-base font-medium text-gray-500">Menunggu Koneksi Database Kantin</p>
                                            <p class="text-sm mt-1">Data akan otomatis muncul saat Koperasi di-deploy dan terhubung.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Links -->
                @if(isset($students) && $students->hasPages())
                    <div class="mt-4">
                        {{ $students->links() }}
                    </div>
                @endif

            </div>
        </div>
    </div>
</x-app-layout>