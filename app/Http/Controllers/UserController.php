<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display all login accounts (on-duty admins and management viewers).
     */
    public function index(): View
    {
        return view('users.index', [
            'users' => User::orderBy('role')->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created user account (Admin or Management).
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->safe()->only(['name', 'email', 'password', 'role']);

        $newUser = User::create($validated);

        return redirect()
            ->route('users.index')
            ->with('status', "Akun \"{$newUser->name}\" ({$newUser->email}) berhasil dibuat.");
    }

    /**
     * Update the specified user account.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email', 'role']);
        $isLeavingAdmin = $user->isAdmin() && $data['role'] !== User::ROLE_ADMIN;

        if ($isLeavingAdmin && $request->user()->is($user)) {
            return back()->withErrors(['role' => 'Anda tidak bisa mengubah role akun Anda sendiri.']);
        }

        if ($isLeavingAdmin && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return back()->withErrors(['role' => 'Minimal harus ada satu akun Admin.']);
        }

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);

        return redirect()
            ->route('users.index')
            ->with('status', "Akun \"{$user->name}\" berhasil diperbarui.");
    }

    /**
     * Remove the specified user account from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return redirect()
                ->route('users.index')
                ->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang digunakan login.']);
        }

        $userName = $user->name;
        $userEmail = $user->email;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('status', "Akun \"{$userName}\" berhasil dihapus.");
    }
}
