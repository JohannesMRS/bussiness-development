<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">

        <title>@hasSection('title')@yield('title') — KLASO @else KLASO @endif</title>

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
    <body class="min-h-dvh bg-background font-sans text-foreground antialiased">
        <div class="grid min-h-dvh lg:grid-cols-2">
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
                {{-- Small screens keep the poster character with a Lime banner (the full stage is desktop only). --}}
                <div data-auth-banner aria-hidden="true" class="relative -mx-4 mt-6 overflow-hidden bg-lime text-asphalt sm:-mx-10 lg:hidden">
                    <p class="font-display px-4 py-3 text-[clamp(4rem,24vw,7rem)] sm:px-10">@yield('stage_word', __('public.brand.name'))</p>
                </div>
                <main id="main" class="auth-form mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10">
                    {{ $slot }}
                </main>
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-2 self-start text-sm text-muted-foreground hover:text-foreground">
                    <x-icon name="chevron-left" class="h-4 w-4" />
                    {{ __('shop.auth.back_home') }}
                </a>
            </div>
            {{-- Poster stage, desktop only and purely decorative: giant word, outline echo, Warm White block, model on an Asphalt strip. --}}
            <aside data-auth-stage aria-hidden="true" class="relative isolate hidden overflow-hidden bg-lime text-asphalt lg:block">
                <p class="font-display absolute -start-[1vw] top-8 z-0 whitespace-nowrap text-[clamp(7rem,15vw,15rem)]">@yield('stage_word', __('public.brand.name'))</p>
                <span class="font-display text-outline absolute -end-[2vw] bottom-[22%] z-0 whitespace-nowrap text-[clamp(5rem,11vw,10rem)]">{{ __('public.brand.name') }}</span>
                <div data-auth-block class="absolute bottom-0 start-[28%] top-[36%] z-[5] w-[36%] bg-warm-white"></div>
                <picture class="absolute bottom-[4.5rem] start-[20%] top-[24%] z-10 w-[52%]">
                    <source type="image/webp" srcset="{{ asset('images/campaign/model-640.webp') }} 640w, {{ asset('images/campaign/model-960.webp') }} 960w" sizes="30vw">
                    <img src="{{ asset('images/campaign/model-960.png') }}" alt="" width="960" height="1553" loading="lazy" decoding="async" class="h-full w-full object-contain object-bottom">
                </picture>
                <div class="absolute bottom-24 start-10 z-20 max-w-[15rem]">
                    <p class="text-base font-bold leading-6">{{ __('shop.auth.side_title') }}</p>
                    <p class="mt-2 text-sm leading-6">{{ __('shop.auth.side_body') }}</p>
                </div>
                <ul class="frame absolute inset-x-0 bottom-0 z-20 grid grid-cols-3 gap-4 bg-background px-8 py-4 text-foreground">
                    @foreach (['payment' => 'shield-check', 'shipping' => 'truck', 'tracking' => 'package'] as $key => $icon)
                        <li class="flex items-center gap-2 text-xs font-semibold"><x-icon :name="$icon" class="h-5 w-5 shrink-0 text-primary" />{{ __('public.home.trust_'.$key.'_title') }}</li>
                    @endforeach
                </ul>
            </aside>
        </div>
    </body>
</html>
