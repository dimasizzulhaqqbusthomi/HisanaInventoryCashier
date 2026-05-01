<x-guest-layout>
    <div class="flex min-h-screen">
        <div class="hidden lg:flex lg:w-1/2 relative bg-red-700 items-center justify-center p-12 overflow-hidden">
            <div class="absolute inset-0 z-0">
                <img src="https://images.unsplash.com/photo-1559329007-40df8a9345d8?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NHx8cmVzdGF1cmFudCUyMGtpdGNoZW58ZW58MHx8MHx8fDA%3D" 
                     class="w-full h-full object-cover opacity-20 mix-blend-overlay" alt="Register Background">
                <div class="absolute inset-0 bg-gradient-to-br from-red-900 via-transparent to-red-800/50"></div>
            </div>

            <div class="relative z-10 text-white max-w-lg">
                <div class="flex items-center space-x-4 mb-10">
                    <div class="bg-white p-2 rounded-xl shadow-lg flex-shrink-0">
                        <img src="{{ asset('storage/logo/hisana.png') }}" 
                            alt="Logo Hisana" 
                            class="h-12 w-auto object-contain">
                    </div>

                    <div class="border-l-2 border-white/30 pl-4">
                        <span class="block font-black text-2xl tracking-tighter leading-none text-white">HISANA TELANG</span>
                        <span class="text-[10px] font-bold opacity-80 uppercase tracking-[0.2em] text-white/90">Sistem Manajemen Inventori & Kasir</span>
                    </div>
                </div>

                <h1 class="text-5xl font-extrabold mb-6 leading-tight">
                    Kelola Inventori <br><span class="text-yellow-400">Lebih Efisien.</span>
                </h1>
                <p class="text-red-50 text-lg mb-10 leading-relaxed">
                    Sistem Manajemen Inventori terintegrasi untuk memantau performa penjualan dan optimasi layanan di wilayah Telang.
                </p>

                <div class="grid grid-cols-1 gap-4 text-sm font-medium">
                    <div class="flex items-center bg-white/10 backdrop-blur-md rounded-lg p-4 border border-white/20">
                        <div class="bg-yellow-400 text-red-900 rounded-full p-1 mr-4 text-lg leading-none"></div>
                        Real-time Sales Analytics
                    </div>
                    <div class="flex items-center bg-white/10 backdrop-blur-md rounded-lg p-4 border border-white/20">
                        <div class="bg-yellow-400 text-red-900 rounded-full p-1 mr-4 text-lg leading-none"></div>
                        Manajemen Stok & Inventori
                    </div>
                    <div class="flex items-center bg-white/10 backdrop-blur-md rounded-lg p-4 border border-white/20">
                        <div class="bg-yellow-400 text-red-900 rounded-full p-1 mr-4 text-lg leading-none"></div>
                        Sistem Kasir Terintegrasi
                    </div>
                </div>
            </div>
        </div>

        <div class="w-full lg:w-1/2 flex items-center justify-center bg-white p-8 sm:p-12">
            <div class="w-full max-w-md">
                <div class="mb-8 text-center lg:text-left">
                    <h2 class="text-3xl font-bold text-gray-900">Buat Akun Baru</h2>
                    <p class="text-gray-500 mt-2">Lengkapi data di bawah untuk mendaftar</p>
                </div>

                <x-validation-errors class="mb-6" />

                <form method="POST" action="{{ route('register') }}" class="space-y-5">
                    @csrf

                    <div>
                        <x-label for="name" value="{{ __('Nama Lengkap') }}" class="text-gray-700 font-semibold" />
                        <x-input id="name" class="block w-full px-4 py-3 border-gray-200 focus:border-red-600 focus:ring-red-600 rounded-xl shadow-sm transition" 
                                 type="text" name="name" :value="old('name')" required autofocus placeholder="Masukkan nama lengkap" />
                    </div>

                    <div>
                        <x-label for="email" value="{{ __('Email Kantor') }}" class="text-gray-700 font-semibold" />
                        <x-input id="email" class="block w-full px-4 py-3 border-gray-200 focus:border-red-600 focus:ring-red-600 rounded-xl shadow-sm transition" 
                                 type="email" name="email" :value="old('email')" required placeholder="email@hisana.com" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div x-data="{ show: false }">
                            <x-label for="password" value="{{ __('Password') }}" class="text-gray-700 font-semibold" />
                            <div class="relative mt-1">
                                <x-input id="password" 
                                        class="block w-full px-4 py-2 pr-10 border-gray-200 focus:border-red-600 focus:ring-red-600 rounded-xl shadow-sm transition" 
                                        x-bind:type="show ? 'text' : 'password'" 
                                        name="password" 
                                        required 
                                        placeholder="••••••••" />
                                
                                <button type="button" 
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-red-600 transition" 
                                        @click="show = !show">
                                    <svg x-show="show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:none;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.976 9.976 0 012.146-3.559M11 11l5 5m4-9.274a9.956 9.956 0 011.084 1.274C19.268 16.057 15.478 19 12 19a9.965 9.965 0 01-1.125-.065M9.172 9.172L5.121 5.121m10.585 10.585l4.061 4.061M12 7c.88 0 1.705.253 2.403.684M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div x-data="{ show: false }">
                            <x-label for="password_confirmation" value="{{ __('Konfirmasi') }}" class="text-gray-700 font-semibold" />
                            <div class="relative mt-1">
                                <x-input id="password_confirmation" 
                                        class="block w-full px-4 py-2 pr-10 border-gray-200 focus:border-red-600 focus:ring-red-600 rounded-xl shadow-sm transition" 
                                        x-bind:type="show ? 'text' : 'password'" 
                                        name="password_confirmation" 
                                        required 
                                        placeholder="••••••••" />
                                
                                <button type="button" 
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-red-600 transition" 
                                        @click="show = !show">
                                    <svg x-show="show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:none;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.976 9.976 0 012.146-3.559M11 11l5 5m4-9.274a9.956 9.956 0 011.084 1.274C19.268 16.057 15.478 19 12 19a9.965 9.965 0 01-1.125-.065M9.172 9.172L5.121 5.121m10.585 10.585l4.061 4.061M12 7c.88 0 1.705.253 2.403.684M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
                        <div class="mt-4">
                            <x-label for="terms">
                                <div class="flex items-start">
                                    <x-checkbox name="terms" id="terms" required class="mt-1 text-red-600 focus:ring-red-500" />
                                    <div class="ms-2 text-sm text-gray-600">
                                        {!! __('Saya setuju dengan :terms_of_service dan :privacy_policy', [
                                                'terms_of_service' => '<a target="_blank" href="'.route('terms.show').'" class="text-red-600 font-bold hover:underline">'.__('Ketentuan Layanan').'</a>',
                                                'privacy_policy' => '<a target="_blank" href="'.route('policy.show').'" class="text-red-600 font-bold hover:underline">'.__('Kebijakan Privasi').'</a>',
                                        ]) !!}
                                    </div>
                                </div>
                            </x-label>
                        </div>
                    @endif

                    <div class="pt-4">
                        <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded-xl shadow-lg shadow-red-100 transform transition active:scale-95">
                            {{ __('Daftar Sekarang') }}
                        </button>
                    </div>
                </form>

                <div class="mt-8 text-center">
                    <p class="text-sm text-gray-600">
                        Sudah punya akun? 
                        <a href="{{ route('login') }}" class="text-red-600 font-extrabold hover:text-red-800 transition">
                            Login di sini
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-guest-layout>