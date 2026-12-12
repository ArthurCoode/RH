<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-paper font-sans text-ink antialiased">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="flex w-full max-w-sm flex-col gap-6">
                <a href="{{ route('home') }}" class="flex items-center justify-center gap-2 rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-forest-700">
                    <x-brand-mark class="size-9" />
                    <span class="font-display text-xl font-bold tracking-tight text-forest-900">{{ config('app.name') }}</span>
                </a>
                <div class="flex flex-col gap-6 rounded-2xl border border-line bg-surface p-6 shadow-[0_12px_32px_-20px_rgba(15,92,77,0.3)] sm:p-8">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
