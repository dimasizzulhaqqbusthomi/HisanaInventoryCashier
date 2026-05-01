@props(['href' => '#', 'icon' => ''])

@php
    $isActive = request()->is(trim($href, '/')) 
        || request()->fullUrlIs($href) 
        || request()->is(trim($href, '/') . '/*');

    $classes = $isActive
        ? 'flex items-center px-3 py-2.5 text-sm font-semibold bg-red-50 text-red-600 rounded-xl transition-all duration-200 group shadow-sm border border-red-100/50'
        : 'flex items-center px-3 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-red-600 rounded-xl transition-all duration-200 group';
@endphp

<a wire:navigate href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
    
    <span class="mr-3 {{ $isActive ? 'text-red-600' : 'text-gray-400 group-hover:text-red-600' }}">
        
        {{-- DASHBOARD --}}
        @if($icon == 'dashboard')
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-width="2" d="M4 6h7v7H4zM13 6h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>
            </svg>

        {{-- PRODUK --}}
        @elseif($icon == 'produk')
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/>
            </svg>

        {{-- BARANG (BARU) --}}
        @elseif($icon == 'barang')
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-width="2" d="M20 13V7a2 2 0 00-2-2h-3V3H9v2H6a2 2 0 00-2 2v6m16 0v6a2 2 0 01-2 2H6a2 2 0 01-2-2v-6"/>
            </svg>

        {{-- KATEGORI --}}
        @elseif($icon == 'kategori')
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-width="2" d="M7 7h.01M6 3h12a3 3 0 013 3v12a3 3 0 01-3 3H6a3 3 0 01-3-3V6a3 3 0 013-3z"/>
            </svg>

        {{-- SUPPLIER --}}
        @elseif($icon == 'supplier')
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-width="2" d="M17 20h5V4H2v16h5m10 0v-6H7v6"/>
            </svg>

        {{-- STOK --}}
        @elseif($icon == 'stok')
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 7V3m0 0L9 5m3-2l3 2" />
            </svg>

        {{-- KASIR --}}
        @elseif($icon == 'kasir')
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3v-3m-3 3v-3M9 17h6.2c1.32 0 2.4-.895 2.4-2V9c0-1.105-1.08-2-2.4-2H8.8C7.48 7 6.4 7.895 6.4 9v6c0 1.105 1.08 2 2.4 2zm0-10V5a2 2 0 012-2h2a2 2 0 012 2v2M5 21h14" />
            </svg>

        {{-- RIWAYAT --}}
        @elseif($icon == 'riwayat')
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-width="2" d="M12 8v4l3 3M12 2a10 10 0 100 20 10 10 0 000-20z"/>
            </svg>

        {{-- LAPORAN --}}
        @elseif($icon == 'laporan')
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-width="2" d="M9 17v-6h6v6M5 21h14V7l-4-4H5z"/>
            </svg>

        {{-- USER --}}
        @elseif($icon == 'user')
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-width="2" d="M5.121 17.804A9 9 0 1118.9 6.196 9 9 0 015.12 17.804z"/>
            </svg>

        {{-- SETTING --}}
        @elseif($icon == 'setting')
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>

        {{-- DEFAULT --}}
        @else
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        @endif

    </span>

    {{ $slot }}
</a>