<x-filament-widgets::widget>
    <x-filament::section heading="Kapasitas per petak">
        <x-slot name="afterHeader">
            <x-filament::link :href="\App\Filament\Manager\Resources\Plots\PlotResource::getUrl()">
                Lihat semua petak
            </x-filament::link>
        </x-slot>

        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3" data-plot-capacity>
            @forelse ($plots as $plot)
                @php
                    $occupancy = $plot->occupancy();
                    $status = $plot->capacityStatus();
                    $warning = $occupancy['warning'];
                @endphp
                <article wire:key="capacity-{{ $plot->id }}" class="min-w-0 rounded-lg border border-slate-200 p-4 text-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold wrap-anywhere text-slate-900">{{ $plot->code }}</h3>
                        <x-filament::badge :color="match ($status) {
                            'Tersedia' => 'success',
                            'Penuh' => 'info',
                            default => 'gray',
                        }">
                            {{ $status }}
                        </x-filament::badge>
                    </div>
                    <p class="mt-1 wrap-anywhere text-slate-600">{{ $plot->site->name }} · {{ $plot->site->program->name }}</p>
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-1 font-medium tabular-nums">
                        <span>{{ $occupancy['count'] }} dari {{ $plot->capacity }} pohon</span>
                        @if ($warning)
                            <x-filament::badge color="warning">Hampir penuh</x-filament::badge>
                        @endif
                        <span>{{ $occupancy['percentage'] }}%</span>
                    </div>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                        <div @class([
                            'h-full rounded-full',
                            'bg-amber-500' => $warning,
                            'bg-green-700' => ! $warning && $status === 'Tersedia',
                            'bg-sky-600' => $status === 'Penuh',
                            'bg-slate-400' => ! $warning && $plot->status !== 'open',
                        ]) style="width: {{ min(100, $occupancy['percentage']) }}%"></div>
                    </div>
                </article>
            @empty
                <p class="text-sm text-slate-600">Belum ada petak tanam.</p>
            @endforelse
        </div>

        @if ($plots->hasPages() || ! $plots->onFirstPage())
            <x-filament::pagination class="mt-4" :paginator="$plots" />
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
