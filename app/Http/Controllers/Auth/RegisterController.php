<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountRules;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Public registration — always creates a PATIENT account. Any role, is_admin
 * or status values in the request are ignored: the record is built only
 * from the whitelisted fields below.
 */
class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['phone' => AccountRules::normalizePhone($request->input('phone'))]);

        $data = $request->validate([
            'name' => AccountRules::name(),
            'email' => AccountRules::email(),
            'phone' => AccountRules::phone(required: true),
            'password' => AccountRules::password(),
            'terms' => ['accepted'],
        ], AccountRules::messages());

        $user = DB::transaction(function () use ($data) {
            $user = new User([
                'name' => trim($data['name']),
                'email' => strtolower($data['email']),
                'password' => $data['password'],
            ]);
            $user->forceFill(['role' => Role::Patient, 'is_admin' => false, 'is_active' => true])->save();
            $user->patientProfile()->create(['phone' => $data['phone']]);

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('patient.dashboard')
            ->with('status', 'Akun Anda berhasil dibuat. Selamat datang di GROWTHEDUH!');
    }
}
