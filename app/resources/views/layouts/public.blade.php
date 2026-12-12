@php
    $title ??= config('app.name');
    $description ??= null;
    $canonical ??= null;
    $jsonLd ??= null;
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>{{ $title }}</title>

        @if ($description)
            <meta name="description" content="{{ $description }}" />
        @endif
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
        <meta name="twitter:card" content="summary" />
        <meta name="theme-color" content="#0f5c4d" />

        <link rel="icon" href="/favicon.ico" sizes="any">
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

        <header class="border-b border-line bg-paper/90">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
                <a href="{{ route('diagnostic') }}" class="flex items-center gap-2 rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-forest-700">
                    <x-brand-mark class="size-8" />
                    <span class="font-display text-lg font-bold tracking-tight text-forest-900">RH na Mão</span>
                </a>

                <nav aria-label="Conta" class="flex items-center gap-1 text-sm font-medium sm:gap-3">
                    <a href="{{ route('login') }}" class="rounded-md px-3 py-2 text-ink-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-forest-700">Entrar</a>
                    <a href="{{ route('register') }}" class="rh-press rounded-md bg-forest-700 px-3 py-2 text-white hover:bg-forest-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700">Criar conta grátis</a>
                </nav>
            </div>
        </header>

        <main id="conteudo">
            {{ $slot }}
        </main>

        <footer class="mt-24 border-t border-line">
            <div class="mx-auto max-w-6xl space-y-2 px-4 py-10 text-sm text-ink-muted sm:px-6">
                <p class="font-display font-semibold text-ink">RH na Mão</p>
                <p class="max-w-3xl">
                    Ferramenta de planejamento. Não é orientação jurídica, trabalhista ou contábil.
                    As regras de jornada devem ser confirmadas com seu contador e conforme a convenção coletiva da sua categoria.
                </p>
            </div>
        </footer>
    </body>
</html>
