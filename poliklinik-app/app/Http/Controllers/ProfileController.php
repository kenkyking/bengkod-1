<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'current_password'],
            'password' => ['bail', 'required', 'string', 'min:6', 'different:current_password'],
            'password_confirmation' => ['bail', 'required', 'string', 'same:password'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'current_password.current_password' => 'Password lama salah.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
            'password_confirmation.required' => 'Konfirmasi password baru wajib diisi.',
            'password_confirmation.same' => 'Konfirmasi tidak cocok dengan password baru.',
        ]);

        // Model User melakukan hashing melalui cast password.
        $request->user()->update(['password' => $validated['password']]);

        return to_route('profile')->with('success', 'Password berhasil diubah.');
    }
}
