@if ($trees->isEmpty())
    <p class="text-sm text-gray-500">Belum ada pohon yang dikelompokkan ke dalam batch ini.</p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                <tr>
                    <th scope="col" class="py-2 px-3">Kode Pohon</th>
                    <th scope="col" class="py-2 px-3">Jenis Pohon</th>
                    <th scope="col" class="py-2 px-3">{{ $conditionLabel }}</th>
                    <th scope="col" class="py-2 px-3">Tanggal Tanam</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($trees as $tree)
                    <tr class="border-b dark:border-gray-700">
                        <td class="py-2 px-3 font-medium">{{ $tree->code }}</td>
                        <td class="py-2 px-3">{{ $tree->species?->name ?? '-' }}</td>
                        <td class="py-2 px-3">{{ ucfirst($tree->initial_condition ?? '-') }}</td>
                        <td class="py-2 px-3">{{ $tree->planted_on?->format('d/m/Y') ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
