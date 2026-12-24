<!DOCTYPE html>
<html lang="de-CH">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="content-language" content="de-CH">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="EduKSX-Planner – Jahreskalender und Jahresplanung der Schule.">
        {{-- Suchmaschinen: nur öffentliche Seiten in der Produktion --}}
        <meta name="robots" content="{{ \EduKSX\Core\Http\SearchIndex::meta(request()) }}">

        {{-- Icon und Web-Manifest: Dateien aus @eduksx/ui, erzeugt von scripts/eduksx-icons.mjs --}}
        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="apple-mobile-web-app-title" content="Planner">
        <meta name="theme-color" content="#222222">
        <meta name="referrer" content="strict-origin-when-cross-origin">

        {{-- Farbschema und Kontrast vor dem ersten Zeichnen, wörtlich `colorSchemeInitScript()` aus @eduksx/ui --}}
        @include('partials.color-scheme')

        {{-- Laufende Version für den Hinweis «Neue Version verfügbar»; Vergleich mit /version.json --}}
        @php($appVersion = \App\Support\AppVersion::current())
        <meta name="planner-version" content="{{ $appVersion['version'] }}" data-stage="{{ $appVersion['stage'] }}" data-build="{{ $appVersion['build'] ?? '' }}">

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body class="bg-background font-sans text-foreground antialiased">
        <div id="neue-version"></div>
        <x-inertia::app />
    </body>
</html>
