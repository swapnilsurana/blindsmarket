@php
    $attributes = [];
    if (!empty($record->custom_attribute)) {
        $attributes = is_array($record->custom_attribute)
            ? $record->custom_attribute
            : (json_decode((string) $record->custom_attribute, true) ?: []);
    }
@endphp

@if(!empty($attributes) && is_array($attributes))
    <table class="w-full text-sm border border-gray-200 dark:border-gray-700 rounded-lg">
        <thead class="bg-gray-100 dark:bg-gray-800">
            <tr>
                <th class="px-3 py-1.5 text-left border-b">Attribute</th>
                <th class="px-3 py-1.5 text-left border-b">Value</th>
            </tr>
        </thead>
        <tbody>
            @foreach($attributes as $key => $value)
                @if($key === 'Selected Options' && is_array($value))
                    @foreach($value as $optionName => $optionData)
                        <tr>
                            <td class="px-3 py-1.5 border-b font-medium">
                                {{ is_array($optionName) ? json_encode($optionName) : $optionName }}
                            </td>
                            <td class="px-3 py-1.5 border-b">
                                {{ is_array($optionData) ? ($optionData['value'] ?? '-') : ($optionData ?? '-') }}
                            </td>
                        </tr>
                    @endforeach
                @elseif(is_array($value))
                    <tr>
                        <td class="px-3 py-1.5 border-b font-medium">
                            {{ is_array($key) ? json_encode($key) : ucfirst((string) $key) }}
                        </td>
                        <td class="px-3 py-1.5 border-b">
                            {{ implode(', ', collect($value)->flatten()->toArray()) }}
                        </td>
                    </tr>
                @else
                    <tr>
                        <td class="px-3 py-1.5 border-b font-medium">
                            {{ is_array($key) ? json_encode($key) : ucfirst((string) $key) }}
                        </td>
                        <td class="px-3 py-1.5 border-b">
                            {{ $value ?? '-' }}
                        </td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>
@else
    <span class="text-gray-400 italic">No custom attributes</span>
@endif
