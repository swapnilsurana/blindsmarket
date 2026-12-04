@php
    $items = $record
        ? $record->items()->with('product.category')->get()
        : collect();
@endphp

@if ($items->isEmpty())
    <div class="text-sm text-gray-500 italic">No blinds/items found on this order.</div>
@else
    <div class="space-y-4">
        @foreach ($items as $index => $item)
            @php
                $attrs = is_array($item->custom_attribute)
                    ? $item->custom_attribute
                    : (json_decode((string) $item->custom_attribute, true) ?: []);

                $width = $attrs['Width'] ?? null;
                $height = $attrs['Height'] ?? null;
                $unit = $attrs['Unit'] ?? 'mm';
                $install = $attrs['Installation Method'] ?? null;
                $location = $attrs['Location'] ?? $attrs['Room'] ?? $attrs['room'] ?? null;
                $brand = $attrs['Brand'] ?? null;
                $selectedOptions = is_array($attrs['Selected Options'] ?? null) ? $attrs['Selected Options'] : [];

                $knownKeys = ['Width', 'Height', 'Unit', 'Installation Method', 'Location', 'Room', 'room', 'Brand', 'Selected Options'];
                $otherAttrs = array_diff_key($attrs, array_flip($knownKeys));
            @endphp

            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-white dark:bg-gray-900">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 dark:border-gray-700 pb-3 mb-3">
                    <div>
                        <div class="text-base font-semibold">
                            #{{ $index + 1 }} — {{ $item->product?->name ?? 'Unknown Product' }}
                        </div>
                        <div class="text-xs text-gray-500 mt-0.5">
                            Blind Type: <strong>{{ $item->product?->category?->name ?? '-' }}</strong>
                            @if ($item->product?->blind_type_code)
                                · Type Code: <strong>{{ $item->product->blind_type_code }}</strong>
                            @endif
                            @if ($item->product?->fabric_code)
                                · Fabric Code: <strong>{{ $item->product->fabric_code }}</strong>
                            @endif
                            @if ($item->product?->sku)
                                · SKU: <strong>{{ $item->product->sku }}</strong>
                            @endif
                        </div>
                    </div>

                    <div class="text-right text-sm">
                        <div>Qty: <strong>{{ $item->quantity }}</strong> × £{{ number_format((float) $item->price, 2) }}</div>
                        <div class="font-semibold">Line Total: £{{ number_format((float) $item->price * (int) $item->quantity, 2) }}</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm mb-3">
                    <div>
                        <span class="text-gray-500">Dimensions (W × D):</span>
                        <strong>
                            @if ($width !== null || $height !== null)
                                {{ $width ?? '-' }} × {{ $height ?? '-' }} {{ $unit }}
                            @else
                                -
                            @endif
                        </strong>
                    </div>
                    <div>
                        <span class="text-gray-500">Measurement / Fitting:</span>
                        <strong>{{ $install ? ucfirst((string) $install) : '-' }}</strong>
                    </div>
                    <div>
                        <span class="text-gray-500">Room / Location:</span>
                        <strong>{{ $location ?: '-' }}</strong>
                    </div>
                    @if ($brand)
                        <div>
                            <span class="text-gray-500">Brand / System:</span>
                            <strong>{{ $brand }}</strong>
                        </div>
                    @endif
                </div>

                @if (! empty($selectedOptions) || ! empty($otherAttrs))
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded">
                            <thead class="bg-gray-100 dark:bg-gray-800">
                                <tr>
                                    <th class="px-3 py-1.5 text-left border-b">Option</th>
                                    <th class="px-3 py-1.5 text-left border-b">Selection</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($selectedOptions as $optName => $optData)
                                    <tr>
                                        <td class="px-3 py-1.5 border-b font-medium">{{ $optName }}</td>
                                        <td class="px-3 py-1.5 border-b">
                                            {{ is_array($optData) ? ($optData['value'] ?? '-') : ($optData ?? '-') }}
                                        </td>
                                    </tr>
                                @endforeach
                                @foreach ($otherAttrs as $key => $value)
                                    <tr>
                                        <td class="px-3 py-1.5 border-b font-medium">{{ ucfirst((string) $key) }}</td>
                                        <td class="px-3 py-1.5 border-b">
                                            {{ is_array($value) ? implode(', ', collect($value)->flatten()->toArray()) : ($value ?? '-') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endif
