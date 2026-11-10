@extends('layouts.app')

@section('title', 'Detail Pengguna')
@section('page_heading', 'Detail Pengguna')
@section('page_subtitle', 'Ringkasan profil, komsel terkait, wajah terdaftar, dan riwayat kehadiran.')

@section('content')
    <div class="grid gap-6 lg:grid-cols-[0.8fr_1.2fr]">
        <section class="panel p-4 sm:p-6">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 items-center justify-center rounded-full bg-stone-200 text-xl font-semibold text-stone-700">
                    {{ strtoupper(substr($user->nama, 0, 1)) }}
                </div>
                <div>
                    <h2 class="text-xl font-semibold text-stone-900">{{ $user->nama }}</h2>
                    <p class="text-sm text-stone-500">{{ $user->email }}</p>
                </div>
            </div>

            <div class="mt-6 space-y-4 text-sm text-stone-700">
                <div class="flex items-center justify-between">
                    <span>Role</span>
                    <x-status-badge :value="$user->role" />
                </div>
                <div class="flex items-center justify-between">
                    <span>Status</span>
                    <x-status-badge :value="$user->status" />
                </div>
                <div class="flex items-center justify-between">
                    <span>Phone</span>
                    <span>{{ $user->phone_number ?: '-' }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span>Jumlah wajah</span>
                    <span>{{ $user->faces->count() }}</span>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('admin.users.edit', $user) }}" class="btn-primary">Edit Pengguna</a>
                <a href="{{ route('admin.users.index') }}" class="btn-secondary">Kembali</a>
            </div>
        </section>

        <div class="space-y-6">
            <section class="panel p-4 sm:p-6">
                <h2 class="text-lg font-semibold text-stone-900">Komsel Terkait</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    @forelse ($user->komsels as $komsel)
                        <span class="rounded-full bg-stone-100 px-3 py-2 text-sm text-stone-700">{{ $komsel->nama_komsel }}</span>
                    @empty
                        <p class="text-sm text-stone-500">Belum terhubung ke komsel.</p>
                    @endforelse
                </div>
            </section>

            <section class="panel overflow-hidden">
                <div class="border-b border-stone-200 px-6 py-4">
                    <h2 class="text-lg font-semibold text-stone-900">Riwayat Kehadiran Terbaru</h2>
                </div>
                <div class="divide-y divide-stone-100">
                    @forelse ($user->kehadirans->sortByDesc('created_at')->take(8) as $kehadiran)
                        <div class="px-6 py-4">
                            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                                <div>
                                    <p class="font-medium text-stone-900">{{ $kehadiran->pertemuan->topik_firman ?? 'Pertemuan' }}</p>
                                    <p class="mt-1 text-sm text-stone-500">{{ optional($kehadiran->pertemuan)->tanggal?->translatedFormat('d M Y') ?? '-' }}</p>
                                </div>
                                <x-status-badge :value="$kehadiran->status_kehadiran" />
                            </div>
                        </div>
                    @empty
                        <p class="px-4 sm:px-6 py-6 text-sm text-stone-500">Belum ada riwayat kehadiran.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
