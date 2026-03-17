<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'AstroRestro') }} - Modern Dining</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-base-100 text-base-content min-h-screen">
        <div class="flex flex-col min-h-screen">
            <!-- Simple Public Navbar -->
            <div class="navbar bg-base-100 border-b border-base-300 px-4 sm:px-12 sticky top-0 z-50 shadow-sm">
                <div class="flex-1">
                    <a href="/" class="text-2xl font-black text-primary tracking-tight italic">AstroRestro</a>
                </div>
                <div class="flex-none gap-4">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="btn btn-ghost btn-sm font-bold">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-ghost btn-sm font-bold">Staff Login</a>
                    @endauth
                </div>
            </div>

            <!-- Page Content -->
            <main class="flex-grow">
                {{ $slot }}
            </main>

            <!-- Footer -->
            <footer class="footer footer-center p-10 bg-base-200 text-base-content border-t border-base-300">
                <aside>
                    <p class="font-bold">AstroRestro Enterprise <br/>The future of restaurant management</p> 
                    <p>Copyright © {{ date('Y') }} - All rights reserved</p>
                </aside>
            </footer>
        </div>

        <!-- Notification Toast -->
        <div x-data="{ show: false, message: '', type: 'info' }"
             x-on:notify.window="show = true; message = $event.detail[0].message; type = $event.detail[0].type; setTimeout(() => show = false, 3000)"
             class="toast toast-top toast-end z-[100]">
            <div x-show="show" 
                 x-transition
                 class="alert shadow-lg"
                 :class="{ 'alert-success': type === 'success', 'alert-error': type === 'error', 'alert-info': type === 'info' }">
                <span x-text="message"></span>
            </div>
        </div>
    </body>
</html>
