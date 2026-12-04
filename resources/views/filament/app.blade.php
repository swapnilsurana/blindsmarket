<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    class="filament-app"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name') }}</title>

    {{-- Filament Styles --}}
    @filamentStyles

    {{-- Your custom styles (optional) --}}
    @stack('styles')
</head>

<body class="antialiased filament-body">

    {{-- Filament Panel --}}
    {{ $slot }}

    {{-- ================= CKEDITOR ================= --}}
    {{-- CKEditor 5 Classic with HTML Source Editing --}}
<script src="https://cdn.ckeditor.com/ckeditor5/40.2.0/super-build/ckeditor.js"></script>
    {{-- ============================================ --}}

    {{-- Filament Scripts --}}
    @filamentScripts

    {{-- Livewire --}}
    @livewireScripts

    {{-- Your custom scripts (optional) --}}
    @stack('scripts')

</body>
</html>
