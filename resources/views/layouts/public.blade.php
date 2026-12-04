<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — URBANRA @else URBANRA — {{ __('public.brand.description') }}@endif</title>
    <meta name="description" content="@yield('meta_description', __('public.brand.description'))">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ __('public.brand.name') }}">
    <meta property="og:title" content="@yield('title', __('public.brand.name'))">
    <meta property="og:description" content="@yield('meta_description', __('public.brand.description'))">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
    @endif
    @hasSection('canonical')
        <link rel="canonical" href="@yield('canonical')">
    @endif
    <script>
        document.documentElement.classList.add('js');
        (() => {
            try {
                const savedTheme = localStorage.getItem('theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.classList.toggle('dark', savedTheme ? savedTheme === 'dark' : prefersDark);
            } catch {
                document.documentElement.classList.toggle('dark', window.matchMedia('(prefers-color-scheme: dark)').matches);
            }
        })();
    </script>
    <link rel="preload" href="{{ asset('fonts/archivo-latin-var.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-dvh bg-background font-sans text-foreground antialiased">
    @hasSection('minimal_chrome')
        @include('partials.checkout-header')
    @else
        @include('partials.site-header')
    @endif

    <main id="main" tabindex="-1" class="focus:outline-none">
        @yield('content')
    </main>

    @sectionMissing('minimal_chrome')
        @include('partials.site-footer')
    @endif
</body>
</html>
