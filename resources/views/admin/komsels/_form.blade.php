<div class="grid gap-5 md:grid-cols-2">
    <div>
        <label for="nama_komsel" class="label">Nama Komsel</label>
        <input id="nama_komsel" name="nama_komsel" type="text" value="{{ old('nama_komsel', $komsel->nama_komsel) }}" class="input" required>
        @error('nama_komsel')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="wilayah" class="label">Wilayah</label>
        <input id="wilayah" name="wilayah" type="text" value="{{ old('wilayah', $komsel->wilayah) }}" class="input" required>
        @error('wilayah')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="status" class="label">Status</label>
        <select id="status" name="status" class="select" required>
            @foreach ($statusOptions as $status)
                <option value="{{ $status }}" @selected(old('status', $komsel->status) === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        @error('status')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>
