<header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-10">
        <a href="{{ route('home') }}" aria-label="Beranda Hijauku" class="shrink-0">
            <x-hijauku.brand />
        </a>
        <nav aria-label="Navigasi utama" class="hidden items-center gap-7 text-sm font-medium text-slate-600 md:flex">
            <a class="hover:text-green-800" href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
            <a class="hover:text-green-800" href="{{ route('home') }}#langkah">Cara Adopsi</a>
            <a class="hover:text-green-800" href="{{ route('home') }}#kegiatan">Kegiatan Warga</a>
        </nav>
        <div class="flex items-center gap-2">
            <a href="{{ route('login') }}" class="hijauku-public-button">{{ auth()->check() ? 'Buka Panel' : 'Masuk' }}</a>
            <details class="hijauku-mobile-nav relative md:hidden">
                <summary aria-label="Buka menu navigasi" class="flex size-11 items-center justify-center rounded-lg border border-slate-200 text-slate-700">
                    <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5 fill-none stroke-current" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round"/></svg>
                </summary>
                <nav aria-label="Navigasi ponsel" class="absolute right-0 z-30 mt-2 flex w-48 flex-col rounded-lg border border-slate-200 bg-white p-2 text-sm shadow-lg">
                    <a class="rounded-md px-3 py-3 hover:bg-green-50" href="{{ route('home') }}">Beranda</a>
                    <a class="rounded-md px-3 py-3 hover:bg-green-50" href="{{ route('home') }}#langkah">Cara Adopsi</a>
                    <a class="rounded-md px-3 py-3 hover:bg-green-50" href="{{ route('home') }}#kegiatan">Kegiatan Warga</a>
                </nav>
            </details>
        </div>
    </div>
</header>
