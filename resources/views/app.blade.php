<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#f8f2f0">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="description" content="Finanças de vocês em um só lugar: uma pessoa lança, a outra aprova, e as duas acompanham saldo e metas.">

        <title inertia>{{ config('app.name', 'SyncFinance') }}</title>

        <!-- Favicon -->
        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/icone-apple-180.png">
        <link rel="manifest" href="/manifest.json">

        <!-- Aplica o tema antes da primeira pintura: o da conta (mesma regra do accountTheme.js) ou o do navegador (themeManager.js) -->
        <script>
            (function () {
                var theme, scheme;
                try {
                    theme = localStorage.getItem('theme');
                    scheme = localStorage.getItem('colorScheme');
                } catch (e) {}
                scheme = { feminine: 'rosa', masculine: 'azul' }[scheme] || scheme;
                var account = /^(light|dark)(?:-(marca|rosa|azul))?$/.exec({{ Js::from(data_get($page, 'props.auth.user.theme_preference')) }} || '');
                if (account) {
                    theme = account[1];
                    scheme = account[2] || scheme;
                }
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
