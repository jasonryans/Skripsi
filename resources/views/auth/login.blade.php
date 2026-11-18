@extends('layouts.auth')

@section('title', 'Login | Komsel Care')

@section('content')
    <section class="panel w-full max-w-md p-6 sm:p-8">
        <div class="mx-auto w-full max-w-sm">
            <p class="text-base font-semibold text-stone-900">Komsel Care</p>

            <h1 class="mt-4 text-2xl font-semibold text-stone-900">Masuk</h1>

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
                    <a href="{{ route('password.request') }}" class="text-sm font-medium text-[var(--color-brand-700)] transition hover:text-[var(--color-brand-500)]">
                        Lupa password?
                    </a>
                </div>

                <button type="submit" class="btn-primary w-full justify-center">Masuk</button>
            </form>
        </div>
    </section>
@endsection
