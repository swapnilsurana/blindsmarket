@php
    $grouped = $record
        ->priceTables
        ->where('is_active', 1)
        ->groupBy('price_group');
@endphp

@foreach ($grouped as $group => $rows)

    <div class="mb-8">
        <h3 class="text-lg font-semibold mb-2">
            Price Band {{ $group }}
        </h3>

        @php
            $widths = $rows->pluck('width')->unique()->sort()->values();
            $drops  = $rows->pluck('drop')->unique()->sort()->values();

            $matrix = [];
            foreach ($rows as $row) {
                $matrix[$row->drop][$row->width] = $row->price;
            }
        @endphp

        <div class="overflow-x-auto">
            <table class="min-w-full border text-sm">
                <thead>
                    <tr>
                        <th class="bg-gray-600 text-white px-2 py-1">mm</th>
                        @foreach ($widths as $width)
                            <th class="bg-gray-600 text-white px-2 py-1">
                                {{ $width }}
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody>
                    @foreach ($drops as $drop)
                        <tr>
                            <th class="bg-gray-600 text-white px-2 py-1">
                                {{ $drop }}
                            </th>

                            @foreach ($widths as $width)
                                <td class="border px-2 py-1 text-center">
                                    {{ $matrix[$drop][$width] ?? '-' }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

@endforeach
