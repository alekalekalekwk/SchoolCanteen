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
        $redirectTo = route(auth()->user()->homeRouteName(), absolute: false);
        $this->redirect($redirectTo, navigate: true);
    }
}; ?>

<div class="flex min-h-screen flex-col items-center justify-center border-t-4 border-sun bg-surface-subtle px-4 py-12">
    <div class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <p class="inline-flex items-center gap-2 font-heading text-3xl font-bold tracking-tight text-accent"><span class="h-3 w-3 rounded-full bg-sun" aria-hidden="true"></span>Kantin Kita</p>
            <p class="mt-1 text-sm text-ink-muted">Pesan makanan kantin sebelum istirahat, ambil tanpa antre.</p>
        </div>

        <x-card class="p-6 sm:p-8">
            <h1 class="text-lg font-semibold text-ink">Masuk</h1>
            <p class="mt-1 text-sm text-ink-muted">Pakai email dan password dari admin sekolah.</p>

            <x-auth-session-status class="mt-4" :status="session('status')" />

            <form wire:submit="login" class="mt-6 space-y-4">
                <div>
                    <label for="email" class="field-label">Email</label>
                    <input wire:model="form.email" id="email" type="email" required autofocus autocomplete="username"
                           placeholder="nama@kantin.com" class="field" />
                    <x-input-error :messages="$errors->get('form.email')" class="mt-1 text-xs text-danger" />
                </div>

                <div>
                    <div class="mb-1 flex items-baseline justify-between">
                        <label for="password" class="text-sm font-medium text-ink-muted">Password</label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" wire:navigate class="text-xs text-ink-faint hover:text-ink hover:underline">Lupa password?</a>
                        @endif
                    </div>
                    <input wire:model="form.password" id="password" type="password" required autocomplete="current-password" class="field" />
                    <x-input-error :messages="$errors->get('form.password')" class="mt-1 text-xs text-danger" />
                </div>

                <label for="remember" class="flex items-center gap-2 text-sm text-ink-muted">
                    <input wire:model="form.remember" id="remember" type="checkbox" class="h-4 w-4 rounded border-line-strong text-accent focus:ring-accent/30">
                    Ingat saya
                </label>

                <x-button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="login">
                    <span wire:loading.remove wire:target="login">Masuk</span>
                    <span wire:loading wire:target="login">Memeriksa...</span>
                </x-button>
            </form>
        </x-card>

        <p class="mt-6 text-center text-xs text-ink-faint">Belum punya akun? Minta ke admin kantin sekolah.</p>
    </div>
</div>
