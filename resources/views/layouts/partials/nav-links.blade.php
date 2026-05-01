<div class="space-y-1">
    <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2 font-sans">
        Menu Utama
    </p>
    
    <x-nav-link href="/dashboard" icon="dashboard">Dashboard</x-nav-link>
    <x-nav-link href="/produk" icon="produk">Data Produk</x-nav-link>
    <x-nav-link href="/barang" icon="barang">Data Barang</x-nav-link>

    <!-- DROPDOWN -->
    <div x-data="{ open: {{ request()->is('kategori*') ? 'true' : 'false' }} }" class="space-y-1">
        
        <button 
            type="button"
            @click="open = !open"
            class="flex items-center w-full px-3 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-red-600 rounded-xl transition-all duration-200"
        >
            <span class="mr-3 text-gray-400">
                <!-- ICON KATEGORI -->
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-width="2" d="M7 7h.01M6 3h12a3 3 0 013 3v12a3 3 0 01-3 3H6a3 3 0 01-3-3V6a3 3 0 013-3z"/>
                </svg>
            </span>

            Kategori

            <!-- ARROW -->
            <svg 
                class="w-4 h-4 ml-auto transition-transform"
                :class="{ 'rotate-180': open }"
                fill="none" stroke="currentColor" viewBox="0 0 24 24"
            >
                <path stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        <div 
            x-show="open"
            x-transition
            class="pl-5 space-y-1"
        >
            <x-nav-link href="/kategori-produk" icon="produk">
                Kategori Produk
            </x-nav-link>

            <x-nav-link href="/kategori-barang" icon="barang">
                Kategori Barang
            </x-nav-link>
        </div>
    </div>

    <x-nav-link href="/supplier" icon="supplier">Data Supplier</x-nav-link>
    <x-nav-link href="/stok-masuk" icon="stok">Stok Masuk</x-nav-link>
    <x-nav-link href="/kasir" icon="kasir">Mesin Kasir</x-nav-link>
    <x-nav-link href="/transaksi" icon="riwayat">Riwayat Transaksi</x-nav-link>
</div>

<div class="pt-6 mt-6 border-t border-gray-100 space-y-1">
    <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">
        Sistem
    </p>
    <x-nav-link :href="route('profile.show')" :active="request()->routeIs('profile.show')" icon="setting">
        Pengaturan Profil
    </x-nav-link>
</div