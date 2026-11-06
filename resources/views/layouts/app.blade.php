<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Koperasi Kaffah') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- SweetAlert2 CDN -->
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900 bg-gray-50">
        
        <div class="flex flex-col md:flex-row min-h-screen">
            <!-- Sidebar Navigation -->
            @include('layouts.navigation')

            <!-- Main Content Area -->
            <div class="flex-1 md:ml-64 flex flex-col min-h-screen min-w-0 overflow-hidden bg-gray-50">
                
                @isset($header)
                    <header class="bg-white border-b border-gray-200 shadow-sm sticky top-0 z-0">
                        <div class="px-4 sm:px-6 py-3 sm:py-4 flex flex-wrap items-center justify-between gap-2">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <!-- Padding menyesuaikan layar: lebih rapat di mobile agar tabel lebar tetap terbaca -->
                <main class="flex-1 p-3 sm:p-4 lg:p-6 overflow-y-auto min-w-0">
                    {{ $slot }}
                </main>
                
            </div>
        </div>
    </body>
</html>