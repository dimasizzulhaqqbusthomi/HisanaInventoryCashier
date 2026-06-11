<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Mesin Kasir' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
        
        /* Chrome, Safari, Edge, Opera: Sembunyikan arrow up & down */
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none !important;
            margin: 0 !important;
        }

        /* Firefox & standard */
        input[type="number"] {
            -moz-appearance: textfield !important;
            appearance: textfield !important;
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 antialiased" x-data="{ sidebarOpen: false, userMenu: false }" x-cloak>
    
    {{-- SIDEBAR OVERLAY (Burger Menu Content) --}}
    <div class="fixed inset-0 z-[100] flex" role="dialog" aria-modal="true" x-show="sidebarOpen">
        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" 
             x-show="sidebarOpen"
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false"></div>

        {{-- Sidebar Content --}}
        <div class="relative flex w-full max-w-xs flex-1 flex-col bg-white transition transform shadow-2xl"
             x-show="sidebarOpen"
             x-transition:enter="transition ease-in-out duration-300"
             x-transition:enter-start="-translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in-out duration-300"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="-translate-x-full">
            
            <div class="absolute top-0 right-0 -mr-12 pt-4">
                <button type="button" class="ml-1 flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white focus:outline-none ring-2 ring-white" @click="sidebarOpen = false">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="flex flex-shrink-0 items-center px-8 h-20 border-b border-gray-100">
                <span class="text-xl font-black tracking-tight text-red-600 uppercase">ERP HISANA</span>
            </div>
            
            <div class="flex-1 overflow-y-auto pt-4 pb-4">
                <nav class="px-4 space-y-2">
                    {{-- Menggunakan partial nav-links yang sama dengan layout app --}}
                    @include('layouts.partials.nav-links')
                </nav>
            </div>
        </div>
    </div>

    <div class="flex flex-col h-screen">
        {{-- NAVBAR ATAS --}}
        <header class="sticky top-0 z-40 flex h-20 flex-shrink-0 bg-white border-b border-gray-200 shadow-sm px-4 lg:px-8">
            {{-- Burger Button & Title --}}
            <div class="flex flex-1 items-center">
                <button type="button" class="p-2.5 text-gray-500 hover:text-red-600 hover:bg-red-50 rounded-xl transition-all mr-4" @click="sidebarOpen = true">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <div class="flex flex-col">
                    <h1 class="text-xl font-black text-slate-900 tracking-tight leading-none ">Mesin Kasir</h1>
                </div>
            </div>

            {{-- User Menu & Logout Section --}}
            <div class="flex items-center">
                <div class="flex flex-1 justify-between px-4 lg:px-0">
                    <div class="ml-4 flex items-center lg:ml-6">
                        
                        <div class="relative ml-3">
                            <div>
                                <button type="button" class="flex max-w-xs items-center rounded-full bg-red-50 text-sm focus:outline-none ring-2 ring-white hover:ring-red-100 transition-all p-1" @click="userMenu = !userMenu">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-red-600 shadow-sm">
                                        <span class="text-xs font-medium leading-none text-white">{{ substr(Auth::user()->name ?? 'D', 0, 1) }}</span>
                                    </span>
                                    <span class="ml-3 hidden text-sm font-bold text-gray-700 lg:block mr-2 uppercase tracking-tight">{{ Auth::user()->name ?? 'Administrator' }}</span>
                                </button>
                            </div>

                            <div x-show="userMenu" 
                                 @click.away="userMenu = false"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 class="absolute right-0 z-50 mt-2 w-56 origin-top-right rounded-2xl bg-white py-2 shadow-2xl ring-1 ring-black ring-opacity-5 focus:outline-none border border-gray-100"
                                 style="display: none;">
                                
                                <div class="px-5 py-3 border-b border-gray-50 mb-1">
                                    <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Hak Akses</p>
                                    <p class="text-xs font-bold text-red-600">Super Admin</p>
                                </div>

                                <a href="{{ route('dashboard') }}" class="flex items-center px-5 py-2.5 text-sm text-gray-600 hover:bg-gray-50 transition-colors font-medium">
                                    <svg class="mr-3 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                    Kembali ke Dashboard
                                </a>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center px-5 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-colors font-bold ">
                                        <svg class="mr-3 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" /></svg>
                                        Keluar Sistem
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- MAIN CONTENT AREA --}}
        <main class="flex-1 overflow-y-auto">
            <div class="py-6 px-4 sm:px-6 lg:px-8 max-w-[120rem] mx-auto">
                {{ $slot }}
            </div>
        </main>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>