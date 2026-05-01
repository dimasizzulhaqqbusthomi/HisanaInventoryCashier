<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 antialiased" x-data="{ sidebarOpen: false, userMenu: false }" x-cloak>
    
    <div class="flex h-screen overflow-hidden">
        
        <div class="fixed inset-0 z-50 flex lg:hidden" role="dialog" aria-modal="true" x-show="sidebarOpen">
            <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" 
                 x-show="sidebarOpen"
                 x-transition:enter="transition-opacity ease-linear duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-linear duration-300"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="sidebarOpen = false"></div>

            <div class="relative flex w-full max-w-xs flex-1 flex-col bg-white pt-5 pb-4 transition transform"
                 x-show="sidebarOpen"
                 x-transition:enter="transition ease-in-out duration-300"
                 x-transition:enter-start="-translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in-out duration-300"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="-translate-x-full">
                
                <div class="absolute top-0 right-0 -mr-12 pt-2">
                    <button type="button" class="ml-1 flex h-10 w-10 items-center justify-center rounded-full focus:outline-none focus:ring-2 focus:ring-inset focus:ring-white" @click="sidebarOpen = false">
                        <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="flex flex-shrink-0 items-center px-6">
                    <span class="text-xl font-bold tracking-tight text-red-600">HISANA TELANG</span>
                </div>
                <div class="mt-8 h-0 flex-1 overflow-y-auto">
                    <nav class="space-y-1 px-4">
                        @include('layouts.partials.nav-links')
                    </nav>
                </div>
            </div>
        </div>

        <aside class="hidden lg:flex lg:w-72 lg:flex-col lg:fixed lg:inset-y-0 bg-white border-r border-gray-200">
            <div class="flex flex-col flex-1 min-h-0">
                <div class="flex items-center h-16 flex-shrink-0 px-8">
                    <span class="text-xl font-bold tracking-tight text-red-600 uppercase">HISANA TELANG</span>
                </div>
                <div class="flex-1 flex flex-col overflow-y-auto pt-4 pb-4">
                    <nav class="flex-1 px-4 space-y-2">
                        @include('layouts.partials.nav-links')
                    </nav>
                </div>
            </div>
        </aside>

        <div class="flex flex-col flex-1 lg:pl-72">
            
            <header class="sticky top-0 z-40 flex h-16 flex-shrink-0 bg-white/80 backdrop-blur-md border-b border-gray-200 lg:px-8">
                <button type="button" class="border-r border-gray-200 px-4 text-gray-500 lg:hidden" @click="sidebarOpen = true">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                </button>

                <div class="flex flex-1 justify-between px-4 lg:px-0">
                    <div class="flex flex-1 items-center">
                        <h2 class="text-sm font-medium text-gray-400">Panel Administrasi</h2>
                    </div>
                    <div class="ml-4 flex items-center lg:ml-6">
                        
                        <div class="relative ml-3">
                            <div>
                                <button type="button" class="flex max-w-xs items-center rounded-full bg-red-50 text-sm focus:outline-none ring-2 ring-white hover:ring-red-100 transition-all p-1" @click="userMenu = !userMenu">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-red-600 shadow-sm">
                                        <span class="text-xs font-medium leading-none text-white">{{ substr(Auth::user()->name ?? 'D', 0, 1) }}</span>
                                    </span>
                                    <span class="ml-3 hidden text-sm font-semibold text-gray-700 lg:block mr-2">{{ Auth::user()->name ?? 'Administrator' }}</span>
                                </button>
                            </div>

                            <div x-show="userMenu" 
                                 @click.away="userMenu = false"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 class="absolute right-0 z-10 mt-2 w-48 origin-top-right rounded-xl bg-white py-1 shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none"
                                 style="display: none;">
                                
                                <div class="px-4 py-3 border-b border-gray-50">
                                    <p class="text-xs text-gray-400">Hak Akses:</p>
                                    <p class="text-xs font-bold text-gray-900">Super Admin</p>
                                </div>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                        <svg class="mr-3 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" /></svg>
                                        Keluar Sistem
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 relative z-0 overflow-y-auto focus:outline-none py-4">
                <div class="mx-auto px-4 sm:px-6 lg:px-8">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>