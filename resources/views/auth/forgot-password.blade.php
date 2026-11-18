@extends('layouts.auth')

@section('title', 'Lupa Password | Komsel Care')

@section('content')
    <section class="panel w-full max-w-md p-6 sm:p-8">
        <div class="mx-auto w-full max-w-sm">
            <p class="text-base font-semibold text-stone-900">Komsel Care</p>

            <h1 class="mt-4 text-2xl font-semibold text-stone-900">Lupa password</h1>
            <p class="mt-3 text-sm leading-6 text-stone-600">
                Masukkan email akun Anda. Kami akan membuatkan link untuk mengatur ulang password.
            </p>

            <form action="{{ route('password.email') }}" method="POST" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" placeholder="nama@komsel.com" required autofocus>
                    @error('email')
                        <p class="hint text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full justify-center">Kirim link reset</button>
            </form>

            <div class="mt-6 text-center text-sm text-stone-600">
                <a href="{{ route('login') }}" class="font-medium text-[var(--color-brand-700)] transition hover:text-[var(--color-brand-500)]">
                    Kembali ke login
                </a>
            </div>
        </div>
    </section>
@endsection
