<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Komsel;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

class KomselController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Komsel::class);

        $komsels = Komsel::query()
            ->withCount('jemaats')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where(function ($innerQuery) use ($request): void {
                    $innerQuery
                        ->where('nama_komsel', 'like', '%'.$request->search.'%')
                        ->orWhere('wilayah', 'like', '%'.$request->search.'%');
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->orderBy('nama_komsel')
            ->paginate(10)
            ->withQueryString();

        return view('admin.komsels.index', [
            'komsels' => $komsels,
            'statusOptions' => ['aktif', 'nonaktif'],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Komsel::class);

        return view('admin.komsels.create', [
            'komsel' => new Komsel(),
            'statusOptions' => ['aktif', 'nonaktif'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Komsel::class);

        $validated = $request->validate([
            'nama_komsel' => ['required', 'string', 'max:255', 'unique:komsels,nama_komsel'],
            'wilayah' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $komsel = Komsel::create($validated);

        return redirect()->route('admin.komsels.show', $komsel)->with('success', 'Komunitas sel berhasil ditambahkan.');
    }

    public function show(Komsel $komsel): View
    {
        $this->authorize('view', $komsel);

        $komsel->load([
            'jemaats' => fn ($query) => $query->orderBy('nama'),
            'pertemuans',
        ]);
        $registeredIds = $komsel->jemaats()->pluck('users.id');

        $leadershipMembers = $komsel->jemaats
            ->whereIn('role', ['pemimpin', 'sekretaris'])
            ->values();
        $jemaatMembers = $komsel->jemaats
            ->where('role', 'jemaat')
            ->values();

        $availableLeaders = User::query()
            ->whereIn('role', ['pemimpin', 'sekretaris'])
            ->where('status', 'aktif')
            ->whereNotIn('id', $registeredIds)
            ->orderByRaw("case when role = 'pemimpin' then 0 when role = 'sekretaris' then 1 else 2 end")
            ->orderBy('nama')
            ->get();

        $availableJemaats = User::where('role', 'jemaat')
            ->where('status', 'aktif')
            ->whereNotIn('id', $registeredIds)
            ->orderBy('nama')
            ->get();

        return view('admin.komsels.show', compact(
            'komsel',
            'leadershipMembers',
            'jemaatMembers',
            'availableLeaders',
            'availableJemaats',
        ));
    }

    public function edit(Komsel $komsel): View
    {
        $this->authorize('update', $komsel);

        return view('admin.komsels.edit', [
            'komsel' => $komsel,
            'statusOptions' => ['aktif', 'nonaktif'],
        ]);
    }

    public function update(Request $request, Komsel $komsel): RedirectResponse
    {
        $this->authorize('update', $komsel);

        $validated = $request->validate([
            'nama_komsel' => ['required', 'string', 'max:255', Rule::unique('komsels', 'nama_komsel')->ignore($komsel->id)],
            'wilayah' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $komsel->update($validated);

        return redirect()->route('admin.komsels.show', $komsel)->with('success', 'Data komunitas sel berhasil diperbarui.');
    }

    public function destroy(Komsel $komsel): RedirectResponse
    {
        $this->authorize('delete', $komsel);

        $komsel->delete();

        return redirect()->route('admin.komsels.index')->with('success', 'Komunitas sel berhasil dihapus.');
    }

    public function addLeader(Request $request, Komsel $komsel): RedirectResponse
    {
        $this->authorize('update', $komsel);

        $validated = $request->validate([
            'leader_id' => ['required', 'exists:users,id'],
        ]);

        $leader = User::findOrFail($validated['leader_id']);

        $validator = validator([], []);
        $validator->after(fn (Validator $validator) => $this->validateKomselAssignment(
            $validator,
            $komsel,
            $leader,
            ['pemimpin', 'sekretaris'],
            'leader_id',
            'Tim pelayan hanya dapat diisi oleh pengguna dengan role pemimpin atau sekretaris.',
        ));
        $validator->validate();

        $komsel->jemaats()->attach($leader->id);

        return redirect()
            ->route('admin.komsels.show', $komsel)
            ->with('success', $leader->role === 'pemimpin'
                ? 'Pemimpin berhasil ditautkan ke komsel ini. Pemimpin yang sama dapat memimpin lebih dari satu komsel.'
                : 'Sekretaris berhasil ditautkan ke komsel ini.');
    }

    public function addMember(Request $request, Komsel $komsel): RedirectResponse
    {
        $this->authorize('update', $komsel);

        $validated = $request->validate([
            'jemaat_id' => ['required', 'exists:users,id'],
        ]);

        $jemaat = User::findOrFail($validated['jemaat_id']);

        $validator = validator([], []);
        $validator->after(fn (Validator $validator) => $this->validateKomselAssignment(
            $validator,
            $komsel,
            $jemaat,
            ['jemaat'],
            'jemaat_id',
            'Hanya pengguna dengan role jemaat yang dapat ditambahkan ke daftar anggota.',
        ));
        $validator->validate();

        $komsel->jemaats()->attach($jemaat->id);

        return redirect()->route('admin.komsels.show', $komsel)->with('success', 'Anggota jemaat berhasil ditambahkan ke komsel.');
    }

    public function removeMember(Komsel $komsel, User $user): RedirectResponse
    {
        $this->authorize('update', $komsel);

        $komsel->jemaats()->detach($user->id);

        return redirect()->route('admin.komsels.show', $komsel)->with('success', 'Pengguna berhasil dilepas dari komsel.');
    }

    private function validateKomselAssignment(
        Validator $validator,
        Komsel $komsel,
        User $user,
        array $allowedRoles,
        string $field,
        string $roleMessage,
    ): void {
        if (! in_array($user->role, $allowedRoles, true)) {
            $validator->errors()->add($field, $roleMessage);
        }

        if ($user->status !== 'aktif') {
            $validator->errors()->add($field, 'Hanya pengguna aktif yang dapat ditautkan ke komsel.');
        }

        if ($komsel->jemaats()->whereKey($user->id)->exists()) {
            $validator->errors()->add($field, 'Pengguna tersebut sudah terhubung ke komsel ini.');
        }
    }
}
