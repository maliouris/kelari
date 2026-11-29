<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Kelari') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen font-sans antialiased bg-base-200 nativephp-safe-area">
    @php
        $tabs = [
            ['label' => 'Home', 'icon' => 'o-home', 'route' => 'home', 'match' => ['home']],
            ['label' => 'Products', 'icon' => 'o-archive-box', 'route' => 'products.index', 'match' => ['products.*']],
            ['label' => 'Calendar', 'icon' => 'o-calendar-days', 'route' => 'calendar', 'match' => ['calendar']],
            ['label' => 'Reminders', 'icon' => 'o-bell', 'route' => 'reminders', 'match' => ['reminders']],
            ['label' => 'Storage', 'icon' => 'o-map-pin', 'route' => 'storage', 'match' => ['storage']],
        ];
        $isDetailPage = request()->routeIs('products.create', 'products.edit');
    @endphp

    {{-- Top bar: back arrow on detail pages, app name elsewhere. --}}
    <header class="sticky top-0 z-10 bg-base-100 border-b border-base-300">
        <div class="relative flex items-center justify-center h-14 px-4">
            @if ($isDetailPage)
                <button type="button" aria-label="Back" class="absolute left-2 p-2"
                    @click="history.length > 1 ? history.back() : Livewire.navigate('{{ route('products.index') }}')">
                    <x-mary-icon name="o-arrow-left" />
                </button>
            @endif
            <a href="{{ route('home') }}" wire:navigate class="text-xl font-extrabold text-primary" aria-label="Home">Kelari</a>
        </div>
    </header>

    <main class="max-w-3xl mx-auto p-4 pb-32">
        {{ $slot }}
    </main>

    <nav aria-label="Main" class="fixed bottom-0 inset-x-0 z-10 bg-base-100 border-t border-base-300" style="padding-bottom: env(safe-area-inset-bottom)">
        <ul class="grid grid-cols-5 max-w-3xl mx-auto">
            @foreach ($tabs as $tab)
                @php($active = request()->routeIs(...$tab['match']))
                <li>
                    <a href="{{ route($tab['route']) }}" wire:navigate @if ($active) aria-current="page" @endif
                       class="flex flex-col items-center justify-center gap-0.5 min-h-16 text-xs {{ $active ? 'text-primary font-bold' : 'text-base-content/70' }} active:bg-base-200">
                        <x-mary-icon :name="$tab['icon']" class="w-6 h-6" />
                        <span>{{ $tab['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <x-mary-toast />

    @livewireScripts
</body>
</html>
