@extends('layouts.auth')

@section('title', 'Lupa Password | Komsel Care')

@section('content')
    <section class="panel w-full max-w-[460px] p-8 sm:p-10">
        <div class="mx-auto w-full max-w-sm">
            <div class="inline-flex rounded-full border border-white/70 bg-white/80 px-3 py-1 text-xs font-semibold uppercase tracking-[0.24em] text-[var(--color-brand-500)] shadow-sm shadow-stone-200/50">
                Komsel Care
            </div>

            <h1 class="mt-6 text-3xl font-semibold tracking-tight text-stone-900">Lupa password</h1>
            <p class="mt-3 text-sm leading-6 text-stone-600">
                Masukkan email akun Anda. Kami akan membuatkan link untuk mengatur ulang password.
            </p>

            @if (session('success'))
                <div class="mt-6 rounded-3xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" placeholder="nama@komsel.com" required autofocus>
                    @error('email')
                        <p class="hint text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full justify-center py-3">Kirim link reset</button>
            </form>

            <div class="mt-6 text-center text-sm text-stone-600">
                <a href="{{ route('login') }}" class="font-medium text-[var(--color-accent-700)] transition hover:text-[var(--color-accent-500)]">
                    Kembali ke login
                </a>
            </div>
        </div>
    </section>
@endsection
