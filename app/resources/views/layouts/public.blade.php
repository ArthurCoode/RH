@php
    $title ??= config('app.name');
    $description ??= null;
    $canonical ??= null;
    $ogImage ??= null;
    $jsonLd ??= null;
    $navLink = 'rounded-md px-3 py-2 text-ink-muted transition-colors hover:text-ink focus-visible:outline-2 focus-visible:outline-forest-700';
@endphp
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth motion-reduce:scroll-auto">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>{{ $title }}</title>

        @if ($description)
            <meta name="description" content="{{ $description }}" />
        @endif
        <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1" />
        @if ($canonical)
            <link rel="canonical" href="{{ $canonical }}" />
        @endif

        <meta property="og:type" content="website" />
        <meta property="og:locale" content="pt_BR" />
        <meta property="og:site_name" content="{{ config('app.name') }}" />
        <meta property="og:title" content="{{ $title }}" />
        @if ($description)
            <meta property="og:description" content="{{ $description }}" />
        @endif
        @if ($canonical)
            <meta property="og:url" content="{{ $canonical }}" />
        @endif
        @if ($ogImage)
            <meta property="og:image" content="{{ $ogImage }}" />
            <meta property="og:image:width" content="1200" />
            <meta property="og:image:height" content="630" />
            <meta property="og:image:alt" content="Calculadora da escala 5x2 do RH na Mão" />
            <meta name="twitter:card" content="summary_large_image" />
            <meta name="twitter:image" content="{{ $ogImage }}" />
        @else
            <meta name="twitter:card" content="summary" />
        @endif
        <meta name="theme-color" content="#0f5c4d" />

        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @if ($jsonLd)
            <script type="application/ld+json">{!! $jsonLd !!}</script>
        @endif

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-paper font-sans text-ink antialiased">
        <a href="#conteudo" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-surface focus:px-4 focus:py-2 focus:shadow">
            Pular para o conteúdo
        </a>

        <header class="sticky top-0 z-40 border-b border-line bg-paper/90 backdrop-blur-sm">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <a href="{{ route('diagnostic') }}" class="flex items-center gap-2 rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-forest-700">
                    <x-brand-mark class="size-8" />
                    <span class="whitespace-nowrap font-display text-lg font-bold tracking-tight text-forest-900">RH na Mão</span>
                </a>

                <nav aria-label="Seções" class="hidden items-center text-sm font-medium lg:flex">
                    <a href="#diagnostico" class="{{ $navLink }}">Calculadora</a>
                    <a href="#como-funciona" class="{{ $navLink }}">Como funciona</a>
                    <a href="#recursos" class="{{ $navLink }}">Recursos</a>
                    <a href="#perguntas" class="{{ $navLink }}">Perguntas</a>
                </nav>

                <nav aria-label="Conta" class="flex items-center gap-1 text-sm font-medium sm:gap-2">
                    <a href="{{ route('login') }}" class="{{ $navLink }} whitespace-nowrap">Entrar</a>
                    <a href="{{ route('register') }}" class="rh-press whitespace-nowrap rounded-md bg-forest-700 px-3 py-2 text-white hover:bg-forest-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700">Criar conta<span class="hidden sm:inline"> grátis</span></a>
                </nav>
            </div>
        </header>

        <main id="conteudo">
            {{ $slot }}
        </main>

        <footer class="border-t border-line">
            <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 text-sm text-ink-muted sm:px-6 md:grid-cols-[2fr_1fr]">
                <div class="space-y-3">
                    <p class="flex items-center gap-2 font-display text-base font-bold text-forest-900">
                        <x-brand-mark class="size-6" /> RH na Mão
                    </p>
                    <p class="max-w-xl">Escala 5x2 pronta, dentro das regras e no celular da equipe. Feito para pequenos negócios brasileiros.</p>
                    <p class="max-w-xl text-xs">
                        Ferramenta de planejamento. Não é orientação jurídica, trabalhista ou contábil.
                        As regras de jornada devem ser confirmadas com seu contador e conforme a convenção coletiva da sua categoria.
                    </p>
                </div>
                <nav aria-label="Rodapé" class="flex flex-col gap-2">
                    <a href="{{ route('diagnostic') }}#diagnostico" class="hover:text-ink">Calculadora 5x2</a>
                    <a href="{{ route('register') }}" class="hover:text-ink">Criar conta grátis</a>
                    <a href="{{ route('login') }}" class="hover:text-ink">Entrar</a>
                </nav>
            </div>
        </footer>
    </body>
</html>
