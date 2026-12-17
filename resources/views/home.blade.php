<x-hijauku.public-layout title="Hijauku - Adopsi pohon, rawat pertumbuhannya">
    @php
        $citizen = auth()->user()?->isCitizen();
        $catalogUrl = $citizen ? url('/warga/adoption-requests/create') : route('login');
        $catalogLabel = $citizen ? 'Ajukan Adopsi' : (auth()->check() ? 'Buka Panel' : 'Masuk sebagai Warga');
    @endphp
    <main id="main-content" class="flex-1">
        <section class="relative overflow-hidden bg-white py-8 lg:py-24 shadow-sm">
            <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-[#a7f3d0]/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 w-96 h-96 rounded-full bg-surface-container/60 blur-3xl pointer-events-none"></div>
            <div class="max-w-7xl mx-auto px-6 lg:px-12 relative z-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                    <div class="lg:col-span-7 flex flex-col items-start">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-status-success-bg text-primary-container text-label-md mb-6 shadow-sm">
                            <span class="text-base leading-none">🌿</span>
                            <span>Inisiatif Penghijauan Komunitas</span>
                        </div>
                        <h1 class="text-on-surface font-bold tracking-tight text-3xl sm:text-4xl lg:text-[40px] lg:leading-[48px] mb-6">
                            Kenali dan Dukung Perawatan Pohon di Sekitarmu
                        </h1>
                        <p class="text-body-md text-slate-500 mb-8 max-w-2xl leading-relaxed">
                            Warga dapat mengajukan adopsi pohon tanpa pembayaran dan mengikuti perkembangan kondisi pohon secara berkala. Kolaborasi nyata menjaga ruang terbuka hijau kota.
                        </p>
                        <div class="flex flex-wrap items-center gap-4 w-full sm:w-auto">
                            <a class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg text-label-md bg-primary-container text-white hover:bg-[#00652c] transition-all shadow-sm" href="#katalog">
                                <span>Jelajahi Pohon</span>
                                <x-heroicon-o-arrow-right class="size-4" />
                            </a>
                            <a class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg text-label-md bg-white hover:bg-surface-container-low transition-all shadow-sm" href="#kegiatan">
                                <x-heroicon-o-calendar-days class="size-4" />
                                <span>Lihat Kegiatan</span>
                            </a>
                        </div>
                        <div class="grid grid-cols-3 gap-2 sm:gap-6 sm:pt-10 mt-10 w-full bg-[#f8fafc]/60 rounded-xl p-4 shadow-sm">
                            <div class="flex flex-col">
                                <span class="text-headline-md font-bold text-primary-container">{{ number_format($treeCount, 0, ',', '.') }}</span>
                                <span class="text-caption text-slate-500">Pohon Terdata</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-headline-md font-bold text-[#2e6a41]">{{ $siteCount }} Lokasi</span>
                                <span class="text-caption text-slate-500">Program Aktif</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-headline-md font-bold text-on-surface">100% Gratis</span>
                                <span class="text-caption text-slate-500">Komitmen Warga</span>
                            </div>
                        </div>
                    </div>
                    <div class="lg:col-span-5 flex items-center justify-center relative">
                        <div class="relative w-full max-w-md aspect-square bg-surface-container-low rounded-2xl p-8 flex items-center justify-center shadow-md overflow-hidden">
                            <div class="absolute inset-4 rounded-xl bg-white/50 pointer-events-none"></div>
                            <svg aria-hidden="true" class="w-full h-full relative z-10" fill="none" viewBox="0 0 400 400" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="200" cy="200" fill="#DCFCE7" fill-opacity="0.6" r="160"></circle>
                                <circle cx="200" cy="200" fill="#A7F3D0" fill-opacity="0.4" r="110"></circle>
                                <path d="M200 60 C260 60 300 110 300 170 C300 240 200 290 200 290 C200 290 100 240 100 170 C100 110 140 60 200 60 Z" fill="#15803D" fill-opacity="0.95"></path>
                                <path d="M200 100 C240 100 270 140 270 180 C270 230 200 270 200 270 C200 270 130 230 130 180 C130 140 160 100 200 100 Z" fill="#22C55E" fill-opacity="0.85"></path>
                                <path d="M200 140 C225 140 245 165 245 195 C245 225 200 250 200 250 C200 250 155 225 155 195 C155 165 175 140 200 140 Z" fill="#95F8A7" fill-opacity="0.75"></path>
                                <path d="M194 240 L206 240 L209 340 L191 340 Z" fill="#2E6A41"></path>
                                <circle cx="130" cy="150" fill="#15803D" r="14"></circle>
                                <circle cx="270" cy="150" fill="#15803D" r="14"></circle>
                                <circle cx="200" cy="80" fill="#15803D" r="16"></circle>
                                <circle cx="160" cy="210" fill="#22C55E" r="10"></circle>
                                <circle cx="240" cy="210" fill="#22C55E" r="10"></circle>
                                <path d="M140 330 C170 345 230 345 260 330" stroke="#15803D" stroke-linecap="round" stroke-width="4"></path>
                                <path d="M110 350 C160 370 240 370 290 350" stroke="#A7F3D0" stroke-linecap="round" stroke-width="4"></path>
                            </svg>
                            <div class="absolute bottom-4 left-4 right-4 bg-white/90 backdrop-blur-sm rounded-lg p-3 shadow-sm flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <img alt="" class="w-6 h-6 object-cover rounded-full" src="{{ asset('images/hijauku-icon.png') }}">
                                    <span class="text-label-sm font-semibold">Adopsi Pohon</span>
                                </div>
                                <span class="inline-flex items-center text-primary-container text-xs font-medium gap-1">
                                    <span class="w-2 h-2 rounded-full bg-status-success-text "></span>
                                    Tanpa biaya
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section id="langkah" class="py-8 lg:py-20 bg-[#f8fafc]">
            <div class="max-w-7xl mx-auto px-6 lg:px-12">
                <div class="flex flex-col items-center text-center max-w-2xl mx-auto mb-14">
                    <span class="text-label-md uppercase tracking-wider text-primary-container font-semibold mb-2">Alur Partisipasi</span>
                    <h2 class="text-headline-lg font-bold">Cara Berpartisipasi</h2>
                    <p class="text-body-md text-slate-500 mt-3">Mulai dari memilih pohon hingga mengikuti perkembangannya bersama petugas lapangan.</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="bg-white rounded-xl p-8 shadow-sm flex flex-col relative transition-all duration-200 hover:shadow-md">
                        <div class="w-12 h-12 rounded-lg bg-status-success-bg text-primary-container flex items-center justify-center text-headline-sm font-bold mb-6">
                            1
                        </div>
                        <h3 class="text-headline-md font-semibold mb-3">1. Pilih Pohon</h3>
                        <p class="text-body-md text-slate-500 leading-relaxed">
                            Pilih pohon di ruang terbuka hijau melalui katalog publik terdaftar.
                        </p>
                        <div class="mt-8 pt-6 bg-surface-container-low/50 rounded-lg p-4 flex items-center gap-3">
                            <x-heroicon-o-magnifying-glass class="size-6 shrink-0 text-primary-container" />
                            <span class="text-caption font-medium">Lihat jenis dan jumlah pohon yang tersedia</span>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl p-8 shadow-sm flex flex-col relative transition-all duration-200 hover:shadow-md">
                        <div class="w-12 h-12 rounded-lg bg-status-success-bg text-primary-container flex items-center justify-center text-headline-sm font-bold mb-6">
                            2
                        </div>
                        <h3 class="text-headline-md font-semibold mb-3">2. Ajukan Adopsi</h3>
                        <p class="text-body-md text-slate-500 leading-relaxed">
                            Kirimkan permohonan komitmen adopsi tanpa dipungut biaya apa pun.
                        </p>
                        <div class="mt-8 pt-6 bg-surface-container-low/50 rounded-lg p-4 flex items-center gap-3">
                            <x-heroicon-o-heart class="size-6 shrink-0 text-primary-container" />
                            <span class="text-caption font-medium">Bebas biaya administrasi &amp; murni komitmen sosial</span>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl p-8 shadow-sm flex flex-col relative transition-all duration-200 hover:shadow-md">
                        <div class="w-12 h-12 rounded-lg bg-status-success-bg text-primary-container flex items-center justify-center text-headline-sm font-bold mb-6">
                            3
                        </div>
                        <h3 class="text-headline-md font-semibold mb-3">3. Pantau Perawatan</h3>
                        <p class="text-body-md text-slate-500 leading-relaxed">
                            Ikuti pembaruan catatan perawatan dan pertumbuhan dari petugas lapangan.
                        </p>
                        <div class="mt-8 pt-6 bg-surface-container-low/50 rounded-lg p-4 flex items-center gap-3">
                            <x-heroicon-o-clipboard-document-check class="size-6 shrink-0 text-primary-container" />
                            <span class="text-caption font-medium">Laporan berkala pemupukan, pemangkasan &amp; kesehatan</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section id="katalog" class="py-8 lg:py-20 bg-white shadow-sm">
            <div class="max-w-7xl mx-auto px-6 lg:px-12">
                <div class="flex flex-col md:flex-row md:items-end justify-between mb-12">
                    <div class="flex flex-col">
                        <span class="text-label-md uppercase tracking-wider text-primary-container font-semibold mb-2">Katalog Pilihan</span>
                        <h2 class="text-headline-lg font-bold">Jenis Pohon Tersedia</h2>
                        <p class="text-body-md text-slate-500 mt-2">Pilihan diurutkan dari jenis dengan pohon paling banyak tersedia.</p>
                    </div>
                    <a href="#langkah" class="mt-4 inline-flex items-center gap-1 text-label-md font-semibold text-primary-container md:mt-0">Cara Adopsi <x-heroicon-o-arrow-right class="size-4" /></a>
                </div>
                <div class="grid grid-cols-1 gap-8 md:grid-cols-3">
                    @forelse ($species as $item)
                        <article class="flex flex-col justify-between gap-5 rounded-xl bg-surface-container-low p-6 shadow-sm transition-colors hover:bg-surface-container">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="grid size-12 place-items-center rounded-xl bg-status-success-bg text-primary-container">
                                    <x-heroicon-o-sun class="size-6" />
                                </span>
                                <span class="rounded-full bg-status-success-bg px-2.5 py-1 text-caption font-semibold text-primary-container">Tersedia untuk Adopsi</span>
                            </div>
                            <h3 class="text-headline-md font-bold wrap-anywhere">{{ $item->name }}</h3>
                            <details class="rounded-lg bg-white px-4 py-3 text-[13px] shadow-xs">
                                <summary class="cursor-pointer font-semibold text-primary-container">{{ $item->available_count }} pohon · Lihat Detail</summary>
                                <p class="mt-2">Pohon ini berada di petak yang masih dibuka. Masuk sebagai warga untuk melihat lokasi dan memilih pohon. Ketersediaan diperiksa lagi saat pengajuan.</p>
                                <a class="mt-3 inline-block font-medium text-primary-container underline" href="{{ $catalogUrl }}">{{ $catalogLabel }}</a>
                            </details>
                        </article>
                    @empty
                        <p class="rounded-xl bg-surface-container-low p-6 text-sm md:col-span-3">Belum ada jenis pohon yang tersedia di halaman ini.</p>
                    @endforelse
                </div>
                @if ($species->hasPages() || $species->currentPage() > 1)
                    <nav aria-label="Halaman katalog" class="mt-6 flex justify-center gap-6 text-sm font-semibold text-primary-container">
                        @if ($species->previousPageUrl())
                            <a href="{{ $species->previousPageUrl() }}">Sebelumnya</a>
                        @endif
                        @if ($species->hasMorePages())
                            <a href="{{ $species->nextPageUrl() }}">Selanjutnya</a>
                        @endif
                    </nav>
                @endif
            </div>
        </section>
        <section id="kegiatan" class="bg-white px-6 pb-10 lg:px-12">
            <div class="mx-auto flex max-w-[1184px] flex-col justify-between gap-4 rounded-xl bg-[#f8fafc] p-6 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-headline-md font-bold">Kegiatan Warga</h2>
                    <p class="mt-2 text-sm text-slate-600">{{ $nextActivity ? 'Jadwal terdekat pada '.\Illuminate\Support\Carbon::parse($nextActivity)->locale('id')->translatedFormat('j F Y').'.' : 'Belum ada jadwal baru yang dibuka.' }}</p>
                </div>
                <a class="hijauku-public-button" href="{{ $citizen ? url('/warga/activities') : route('login') }}">{{ $citizen ? 'Lihat Kegiatan Tersedia' : (auth()->check() ? 'Buka Panel' : 'Masuk untuk melihat kegiatan') }}</a>
            </div>
        </section>
        <section class="py-8 bg-[#f8fafc]">
            <div class="max-w-7xl mx-auto px-6 lg:px-12">
                <div class="bg-primary-container rounded-2xl p-8 lg:p-12 text-white flex flex-col md:flex-row items-center justify-between gap-8 shadow-sm">
                    <div class="max-w-2xl">
                        <h2 class="text-headline-lg text-white font-bold mb-3">Siap Menjadi Bagian dari Penghijauan Kota?</h2>
                        <p class="text-body-md text-[#d3ffd5] leading-relaxed">
                            Tidak diperlukan donasi finansial. Cukup pilih pohon yang ada di sekitarmu, kirimkan permohonan adopsi, dan bantu pastikan keberlangsungan hidupnya bersama komunitas.
                        </p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-4 w-full md:w-auto shrink-0">
                        <a class="inline-flex items-center justify-center px-6 py-3 rounded-lg bg-white text-primary-container text-label-md hover:bg-surface-container-low transition-colors shadow-sm" href="{{ $catalogUrl }}">
                            {{ $catalogLabel }}
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>
</x-hijauku.public-layout>
