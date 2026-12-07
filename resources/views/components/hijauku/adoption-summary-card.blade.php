@props([
    'label',
    'value',
    'description' => null,
    'tone' => 'blue',
    'compact' => false,
])

@php
    $iconTone = match ($tone) {
        'green' => 'bg-green-50 text-green-700 dark:bg-green-950 dark:text-green-400',
        'amber' => 'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-400',
        default => 'bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-400',
    };
@endphp

<article {{ $attributes->class([
    'flex min-w-0 items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white dark:border-gray-700 dark:bg-gray-900',
    'min-h-24 px-4 py-4 shadow-sm' => ! $compact,
    'min-h-12 px-4 py-2' => $compact,
]) }}>
    <div class="min-w-0">
        <p @class([
            'mb-1 text-slate-500',
            'text-[11px] font-semibold uppercase tracking-wide' => ! $compact,
            'text-xs' => $compact,
        ])>
            {{ $label }}
        </p>
        <strong @class([
            'block text-slate-900 dark:text-gray-100',
            'text-lg font-semibold leading-6' => ! $compact,
            'text-sm font-semibold' => $compact,
        ])>
            {{ $value }}
        </strong>
        @if (filled($description) && ! $compact)
            <p class="mt-1 text-xs leading-5 text-slate-500">{{ $description }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <span @class([
            'flex shrink-0 items-center justify-center',
            'h-10 w-10 rounded-xl' => ! $compact,
            'h-8 w-8 rounded-full' => $compact,
            $iconTone,
        ])>
            {{ $slot }}
        </span>
    @endif
</article>
