<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <script>
            (() => {
                let mode = 'system';
                try {
                    const savedMode = localStorage.getItem('app-theme');
                    if (['light', 'dark', 'system'].includes(savedMode)) mode = savedMode;
                } catch (error) {
                    console.error('Unable to read the theme preference from local storage.', error);
                }

                const dark = mode === 'dark'
                    || (mode === 'system'
                        && typeof window.matchMedia === 'function'
                        && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
                document.documentElement.dataset.theme = dark ? 'dark' : 'light';
                document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
            })();
        </script>

        <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
<link rel="icon" type="image/svg+xml" href="/favicon.svg" />
<link rel="shortcut icon" href="/favicon.ico" />
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
<link rel="manifest" href="/site.webmanifest" />
        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:300,400,500,600,700&display=swap" rel="stylesheet" />
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
        <!-- Scripts -->
        @routes
        <style>@layer tailwind-base, primereact, tailwind-utilities;</style>
        <meta id="primereact-theme-insertion-point">
        @viteReactRefresh
        @vite('resources/js/app.jsx')
        {{-- Prefer page-specific SSR metadata. Keep a fallback when SSR omits it. --}}
        @php(ob_start())
        @inertiaHead
        @php($pageHead = ob_get_clean())
        @unless(str_contains($pageHead, '<title'))
            <title inertia>Nested Nurturers</title>
        @endunless
        @unless(str_contains($pageHead, 'name="description"'))
            <meta inertia="fallback-description" name="description" content="Nested Nurturers provides compassionate prenatal, birth, and postpartum doula support in the Bay Area, California, helping families feel supported, confident, and cared for through pregnancy and early parenthood.">
        @endunless
        {!! $pageHead !!}
    </head>
    <body class="font-sans antialiased ">
        @inertia
    </body>
    <script src="https://elfsightcdn.com/platform.js" async></script>
</html>
