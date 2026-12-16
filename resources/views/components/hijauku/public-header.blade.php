<header class="sticky top-0 z-40 bg-white/90 shadow-[0_1px_8px_rgba(0,0,0,0.04)] backdrop-blur-md">
    <div class="mx-auto flex h-[72px] max-w-7xl items-center justify-between gap-2 px-4 sm:px-6 lg:px-12">
        <a href="{{ route('home') }}" aria-label="Beranda Hijauku" class="flex flex-col items-start">
            <x-hijauku.brand class="!h-7" />
            <span class="text-[11px] leading-[14px] font-medium text-slate-500">Portal Adopsi Pohon</span>
        </a>
        <nav aria-label="Navigasi utama" class="hidden items-center gap-6 text-sm text-[#3f493f] md:flex">
            <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" class="border-b-2 border-green-700 pb-1 font-semibold text-green-700" @endif>Beranda</a>
            <a class="hover:text-green-800" href="{{ route('home') }}#katalog">Katalog Pohon</a>
            <a class="hover:text-green-800" href="{{ route('home') }}#kegiatan">Kegiatan</a>
        </nav>
        <div class="flex items-center gap-2">
            <a href="{{ route('login') }}" class="rounded-lg bg-[#15803d] px-4 py-2 text-[13px] font-medium text-white shadow-sm hover:bg-[#00652c]">{{ auth()->check() ? 'Buka Panel' : 'Masuk' }}</a>
            <details class="hijauku-mobile-nav relative md:hidden">
                <summary aria-label="Buka menu navigasi" class="flex size-11 items-center justify-center rounded-lg border border-slate-200 text-slate-700">
                    <x-heroicon-o-bars-3 class="size-5" />
                </summary>
                <nav aria-label="Navigasi ponsel" class="absolute right-0 z-30 mt-2 flex w-48 flex-col rounded-lg border border-slate-200 bg-white p-2 text-sm shadow-lg">
                    @foreach (['' => 'Beranda', '#katalog' => 'Katalog Pohon', '#langkah' => 'Cara Adopsi', '#kegiatan' => 'Kegiatan'] as $hash => $label)
                        <a class="rounded-md px-3 py-3 hover:bg-green-50" href="{{ route('home') }}{{ $hash }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </details>
        </div>
    </div>
</header>
