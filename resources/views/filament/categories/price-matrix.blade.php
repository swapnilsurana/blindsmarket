@php
    /** @var \App\Models\Category|null $record */
    $priceSets = $record ? $record->getPriceTableSummary(3) : collect();
@endphp

@if ($priceSets->isEmpty())
    <div class="text-gray-500">
        No pricing tables found for this category or its child categories (up to 3 levels).
    </div>
@else
    @foreach ($priceSets as $set)
        <div class="mb-8">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-bold">
                    {{ $set['label'] }}
                </h2>
                <span class="text-sm text-gray-500">
                    {{ number_format($set['total_rows']) }} active price rows
                </span>
            </div>

            <div class="overflow-x-auto border rounded mb-4">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-gray-100 dark:bg-gray-800">
                            <th class="px-3 py-2 text-left border-b">Price Band</th>
                            <th class="px-3 py-2 text-left border-b">System Type</th>
                            <th class="px-3 py-2 text-right border-b">Rows</th>
                            <th class="px-3 py-2 text-left border-b">Width Range (mm)</th>
                            <th class="px-3 py-2 text-left border-b">Drop Range (mm)</th>
                            <th class="px-3 py-2 text-right border-b">Price Range</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($set['groups'] as $summary)
                            <tr>
                                <td class="px-3 py-2 border-b font-medium">
                                    {{ $summary->price_group !== '' ? $summary->price_group : '-' }}
                                </td>
                                <td class="px-3 py-2 border-b">
                                    {{ $summary->system_type !== '' ? $summary->system_type : 'Standard' }}
                                </td>
                                <td class="px-3 py-2 border-b text-right">
                                    {{ number_format($summary->row_count) }}
                                </td>
                                <td class="px-3 py-2 border-b">
                                    @if ($summary->min_width !== null || $summary->max_width !== null)
                                        {{ $summary->min_width }} – {{ $summary->max_width }}
                                    @else
                                        Kit / Code based
                                    @endif
                                </td>
                                <td class="px-3 py-2 border-b">
                                    @if ($summary->min_drop !== null || $summary->max_drop !== null)
                                        {{ $summary->min_drop }} – {{ $summary->max_drop }}
                                    @else
                                        Kit / Code based
                                    @endif
                                </td>
                                <td class="px-3 py-2 border-b text-right">
                                    £{{ number_format((float) $summary->min_price, 2) }} – £{{ number_format((float) $summary->max_price, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($set['total_rows'] <= 250)
                @php
                    $rows = \App\Models\PriceTable::where('category_id', $set['category_id'])
                        ->where('is_active', 1)
                        ->orderBy('price_group')
                        ->orderBy('system_type')
                        ->orderBy('drop')
                        ->orderBy('width')
                        ->get();
                @endphp

                @foreach ($rows->groupBy(fn ($r) => ($r->price_group ?? '-') . '::' . ($r->system_type ?? '')) as $compositeKey => $bandRows)
                    @php
                        [$bandGroup, $bandSystem] = explode('::', $compositeKey, 2);
                        $hasDimensions = $bandRows->contains(fn ($r) => $r->width !== null && $r->drop !== null);
                    @endphp

                    <div class="mb-6">
                        <h3 class="text-base font-semibold mb-2">
                            Price Band {{ $bandGroup }}{{ $bandSystem !== '' ? ' — ' . $bandSystem : '' }}
                        </h3>

                        @if ($hasDimensions)
                            @php
                                $widths = $bandRows->pluck('width')->filter(fn ($v) => $v !== null)->unique()->sort()->values();
                                $drops = $bandRows->pluck('drop')->filter(fn ($v) => $v !== null)->unique()->sort()->values();
                                $matrix = [];
                                foreach ($bandRows as $row) {
                                    if ($row->drop !== null && $row->width !== null) {
                                        $matrix[$row->drop][$row->width] = $row->price;
                                    }
                                }
                            @endphp

                            <div class="overflow-x-auto border rounded">
                                <table class="min-w-full text-sm">
                                    <thead>
                                        <tr>
                                            <th class="bg-gray-600 text-white px-3 py-2">mm</th>
                                            @foreach ($widths as $width)
                                                <th class="bg-gray-600 text-white px-3 py-2">{{ $width }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($drops as $drop)
                                            <tr>
                                                <th class="bg-gray-600 text-white px-3 py-2">{{ $drop }}</th>
                                                @foreach ($widths as $width)
                                                    <td class="border px-3 py-2 text-center">
                                                        {{ isset($matrix[$drop][$width]) ? number_format((float) $matrix[$drop][$width], 2) : '-' }}
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="overflow-x-auto border rounded">
                                <table class="min-w-full text-sm">
                                    <thead>
                                        <tr class="bg-gray-600 text-white">
                                            <th class="px-3 py-2 text-left">Code</th>
                                            <th class="px-3 py-2 text-right">Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($bandRows as $kitRow)
                                            <tr>
                                                <td class="border px-3 py-2">{{ $kitRow->code ?: '-' }}</td>
                                                <td class="border px-3 py-2 text-right">£{{ number_format((float) $kitRow->price, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach
            @else
                <p class="text-sm text-gray-500">
                    Detailed rows ({{ number_format($set['total_rows']) }} entries) are paginated in the <strong>Price Tables</strong> section below for fast loading.
                </p>
            @endif
        </div>
    @endforeach
@endif
