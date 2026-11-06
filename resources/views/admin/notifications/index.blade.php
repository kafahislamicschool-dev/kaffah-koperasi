<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3 w-full">
            <div>
                <h2 class="font-bold text-xl text-gray-800 leading-tight">Notifikasi</h2>
                <p class="text-xs text-gray-500 mt-0.5">Aktivitas driver dan kejadian yang perlu ditindaklanjuti.</p>
            </div>
            @if($unreadCount > 0)
                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-xs font-bold bg-[#138ecb] hover:bg-[#107dac] text-white px-4 py-2 rounded-lg transition-colors shadow-sm">
                        Tandai Semua Dibaca ({{ $unreadCount }})
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto">
        @if($notifications->count() > 0)
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden divide-y divide-gray-100">
                @foreach($notifications as $notification)
                    @php $data = $notification->data; $isUnread = is_null($notification->read_at); @endphp
                    <a href="{{ route('admin.notifications.read', $notification->id) }}"
                       class="flex items-start gap-4 p-4 sm:p-5 hover:bg-gray-50/70 transition-colors {{ $isUnread ? 'bg-blue-50/40' : '' }}">
                        <div class="flex-shrink-0 w-9 h-9 rounded-full flex items-center justify-center {{ $isUnread ? 'bg-blue-100 text-blue-600' : 'bg-gray-100 text-gray-400' }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm {{ $isUnread ? 'font-bold text-gray-900' : 'font-medium text-gray-700' }}">
                                {{ $data['message'] ?? 'Notifikasi' }}
                            </p>
                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                <span class="text-xs text-gray-400">{{ $notification->created_at->diffForHumans() }}</span>
                                @if(!empty($data['leg']))
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-gray-100 text-gray-600">{{ $data['leg'] }}</span>
                                @endif
                            </div>
                        </div>
                        @if($isUnread)
                            <span class="flex-shrink-0 w-2 h-2 rounded-full bg-blue-500 mt-2" title="Belum dibaca"></span>
                        @endif
                    </a>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $notifications->links() }}
            </div>
        @else
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                <svg class="w-14 h-14 text-gray-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                <p class="text-sm font-semibold text-gray-700">Belum ada notifikasi</p>
                <p class="text-xs text-gray-500 mt-1">Notifikasi muncul saat driver menandai perjalanan selesai.</p>
            </div>
        @endif
    </div>
</x-app-layout>
