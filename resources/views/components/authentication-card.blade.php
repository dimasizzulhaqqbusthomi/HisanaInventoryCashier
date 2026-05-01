<div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gradient-to-br from-red-600 to-red-800">
    <div class="mb-4">
        {{ $logo }}
    </div>

    <div class="w-full sm:max-w-md mt-2 px-8 py-8 bg-white/95 backdrop-blur-sm shadow-2xl overflow-hidden sm:rounded-2xl border border-white/20">
        {{ $slot }}
    </div>
</div>