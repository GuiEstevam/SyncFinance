<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#f8f2f0">
        <meta name="mobile-web-app-capable" content="yes">

        <title inertia>{{ config('app.name', 'SyncFinance') }}</title>

        <!-- Favicon -->
        <link rel="icon" href="/favicon.ico" type="image/x-icon">
        <link rel="manifest" href="/manifest.json">

        <!-- Aplica o tema salvo antes da primeira pintura (mesma regra do themeManager.js) -->
        <script>
            (function () {
                var theme, scheme;
                try {
                    theme = localStorage.getItem('theme');
                    scheme = localStorage.getItem('colorScheme');
                } catch (e) {}
                scheme = { feminine: 'rosa', masculine: 'azul' }[scheme] || scheme;
                document.documentElement.setAttribute('data-theme', theme || 'light');
                document.documentElement.setAttribute('data-color-scheme', scheme === 'rosa' || scheme === 'azul' ? scheme : 'marca');
            })();
        </script>

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
