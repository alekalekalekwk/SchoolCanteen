<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    public function login(): void
    {
        $this->validate();
        $this->form->authenticate();
        Session::regenerate();
        $user = \Illuminate\Support\Facades\Auth::user();
        $redirectTo = match ($user->role) {
            'penjual' => route('penjual.orders', absolute: false),
            'admin'   => route('admin.dashboard', absolute: false),
            'kokurikuler' => route('kokurikuler.record', absolute: false),
            default   => route('dashboard', absolute: false),
        };
        $this->redirect($redirectTo, navigate: true);
    }
}; ?>

<div class="min-h-screen grid grid-cols-1 lg:grid-cols-2 bg-white">
    {{-- Left column: Branding with solid brand-blue & clean inline SVG canteen illustrations --}}
    <div class="relative min-h-[320px] lg:min-h-screen flex items-center justify-center p-8 lg:p-12 overflow-hidden bg-gradient-to-br from-[#3C8DB3] to-[#1B3A4B]">
        {{-- SVG Dot-Grid Pattern over gradient --}}
        <svg class="absolute inset-0 w-full h-full pointer-events-none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="dot-grid" width="45" height="45" patternUnits="userSpaceOnUse">
                    <circle cx="22.5" cy="22.5" r="2" fill="#FBF3E4" fill-opacity="0.12" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#dot-grid)" />
        </svg>

        {{-- Branding Text Content (Sharp & High Contrast) --}}
        <div class="relative z-10 max-w-md text-center lg:text-left text-white space-y-4">
            <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-white text-xs font-sans tracking-wide">
                Akun dibuatkan oleh Admin Sekolah
            </span>
            <h1 class="text-4xl lg:text-5xl font-bold font-heading tracking-tight text-white">
                Kantin Kita
            </h1>
            <p class="text-base lg:text-lg text-white/90 font-sans leading-relaxed">
                Sistem pre-order makanan dan minuman kantin sekolah. Pesan lebih awal, kurangi antrean istirahat.
            </p>
        </div>
    </div>

    {{-- Right column: Standard white Card login form --}}
    <div class="flex items-center justify-center p-6 sm:p-10 lg:p-16 bg-[#FAFAFA]">
        <div class="w-full max-w-md">
            <x-card class="p-8 sm:p-10 bg-white">
                <div class="mb-8">
                    <h2 class="text-2xl font-bold font-heading text-black">
                        Masuk ke Akun
                    </h2>
                    <p class="text-sm text-gray-500 font-sans mt-1">
                        Masukkan email dan password yang diberikan pengelola kantin.
                    </p>
                </div>

                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form wire:submit="login" class="space-y-5">
                    {{-- Email --}}
                    <div>
                        <label for="email" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5 font-sans">
                            Email
                        </label>
                        <input wire:model="form.email"
                               id="email"
                               type="email"
                               required
                               autofocus
                               autocomplete="username"
                               placeholder="nama@kantin.com"
                               class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm font-sans text-black focus:outline-none focus:border-[#F4782A] transition-colors" />
                        <x-input-error :messages="$errors->get('form.email')" class="mt-1 text-xs text-[#A63D2F]" />
                    </div>

                    {{-- Password --}}
                    <div>
                        <label for="password" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1.5 font-sans">
                            Password
                        </label>
                        <input wire:model="form.password"
                               id="password"
                               type="password"
                               required
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm font-sans text-black focus:outline-none focus:border-[#F4782A] transition-colors" />
                        <x-input-error :messages="$errors->get('form.password')" class="mt-1 text-xs text-[#A63D2F]" />
                    </div>

                    {{-- Submit button --}}
                    <div class="pt-2">
                        <x-button variant="primary" type="submit" class="w-full justify-center py-3 text-base">
                            Masuk Sekarang
                        </x-button>
                    </div>

                    {{-- Forgot password link --}}
                    @if (Route::has('password.request'))
                        <div class="text-center pt-2">
                            <a href="{{ route('password.request') }}"
                               wire:navigate
                               class="text-xs text-gray-500 hover:text-[#F4782A] font-sans transition-colors">
                                Lupa password?
                            </a>
                        </div>
                    @endif
                </form>
            </x-card>
        </div>
    </div>
</div>
