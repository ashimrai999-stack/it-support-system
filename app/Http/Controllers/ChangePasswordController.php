<?php

namespace App\Http\Controllers;

use App\Services\EmailService;
use Illuminate\Http\Request;

class ChangePasswordController extends Controller
{
    public function edit()
    {
        return view('account.password');
    }

    public function update(Request $request, EmailService $email)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        $user = $request->user();

        // The "hashed" cast on the User model hashes the password for us.
        $user->password = $data['password'];
        $user->must_change_password = false;
        $user->save();

        // Security alert (it never contains the password).
        $email->passwordChanged($user);

        return redirect()->route('home')->with('success', 'Your password was changed.');
    }
}
