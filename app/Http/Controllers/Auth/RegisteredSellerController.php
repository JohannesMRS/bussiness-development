<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/** Public "register as a seller": creates a pending seller who must verify the email, then wait for an admin. */
class RegisteredSellerController extends Controller
{
    public function create(): View
    {
        return view('auth.register-seller');
    }

    public function store(Request $request): RedirectResponse
    {
        $number = $request->input('whatsapp_number');

        if (is_string($number)) {
            $request->merge(['whatsapp_number' => User::normalizeWhatsappNumber($number)]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'whatsapp_number' => ['required', 'regex:/^628[0-9]{7,11}$/'],
            'bussiness_name' => ['required', 'string', 'max:255'],
            'bussiness_description' => ['required', 'string', 'max:5000'],
        ]);

        $user = new User(collect($validated)->except('password')->all());
        $user->password = $validated['password'];
        $user->role = User::ROLE_SELLER;
        $user->seller_status = User::SELLER_PENDING;
        $user->is_active = true;
        $user->save();

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('verification.notice');
    }
}
