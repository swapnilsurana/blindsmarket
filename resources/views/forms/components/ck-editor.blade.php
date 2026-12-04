<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div wire:ignore>
        <textarea
            data-ck-editor
            data-state-path="{{ $getStatePath() }}"
            class="filament-textarea w-full"
        >{{ $getState() }}</textarea>
    </div>
</x-dynamic-component>
