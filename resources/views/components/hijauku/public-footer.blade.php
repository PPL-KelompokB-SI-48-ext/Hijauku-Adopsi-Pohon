<footer class="mt-auto bg-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-5 px-6 py-8 text-[13px] text-slate-600 md:flex-row md:items-center md:justify-between lg:px-12">
        <div class="flex flex-wrap items-center gap-4">
            <a href="{{ route('home') }}" aria-label="Beranda Hijauku"><x-hijauku.brand class="!h-7" /></a>
            <span>© {{ now()->year }} Hijauku. Hak cipta dilindungi.</span>
        </div>
        <nav aria-label="Navigasi bawah" class="flex flex-wrap gap-5 font-medium">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('home') }}#katalog">Katalog Pohon</a>
            <a href="{{ route('home') }}#langkah">Cara Adopsi</a>
            <a href="{{ route('home') }}#kegiatan">Kegiatan Warga</a>
        </nav>
    </div>
</footer>
