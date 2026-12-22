<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.prefs')
        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <title>{{ config('app.name') }}</title>
        <meta name="description" content="Plan how to cut PVC, aluminium, timber or steel lengths into pieces with the least waste.">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased">
        <div id="app"></div>
    </body>
</html>
