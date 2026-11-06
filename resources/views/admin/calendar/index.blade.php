<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Master Kalender Akademik
        </h2>
    </x-slot>

    @php
        // Format data holidays dari database untuk dikonsumsi Alpine.js
        $holidayEvents = $holidays->map(function($h) {
            return [
                'id' => $h->id,
                'date' => $h->tanggal->format('Y-m-d'),
                'title' => $h->keterangan
            ];
        })->values()->toJson();
    @endphp

    <div x-data="calendarApp({{ $holidayEvents }})" class="h-full w-full pb-10">
        
        <!-- Notifikasi SweetAlert -->
        @if (session('success'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'success', title: 'Berhasil!', text: "{{ session('success') }}",
                        showConfirmButton: false, timer: 2500, customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        {{-- Peringatan: libur tersimpan tapi 0 jadwal terdampak. Bukan error,
             tapi juga bukan "berhasil" — admin harus tahu alasannya. --}}
        @if (session('warning'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'warning', title: 'Tersimpan, tapi...',
                        html: @json(session('warning')),
                        customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        @if ($errors->any())
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire({
                        icon: 'error', title: 'Gagal Menyimpan',
                        html: @json(implode('\n', $errors->all())),
                        customClass: { popup: 'rounded-xl' }
                    });
                });
            </script>
        @endif

        <div class="mb-6 bg-rose-50 border border-rose-200 rounded-xl p-4 flex items-start gap-4">
            <div class="p-2 bg-rose-100 rounded-lg text-rose-600">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </div>
            <div>
                <h4 class="font-bold text-rose-900">Pentingnya Kalender Akademik</h4>
                <p class="text-sm text-rose-700 mt-1">
                    Pastikan Anda mencatat semua <strong>Hari Libur Nasional atau Libur Semester</strong> di sini. Sistem akan otomatis melewati tanggal ini saat membuat jadwal tugas untuk <strong>Vendor Katering</strong> (Senin&ndash;Kamis) maupun <strong>Armada Jemputan</strong> (Senin&ndash;Jumat), serta menandai jadwal yang sudah terlanjur dibuat agar tidak ikut ditagihkan.
                </p>
            </div>
        </div>

        <!-- Grid Layout Kalender (2 Kolom di Layar Lebar) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- KOLOM KIRI: KALENDER INTERAKTIF -->
            <div class="lg:col-span-2 bg-white shadow-sm rounded-xl border border-gray-100 p-6 sm:p-8">
                
                <!-- Kalender Header -->
                <div class="flex justify-between items-center mb-8">
                    <h3 class="text-xl font-bold text-gray-800 capitalize" x-text="monthNames[currMonth] + ' ' + currYear"></h3>
                    <div class="flex gap-2">
                        <button @click="prevMonth()" class="p-2 rounded-full hover:bg-gray-100 transition-colors text-gray-600">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                        </button>
                        <button @click="nextMonth()" class="p-2 rounded-full hover:bg-gray-100 transition-colors text-gray-600">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                        </button>
                    </div>
                </div>

                <!-- Hari (Sen - Min) -->
                <div class="grid grid-cols-7 gap-1 sm:gap-2 mb-4 text-center text-[10px] sm:text-sm font-semibold text-gray-400">
                    <template x-for="(day, index) in days">
                        <!-- Jika index == 6 (Min/Minggu), jadikan teks merah -->
                        <div x-text="day" :class="{'text-rose-500 font-bold': index === 6}"></div>
                    </template>
                </div>

                <!-- Tanggal Grid -->
                <div class="grid grid-cols-7 gap-1 sm:gap-2 text-center">
                    <!-- Blank Days -->
                    <template x-for="blank in blankDays">
                        <div class="w-8 h-8 sm:w-10 sm:h-10 mx-auto text-transparent">0</div>
                    </template>
                    
                    <!-- Real Days -->
                    <template x-for="date in daysInMonth">
                        <div class="flex justify-center">
                            <div @click="selectDate(date)"
                                 class="relative flex flex-col items-center justify-center w-8 h-8 sm:w-10 sm:h-10 rounded-full cursor-pointer transition-all duration-200"
                                 :class="{
                                     'bg-[#138ecb] text-white shadow-md font-bold': selectedDate === getDateString(date),
                                     'text-[#138ecb] font-bold bg-blue-50': isToday(date) && selectedDate !== getDateString(date),
                                     'text-rose-500 font-bold hover:bg-rose-50': isSunday(date) && selectedDate !== getDateString(date) && !isToday(date),
                                     'text-gray-700 hover:bg-gray-100': !isSunday(date) && selectedDate !== getDateString(date) && !isToday(date)
                                 }">
                                 
                                <span x-text="date" class="text-sm"></span>
                                
                                <!-- Dot Indicator untuk Hari Libur -->
                                <template x-if="hasEvent(date)">
                                    <div class="absolute bottom-1 w-1 h-1 rounded-full"
                                         :class="selectedDate === getDateString(date) ? 'bg-white' : 'bg-rose-500'"></div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

            </div>

            <!-- KOLOM KANAN: LIST LIBUR & TOMBOL TAMBAH -->
            <div class="lg:col-span-1 bg-white shadow-sm rounded-xl border border-gray-100 flex flex-col h-[500px]">
                
                <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                    <div>
                        <h3 class="font-bold text-gray-800 text-lg">Jadwal Libur</h3>
                        <p class="text-xs text-gray-500" x-text="monthNames[currMonth] + ' ' + currYear"></p>
                    </div>
                    <button @click="isModalCreateOpen = true" title="Tambah Libur" class="p-2 bg-[#138ecb] text-white rounded-lg hover:bg-[#107dac] transition-colors shadow-sm">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                    </button>
                </div>

                <div class="p-6 flex-1 overflow-y-auto bg-gray-50/50">
                    <template x-if="getEventsForMonth().length === 0">
                        <div class="flex flex-col items-center justify-center h-full text-gray-400">
                            <svg class="w-12 h-12 mb-2 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            <p class="text-sm font-medium">Tidak ada hari libur bulan ini</p>
                        </div>
                    </template>

                    <div class="space-y-4">
                        <template x-for="event in getEventsForMonth()" :key="event.id">
                            <div class="bg-white p-4 rounded-xl shadow-sm border border-rose-100 relative group">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <p class="text-xs font-bold text-rose-500 mb-1" x-text="formatDisplayDate(event.date)"></p>
                                        <h4 class="font-bold text-gray-800 text-sm" x-text="event.title"></h4>
                                    </div>
                                    <!-- Tombol Hapus Event -->
                                    <form :id="'delete-form-' + event.id" :action="'/admin/calendar/' + event.id" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" @click="confirmDelete(event.id)" class="text-gray-400 hover:text-red-500 bg-gray-50 hover:bg-red-50 p-1.5 rounded-md transition-colors opacity-0 group-hover:opacity-100">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

        </div>

        <!-- MODAL CREATE -->
        <div x-show="isModalCreateOpen" style="display: none;" 
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
             class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4 text-left">
            
            <div @click.away="isModalCreateOpen = false" class="bg-white w-full max-w-md rounded-xl shadow-2xl overflow-hidden cursor-default max-h-[95vh] flex flex-col">
                <div class="px-4 py-4 sm:px-6 sm:py-5 border-b border-gray-100 flex justify-between items-center flex-shrink-0">
                    <h3 class="text-lg font-bold text-gray-800">Set Hari Libur Baru</h3>
                    <button @click="isModalCreateOpen = false" class="text-gray-400 hover:text-gray-600 bg-gray-50 rounded-lg p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                
                <form action="{{ route('admin.calendar.store') }}" method="POST" class="flex-1 min-h-0 flex flex-col">
                    @csrf
                    <div class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Libur</label>
                            <input type="date" name="tanggal" x-model="selectedDate" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Keterangan Libur</label>
                            <input type="text" name="keterangan" required class="w-full rounded-lg border-gray-300 shadow-sm focus:border-[#138ecb] focus:ring focus:ring-[#138ecb]/20" placeholder="Contoh: Libur Cuti Bersama Idul Fitri">
                        </div>

                        <div class="flex items-start gap-3 rounded-lg bg-amber-50 border border-amber-200 p-3" x-show="isToday(selectedDate)" x-cloak>
                            <input type="checkbox" name="allow_today" value="1" id="allowToday"
                                   class="mt-0.5 h-4 w-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500/30">
                            <label for="allowToday" class="text-xs text-amber-800">
                                <strong>Override hari ini.</strong> Centang hanya jika operasi hari ini memang dibatalkan mendadak.
                                Jadwal yang sudah <em>selesai</em> tetap aman; yang masih <em>pending</em> akan ditandai libur dan tidak ditagihkan.
                            </label>
                        </div>
                    </div>
                    
                    <div class="px-4 py-3 sm:px-6 sm:py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-3 flex-shrink-0">
                        <button type="button" @click="isModalCreateOpen = false" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50">Batal</button>
                        <button type="submit" class="px-5 py-2.5 bg-[#138ecb] hover:bg-[#107dac] text-white rounded-lg font-semibold">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Script Alpine.js Kalender & SweetAlert -->
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('calendarApp', (events) => ({
                currMonth: new Date().getMonth(),
                currYear: new Date().getFullYear(),
                daysInMonth: [],
                blankDays: [],
                monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                days: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
                events: events,
                selectedDate: '',
                isModalCreateOpen: false,

                init() {
                    this.selectedDate = this.formatDate(new Date());
                    this.calculateDays();
                },

                calculateDays() {
                    let daysInMonth = new Date(this.currYear, this.currMonth + 1, 0).getDate();
                    let dayOfWeek = new Date(this.currYear, this.currMonth, 1).getDay();
                    let blankdaysArray = [];
                    // Adaptasi hari Senin sebagai hari pertama (0)
                    let shift = dayOfWeek === 0 ? 6 : dayOfWeek - 1; 
                    
                    for (let i = 1; i <= shift; i++) {
                        blankdaysArray.push(i);
                    }
                    
                    let daysArray = [];
                    for (let i = 1; i <= daysInMonth; i++) {
                        daysArray.push(i);
                    }
                    
                    this.blankDays = blankdaysArray;
                    this.daysInMonth = daysArray;
                },

                nextMonth() {
                    if (this.currMonth === 11) {
                        this.currMonth = 0;
                        this.currYear++;
                    } else {
                        this.currMonth++;
                    }
                    this.calculateDays();
                },

                prevMonth() {
                    if (this.currMonth === 0) {
                        this.currMonth = 11;
                        this.currYear--;
                    } else {
                        this.currMonth--;
                    }
                    this.calculateDays();
                },

                formatDate(d) {
                    let month = '' + (d.getMonth() + 1);
                    let day = '' + d.getDate();
                    let year = d.getFullYear();
                    if (month.length < 2) month = '0' + month;
                    if (day.length < 2) day = '0' + day;
                    return [year, month, day].join('-');
                },

                getDateString(date) {
                    let d = new Date(this.currYear, this.currMonth, date);
                    return this.formatDate(d);
                },

                isToday(date) {
                    return this.getDateString(date) === this.formatDate(new Date());
                },
                
                // Fungsi untuk mengecek apakah suatu tanggal adalah hari Minggu
                isSunday(date) {
                    let d = new Date(this.currYear, this.currMonth, date);
                    return d.getDay() === 0;
                },

                hasEvent(date) {
                    let dateString = this.getDateString(date);
                    return this.events.find(e => e.date === dateString);
                },

                getEventsForMonth() {
                    let prefix = this.currYear + '-' + (this.currMonth + 1).toString().padStart(2, '0');
                    return this.events.filter(e => e.date.startsWith(prefix));
                },

                selectDate(date) {
                    this.selectedDate = this.getDateString(date);
                },
                
                formatDisplayDate(dateStr) {
                    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                    return new Date(dateStr).toLocaleDateString('id-ID', options);
                }
            }));
        });

        function confirmDelete(id) {
            Swal.fire({
                title: 'Hapus Hari Libur?', icon: 'warning', showCancelButton: true,
                confirmButtonColor: '#ef4444', cancelButtonColor: '#9ca3af',
                confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal',
                reverseButtons: true, customClass: { popup: 'rounded-xl' }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            })
        }
    </script>
</x-app-layout>