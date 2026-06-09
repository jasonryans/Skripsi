@extends('layouts.auth')

@section('title', 'Reset Password | Komsel Care')

@section('content')
    <section class="panel w-full max-w-[460px] p-8 sm:p-10">
        <div class="mx-auto w-full max-w-sm">
            <div class="inline-flex rounded-full border border-white/70 bg-white/80 px-3 py-1 text-xs font-semibold uppercase tracking-[0.24em] text-[var(--color-brand-500)] shadow-sm shadow-stone-200/50">
                Komsel Care
            </div>

            <h1 class="mt-6 text-3xl font-semibold tracking-tight text-stone-900">Atur password baru</h1>
            <p class="mt-3 text-sm leading-6 text-stone-600">
                Masukkan password baru untuk akun Anda, lalu login kembali seperti biasa.
            </p>

            <form action="{{ route('password.update') }}" method="POST" class="mt-8 space-y-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" class="input" placeholder="nama@komsel.com" required autofocus>
                    @error('email')
                        <p class="hint text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="label">Password baru</label>
                    <input id="password" name="password" type="password" class="input" placeholder="Minimal 8 karakter" required>
                    @error('password')
                        <p class="hint text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="label">Konfirmasi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="input" placeholder="Ulangi password baru" required>
                </div>

                <button type="submit" class="btn-primary w-full justify-center py-3">Simpan password baru</button>
            </form>
        </div>
    </section>
@endsection
