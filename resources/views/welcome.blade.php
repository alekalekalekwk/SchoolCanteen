@php
    $homeRoute = auth()->user()?->homeRouteName();
@endphp

<x-guest-layout>
    <div class="flex min-h-screen flex-col bg-surface-subtle">
        <header class="mx-auto flex w-full max-w-5xl items-center justify-between px-4 py-5 sm:px-6">
            <span class="text-base font-semibold tracking-tight text-ink">Kantin Kita</span>
            @if ($homeRoute)
                <a href="{{ route($homeRoute) }}" class="text-sm font-medium text-ink-muted hover:text-ink">Buka aplikasi</a>
            @else
                <a href="{{ route('login') }}" class="text-sm font-medium text-ink-muted hover:text-ink">Masuk</a>
            @endif
        </header>

        <main class="mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center px-4 pb-24 sm:px-6">
            <h1 class="max-w-2xl text-4xl font-semibold tracking-tight text-ink sm:text-5xl">Pesan makanan kantin sebelum bel istirahat.</h1>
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
