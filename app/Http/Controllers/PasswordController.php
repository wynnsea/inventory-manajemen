<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PasswordController extends Controller
{
    /**
     * Show the change-password form for the signed-in user.
     */
    public function edit(): View
    {
        return view('account.password');
    }

    /**
     * Change the signed-in user's own password.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);

        return redirect()->route('account.password.edit')->with('status', 'Kata sandi berhasil diganti.');
    }
}
