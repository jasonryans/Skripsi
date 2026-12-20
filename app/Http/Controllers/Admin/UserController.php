<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pertemuan;
use App\Models\User;
use App\Support\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->when($request->filled('search'), function ($query) use ($request): void {
                $query->where(function ($innerQuery) use ($request): void {
                    $innerQuery
                        ->where('nama', 'like', '%'.$request->search.'%')
                        ->orWhere('email', 'like', '%'.$request->search.'%');
                });
            })
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->role))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roleOptions' => ['admin', 'pemimpin', 'sekretaris', 'jemaat'],
            'statusOptions' => ['aktif', 'nonaktif'],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create', [
            'user' => new User(),
            'roleOptions' => ['admin', 'pemimpin', 'sekretaris', 'jemaat'],
            'statusOptions' => ['aktif', 'nonaktif'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['admin', 'pemimpin', 'sekretaris', 'jemaat'])],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'profile_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('profile_photo')) {
            $validated['profile_photo'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        User::create($validated);

        return redirect()->route('admin.users.index')->with('success', 'Data pengguna berhasil ditambahkan.');
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load(['komsels', 'faces', 'kehadirans.pertemuan']);

        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.edit', [
            'user' => $user,
            'roleOptions' => ['admin', 'pemimpin', 'sekretaris', 'jemaat'],
            'statusOptions' => ['aktif', 'nonaktif'],
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['admin', 'pemimpin', 'sekretaris', 'jemaat'])],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'profile_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo) {
                Storage::disk('public')->delete($user->profile_photo);
            }

            $validated['profile_photo'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        $user->update($validated);

        return redirect()->route('admin.users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        DB::transaction(function () use ($user): void {
            // Kehadiran ikut terhapus lewat cascade di database, jadi daftar pertemuannya diambil sebelum user dihapus.
            $pertemuans = Pertemuan::query()
                ->whereHas('kehadirans', fn ($query) => $query->where('jemaat_id', $user->id))
                ->get();

            $user->delete();

            foreach ($pertemuans as $pertemuan) {
                $this->attendanceService->recalculatePertemuan($pertemuan);
            }
        });

        return redirect()->route('admin.users.index')->with('success', 'Data pengguna berhasil dihapus.');
    }
}
