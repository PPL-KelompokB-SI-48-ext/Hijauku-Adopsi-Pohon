<x-filament-widgets::widget>
    <x-filament::section heading="Akses cepat" description="Buka halaman sesuai peran akun Anda.">
        <div class="grid gap-3 md:grid-cols-3">
            @foreach ($items as [$label, $description, $path])
                <a href="{{ url($path) }}" class="flex flex-col gap-2 rounded-lg border border-slate-200 p-4 text-sm transition hover:border-green-600 hover:bg-green-50 focus-visible:outline-2 focus-visible:outline-green-700">
                    <span class="flex items-center justify-between gap-3 font-semibold text-green-800">
                        {{ $label }}
                        <x-heroicon-o-arrow-right class="h-4 w-4 shrink-0" aria-hidden="true" />
                    </span>
                    <span class="leading-6 text-slate-600">{{ $description }}</span>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
