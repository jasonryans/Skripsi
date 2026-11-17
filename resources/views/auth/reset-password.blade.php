@extends('layouts.auth')

@section('title', 'Reset Password | Komsel Care')

@section('content')
    <section class="panel w-full max-w-md p-6 sm:p-8">
        <div class="mx-auto w-full max-w-sm">
            <p class="text-base font-semibold text-stone-900">Komsel Care</p>

            <h1 class="mt-4 text-2xl font-semibold text-stone-900">Atur password baru</h1>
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

                <button type="submit" class="btn-primary w-full justify-center">Simpan password baru</button>
            </form>
        </div>
    </section>
@endsection
