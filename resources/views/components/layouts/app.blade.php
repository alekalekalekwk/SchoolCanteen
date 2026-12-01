<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>Kantin Kita</title>
</head>
<body class="min-h-screen bg-surface text-ink antialiased">
    @auth
        @php
            $role = auth()->user()->role;

            $navs = match ($role) {
                'pembeli' => [
                    ['route' => 'dashboard', 'label' => 'Booth', 'icon' => 'store'],
                    ['route' => 'orders.history', 'label' => 'Pesanan Saya', 'icon' => 'receipt'],
                ],
                'penjual' => [
                    ['route' => 'penjual.orders', 'label' => 'Order Masuk', 'icon' => 'inbox'],
                    ['route' => 'penjual.stock', 'label' => 'Kelola Stok', 'icon' => 'box'],
                ],
                'admin' => [
                    ['route' => 'admin.dashboard', 'label' => 'Laporan', 'icon' => 'flag'],
                    ['route' => 'admin.sales', 'label' => 'Rekap Penjualan', 'icon' => 'chart'],
                    ['route' => 'admin.booths', 'label' => 'Kelola Booth', 'icon' => 'store'],
                    ['route' => 'admin.users', 'label' => 'Kelola Siswa', 'icon' => 'users'],
                    ['route' => 'admin.schedules', 'label' => 'Jadwal Ambil', 'icon' => 'clock'],
                ],
                'kokurikuler' => [
                    ['route' => 'kokurikuler.record', 'label' => 'Catat Jualan', 'icon' => 'clipboard'],
                ],
                default => [],
            };

            $roleLabel = match ($role) {
                'pembeli' => 'Siswa',
                'penjual' => 'Penjual',
                'admin' => 'Admin',
                'kokurikuler' => 'Kokurikuler',
                default => ucfirst((string) $role),
            };

            // Back-office roles get a document-style sidebar; buyers and sellers keep a compact top bar.
            $useSidebar = in_array($role, ['admin', 'kokurikuler'], true);

            $icons = [
                'store' => 'M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6',
                'receipt' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6',
                'inbox' => 'M3 13l3-8h12l3 8M3 13v6h18v-6M3 13h5l1 3h6l1-3h5',
                'box' => 'M21 8l-9-5-9 5 9 5 9-5Zm0 0v8l-9 5m0-8v8m-9-13v8l9 5',
                'flag' => 'M5 21V4m0 0h11l-2 4 2 4H5',
                'chart' => 'M4 20h16M7 16v-5m5 5V7m5 9v-3',
                'users' => 'M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm13 9v-1a4 4 0 0 0-3-3.9M16 4.1a3 3 0 0 1 0 5.8',
                'clock' => 'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                'clipboard' => 'M9 4h6m-6 0a1 1 0 0 0-1 1v1h8V5a1 1 0 0 0-1-1M9 4H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2M9 12h6m-6 4h4',
            ];
        @endphp

        <div x-data="{ menuOpen: false }" class="{{ $useSidebar ? 'lg:flex' : '' }}">
            {{-- Bar atas: selalu tampil di HP, dan jadi navigasi utama untuk siswa/penjual di layar lebar --}}
            <header class="sticky top-0 z-30 border-b border-line bg-surface/95 backdrop-blur {{ $useSidebar ? 'lg:hidden' : '' }}">
                <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                    <div class="flex items-center gap-6">
                        <a href="{{ isset($navs[0]) ? route($navs[0]['route']) : route('profile') }}" wire:navigate class="flex items-center gap-2 font-heading text-lg font-bold tracking-tight text-accent"><span class="h-2.5 w-2.5 rounded-full bg-sun" aria-hidden="true"></span>Kantin Kita</a>

                        @unless ($useSidebar)
                            <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                                @foreach ($navs as $nav)
                                    @php $active = request()->routeIs($nav['route']); @endphp
                                    <a href="{{ route($nav['route']) }}" wire:navigate @if ($active) aria-current="page" @endif
                                       class="rounded-md px-3 py-1.5 text-sm font-medium transition-colors {{ $active ? 'bg-accent-soft text-accent-hover' : 'text-ink-muted hover:bg-surface-hover hover:text-ink' }}">
                                        {{ $nav['label'] }}
                                    </a>
                                @endforeach
                            </nav>
                        @endunless
                    </div>

                    <div class="flex items-center gap-2">
                        @unless ($useSidebar)
                            <div class="hidden items-center gap-3 md:flex">
                                <span class="text-sm text-ink-muted">{{ auth()->user()->name }}</span>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-button variant="ghost" size="sm" type="submit">Keluar</x-button>
                                </form>
                            </div>
                        @endunless

                        <button type="button" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen.toString()" aria-controls="mobile-menu"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-md text-ink-muted hover:bg-surface-hover {{ $useSidebar ? '' : 'md:hidden' }}">
                            <span class="sr-only">Buka menu</span>
                            <svg x-show="!menuOpen" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" /></svg>
                            <svg x-show="menuOpen" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18" /></svg>
                        </button>
                    </div>
                </div>

                {{-- Menu HP --}}
                <div id="mobile-menu" x-show="menuOpen" x-cloak @click.outside="menuOpen = false" class="border-t border-line bg-surface px-4 pb-4 pt-2 {{ $useSidebar ? '' : 'md:hidden' }}">
                    <nav class="flex flex-col gap-0.5" aria-label="Navigasi utama">
                        @foreach ($navs as $nav)
                            @php $active = request()->routeIs($nav['route']); @endphp
                            <a href="{{ route($nav['route']) }}" wire:navigate @if ($active) aria-current="page" @endif
                               class="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium {{ $active ? 'bg-accent-soft text-accent-hover' : 'text-ink-muted hover:bg-surface-hover' }}">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icons[$nav['icon']] }}" /></svg>
                                {{ $nav['label'] }}
                            </a>
                        @endforeach
                    </nav>
                    <div class="mt-3 flex items-center justify-between border-t border-line pt-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-ink">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-ink-faint">{{ $roleLabel }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-button variant="secondary" size="sm" type="submit">Keluar</x-button>
                        </form>
                    </div>
                </div>
            </header>

            {{-- Sidebar ala Notion untuk admin dan kokurikuler (layar lebar) --}}
            @if ($useSidebar)
                <aside class="sticky top-0 hidden h-screen w-60 shrink-0 flex-col border-r border-line bg-surface-subtle lg:flex">
                    <div class="border-t-4 border-sun px-4 pb-3 pt-5">
                        <p class="font-heading text-lg font-bold tracking-tight text-accent">Kantin Kita</p>
                        <p class="text-xs text-ink-faint">{{ $roleLabel }}</p>
                    </div>

                    <nav class="flex flex-1 flex-col gap-0.5 px-2 py-2" aria-label="Navigasi utama">
                        @foreach ($navs as $nav)
                            @php $active = request()->routeIs($nav['route']); @endphp
                            <a href="{{ route($nav['route']) }}" wire:navigate @if ($active) aria-current="page" @endif
                               class="flex items-center gap-2.5 rounded-md px-2.5 py-1.5 text-sm transition-colors {{ $active ? 'bg-accent-soft font-medium text-accent-hover' : 'text-ink-muted hover:bg-surface-hover hover:text-ink' }}">
                                <svg class="h-4 w-4 shrink-0 {{ $active ? 'text-accent' : '' }}" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icons[$nav['icon']] }}" /></svg>
                                {{ $nav['label'] }}
                            </a>
                        @endforeach
                    </nav>

                    <div class="border-t border-line px-4 py-3">
                        <p class="truncate text-sm font-medium text-ink">{{ auth()->user()->name }}</p>
                        <form method="POST" action="{{ route('logout') }}" class="mt-1">
                            @csrf
                            <button type="submit" class="text-xs text-ink-faint hover:text-ink hover:underline">Keluar</button>
                        </form>
                    </div>
                </aside>
            @endif

            <main class="min-w-0 flex-1">
                <div class="mx-auto px-4 py-6 sm:px-6 sm:py-8 {{ $useSidebar ? 'max-w-5xl lg:px-10 lg:py-10' : 'max-w-6xl' }}">
                    {{ $slot }}
                </div>
            </main>
        </div>
    @else
        <main class="mx-auto max-w-6xl px-4 py-8">
            {{ $slot }}
        </main>
    @endauth
</body>
</html>
