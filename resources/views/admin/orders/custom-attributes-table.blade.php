@php
    $attributes = [];
    if (!empty($record->custom_attribute)) {
        $attributes = is_array($record->custom_attribute)
            ? $record->custom_attribute
            : json_decode($record->custom_attribute, true);
    }
@endphp

@if(!empty($attributes))
    <table class="w-full text-sm border border-gray-200 rounded-lg">
        <thead class="bg-gray-100">
            <tr>
                <th class="px-3 py-2 text-left border">Attribute</th>
                <th class="px-3 py-2 text-left border">Value</th>
            </tr>
        </thead>
      @if(!empty($attributes) && is_array($attributes))    <tbody>        @foreach($attributes as $key => $value)            {{-- Selected Options (Nested Structure) --}}            @if($key === 'Selected Options' && is_array($value))                @foreach($value as $optionName => $optionData)                    <tr>                        <td class="px-3 py-2 border font-medium">                            {{ is_array($optionName) ? json_encode($optionName) : $optionName }}                        </td>                        <td class="px-3 py-2 border">                            {{ is_array($optionData) ? ($optionData['value'] ?? '-') : ($optionData ?? '-') }}                        </td>                    </tr>                @endforeach            {{-- Normal Array --}}            @elseif(is_array($value))                <tr>                    <td class="px-3 py-2 border font-medium">                        {{ is_array($key) ? json_encode($key) : ucfirst($key) }}                    </td>                    <td class="px-3 py-2 border">                        {{ implode(', ', collect($value)->flatten()->toArray()) }}                    </td>                </tr>            {{-- Normal String / Scalar --}}            @else                <tr>                    <td class="px-3 py-2 border font-medium">                        {{ is_array($key) ? json_encode($key) : ucfirst($key) }}                    </td>                    <td class="px-3 py-2 border">                        {{ $value ?? '-' }}                    </td>                </tr>            @endif        @endforeach    </tbody>@endif
    </table>
@else
    <span class="text-gray-400 italic">No custom attributes</span>
@endif
