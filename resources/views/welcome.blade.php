@php
    $homeRoute = auth()->user()?->homeRouteName();
@endphp

<x-guest-layout>
    <div class="flex min-h-screen flex-col border-t-4 border-sun bg-surface-subtle">
        <header class="mx-auto flex w-full max-w-5xl items-center justify-between px-4 py-5 sm:px-6">
            <span class="inline-flex items-center gap-2 font-heading text-lg font-bold tracking-tight text-accent"><span class="h-2.5 w-2.5 rounded-full bg-sun" aria-hidden="true"></span>Kantin Kita</span>
            @if ($homeRoute)
                <a href="{{ route($homeRoute) }}" class="text-sm font-medium text-ink-muted hover:text-ink">Buka aplikasi</a>
            @else
                <a href="{{ route('login') }}" class="text-sm font-medium text-ink-muted hover:text-ink">Masuk</a>
            @endif
        </header>

        <main class="mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center px-4 pb-24 sm:px-6">
            <div x-data x-deal data-bob class="mb-8 flex items-end gap-2 pt-4" aria-hidden="true">
                <span data-deal class="h-10 w-16 rounded-lg bg-tray-tomato"></span>
                <span data-deal class="h-14 w-12 rounded-lg bg-tray-mustard"></span>
                <span data-deal class="h-8 w-20 rounded-lg bg-tray-teal"></span>
                <span data-deal class="h-12 w-14 rounded-lg bg-tray-leaf"></span>
                <span data-deal class="h-9 w-10 rounded-lg bg-tray-plum"></span>
                <span data-deal class="h-11 w-16 rounded-lg bg-tray-sky"></span>
            </div>
            <h1 class="max-w-3xl text-5xl font-bold leading-[1.05] tracking-tight text-ink sm:text-7xl">Pesan makanan kantin sebelum bel istirahat.</h1>
            <p class="mt-4 max-w-xl text-lg text-ink-muted">
                Pilih menu dari booth kantin sekolah, tentukan jam ambil, lalu ambil pesananmu tanpa ikut antre panjang.
            </p>
            <div class="mt-8">
                <a href="{{ $homeRoute ? route($homeRoute) : route('login') }}"
                   class="inline-flex items-center rounded-md bg-accent px-5 py-3 text-base font-medium text-white hover:bg-accent-hover">
                    {{ $homeRoute ? 'Buka aplikasi' : 'Masuk untuk memesan' }}
                </a>
            </div>
            <p class="mt-4 text-sm text-ink-faint">Akun siswa dan penjual dibuat oleh admin sekolah.</p>
        </main>
    </div>
</x-guest-layout>
