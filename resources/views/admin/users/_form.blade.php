@php
    $isEdit = $user->exists;
@endphp

<div class="grid gap-5 md:grid-cols-2">
    <div>
        <label for="nama" class="label">Nama</label>
        <input id="nama" name="nama" type="text" value="{{ old('nama', $user->nama) }}" class="input" required>
        @error('nama')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="input" required>
        @error('email')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="label">{{ $isEdit ? 'Password Baru (opsional)' : 'Password' }}</label>
        <input id="password" name="password" type="password" class="input" {{ $isEdit ? '' : 'required' }}>
        @error('password')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="phone_number" class="label">Nomor Telepon</label>
        <input id="phone_number" name="phone_number" type="text" value="{{ old('phone_number', $user->phone_number) }}" class="input">
        @error('phone_number')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="role" class="label">Role</label>
        <select id="role" name="role" class="select" required>
            @foreach ($roleOptions as $role)
                <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ ucfirst($role) }}</option>
            @endforeach
        </select>
        @error('role')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="status" class="label">Status</label>
        <select id="status" name="status" class="select" required>
            @foreach ($statusOptions as $status)
                <option value="{{ $status }}" @selected(old('status', $user->status) === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        @error('status')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="md:col-span-2">
        <label for="profile_photo" class="label">Foto Profil</label>
        <input id="profile_photo" name="profile_photo" type="file" class="input">
        @if ($user->profile_photo)
            <p class="hint">Foto saat ini tersimpan di <span class="font-medium">{{ $user->profile_photo }}</span>.</p>
        @endif
        @error('profile_photo')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>
