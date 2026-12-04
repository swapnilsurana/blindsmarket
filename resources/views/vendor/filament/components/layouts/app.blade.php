<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name') }}</title>

    {{-- Filament Styles --}}
    @filamentStyles

    {{-- Livewire Styles --}}
    @livewireStyles

    {{-- CKEditor 5 --}}
    <script src="https://cdn.ckeditor.com/ckeditor5/41.3.1/classic/ckeditor.js"></script>

    {{-- Extra Head --}}
    {{ $head ?? '' }}
</head>

<body class="filament-body min-h-screen bg-gray-50 dark:bg-gray-900">

    {{-- Filament Page --}}
    {{ $slot }}

    {{-- Filament Scripts --}}
    @filamentScripts

    {{-- Livewire Scripts --}}
    @livewireScripts

    {{-- Extra Scripts --}}
    {{ $scripts ?? '' }}

</body>
</html>
