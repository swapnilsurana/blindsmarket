@php
    /** @var \App\Models\Category $record */

    $priceSets = $record->getInheritedPriceTables(3);
@endphp

@if ($priceSets->isEmpty())
    <div class="text-gray-500">
        No pricing tables found for this category or its child categories (up to 3 levels).
    </div>
@else
    @foreach ($priceSets as $set)

        <div class="mb-12">
            <h2 class="text-xl font-bold mb-4">
                {{ $set['label'] }}
            </h2>

            @foreach ($set['tables'] as $group => $rows)

                <div class="mb-6">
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

                    <div class="overflow-x-auto border rounded">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr>
                                    <th class="bg-gray-600 text-white px-3 py-2">mm</th>
                                    @foreach ($widths as $width)
                                        <th class="bg-gray-600 text-white px-3 py-2">
                                            {{ $width }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($drops as $drop)
                                    <tr>
                                        <th class="bg-gray-600 text-white px-3 py-2">
                                            {{ $drop }}
                                        </th>

                                        @foreach ($widths as $width)
                                            <td class="border px-3 py-2 text-center">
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
        </div>

    @endforeach
@endif
