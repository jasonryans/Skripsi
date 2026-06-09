@extends('layouts.auth')

@section('title', 'Login | Komsel Care')

@section('content')
    <section class="panel w-full max-w-[460px] p-8 sm:p-10">
        <div class="mx-auto w-full max-w-sm">
            <div class="inline-flex rounded-full border border-white/70 bg-white/80 px-3 py-1 text-xs font-semibold uppercase tracking-[0.24em] text-[var(--color-brand-500)] shadow-sm shadow-stone-200/50">
                Absensi Komsel
            </div>

            <h1 class="mt-6 text-3xl font-semibold tracking-tight text-stone-900">Masuk ke akun Anda</h1>
            <p class="mt-3 text-sm leading-6 text-stone-600">
                Gunakan email aktif dan password untuk mengakses dashboard sesuai peran Anda.
            </p>

            @if (session('success'))
                <div class="mt-6 rounded-3xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mt-6 rounded-3xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            <form action="{{ route('login.attempt') }}" method="POST" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" placeholder="nama@komsel.com" required autofocus>
                    @error('email')
                        <p class="hint text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" name="password" type="password" class="input" placeholder="Masukkan password" required>
                    @error('password')
                        <p class="hint text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end">
                    <a href="{{ route('password.request') }}" class="text-sm font-medium text-[var(--color-accent-700)] transition hover:text-[var(--color-accent-500)]">
                        Lupa password?
                    </a>
                </div>

                <button type="submit" class="btn-primary w-full justify-center py-3">Masuk</button>
            </form>
        </div>
    </section>
@endsection
