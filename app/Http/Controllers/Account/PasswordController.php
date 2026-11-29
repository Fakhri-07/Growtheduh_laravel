<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Support\AccountRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Change password from the patient or doctor dashboard. */
class PasswordController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password:web'],
            'password' => AccountRules::password(),
        ], AccountRules::messages());

        $request->user()->forceFill(['password' => $data['password']])->save();

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }
}
