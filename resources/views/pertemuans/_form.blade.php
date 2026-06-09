<div class="grid gap-5 md:grid-cols-2">
    <div>
        <label for="komsel_id" class="label">Komsel</label>
        <select id="komsel_id" name="komsel_id" class="select" required>
            <option value="">Pilih komsel</option>
            @foreach ($komsels as $komsel)
                <option value="{{ $komsel->id }}" @selected((string) old('komsel_id', $pertemuan->komsel_id) === (string) $komsel->id)>{{ $komsel->nama_komsel }}</option>
            @endforeach
        </select>
        @error('komsel_id')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="topik_firman" class="label">Topik Firman</label>
        <input id="topik_firman" name="topik_firman" type="text" value="{{ old('topik_firman', $pertemuan->topik_firman) }}" class="input" required>
        @error('topik_firman')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="md:col-span-2">
        <label for="bahan" class="label">Bahan / Notulensi</label>
        <textarea id="bahan" name="bahan" class="textarea">{{ old('bahan', $pertemuan->bahan) }}</textarea>
        @error('bahan')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="tanggal" class="label">Tanggal</label>
        <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', optional($pertemuan->tanggal)->format('Y-m-d')) }}" class="input" required>
        @error('tanggal')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <label for="waktu_mulai" class="label">Waktu Mulai</label>
            <input id="waktu_mulai" name="waktu_mulai" type="time" value="{{ old('waktu_mulai', $pertemuan->waktu_mulai ? \Illuminate\Support\Carbon::parse($pertemuan->waktu_mulai)->format('H:i') : '') }}" class="input" required>
            @error('waktu_mulai')
                <p class="hint text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="waktu_selesai" class="label">Waktu Selesai</label>
            <input id="waktu_selesai" name="waktu_selesai" type="time" value="{{ old('waktu_selesai', $pertemuan->waktu_selesai ? \Illuminate\Support\Carbon::parse($pertemuan->waktu_selesai)->format('H:i') : '') }}" class="input" required>
            @error('waktu_selesai')
                <p class="hint text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="md:col-span-2">
        <label for="catatan" class="label">Catatan</label>
        <textarea id="catatan" name="catatan" class="textarea">{{ old('catatan', $pertemuan->catatan) }}</textarea>
        @error('catatan')
            <p class="hint text-rose-600">{{ $message }}</p>
        @enderror
    </div>
</div>
