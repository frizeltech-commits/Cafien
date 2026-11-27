<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Cafien, specialty coffee house with live table seating availability and reservations.">

        <title inertia>{{ config('app.name', 'Cafien') }}</title>

        <!-- Fonts: Fraunces (warm hospitality display serif) + Plus Jakarta Sans (UI & metrics) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fraunces:500,600,700|plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.ts', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-cafien-cream text-cafien-ink selection:bg-cafien-caramel/20 selection:text-cafien-espresso">
        @inertia
    </body>
</html>
