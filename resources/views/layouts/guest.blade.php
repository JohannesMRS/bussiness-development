<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">

        <title>@hasSection('title')@yield('title') — URBANRA @else URBANRA @endif</title>

        <script>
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

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-background font-sans text-foreground antialiased">
        <div class="grid min-h-screen lg:grid-cols-2">
            <div class="flex flex-col px-4 py-6 sm:px-10">
                <header class="flex items-center justify-between gap-4">
                    <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center" aria-label="{{ __('shop.auth.back_home') }}">
                        <x-application-logo class="text-xl" />
                    </a>
                    <div class="flex items-center">
                        <x-theme-toggle :label="__('public.theme.toggle')" />
                        @php($nextLocale = app()->getLocale() === 'id' ? 'en' : 'id')
                        <form method="POST" action="{{ route('locale.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $nextLocale }}">
                            <x-button type="submit" variant="ghost" size="sm" class="min-h-11 uppercase" aria-label="{{ __('public.language.switch') }}">{{ $nextLocale }}</x-button>
                        </form>
                    </div>
                </header>
                <main id="main" class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10">
                    {{ $slot }}
                </main>
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-2 self-start text-sm text-muted-foreground hover:text-foreground">
                    <x-icon name="chevron-left" class="h-4 w-4" />
                    {{ __('shop.auth.back_home') }}
                </a>
            </div>
            {{-- Decorative panel, desktop only. --}}
            <div class="relative hidden overflow-hidden bg-deep lg:block" aria-hidden="true">
                <picture>
                    <source type="image/webp" srcset="{{ asset('images/campaign/hoodie-800.webp') }} 800w, {{ asset('images/campaign/hoodie-1200.webp') }} 1200w" sizes="50vw">
                    <img src="{{ asset('images/campaign/hoodie-1200.jpg') }}" alt="" width="1200" height="1500" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover opacity-70">
                </picture>
                <div class="absolute inset-0 bg-gradient-to-t from-deep via-deep/40 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-12 text-white">
                    <p class="max-w-md font-heading text-4xl font-bold leading-tight">{{ __('shop.auth.side_title') }}</p>
                    <p class="mt-4 max-w-md text-base leading-7 text-white/85">{{ __('shop.auth.side_body') }}</p>
                </div>
            </div>
        </div>
    </body>
</html>
