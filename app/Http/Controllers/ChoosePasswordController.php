<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Http\Responses\LoginResponse;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * First login: replace the password we emailed with one only the client knows.
 */
class ChoosePasswordController extends Controller
{
    use PasswordValidationRules;

    /**
     * Show the form.
     */
    public function show(Request $request): View|RedirectResponse
    {
        return $request->user()?->temporary_password_at
            ? view('pages::auth.choose-password')
            : redirect()->to(LoginResponse::homeFor($request->user()));
    }

    /**
     * Save the client's own password.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user?->temporary_password_at) {
            return redirect()->to(LoginResponse::homeFor($user));
        }

        $validated = $request->validate([
            'password' => [
                ...$this->passwordRules(),
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if (is_string($value) && Hash::check($value, $user->password)) {
                        $fail('Please choose a different password from the one we emailed you.');
                    }
                },
            ],
        ]);

        $user->forceFill(['password' => $validated['password'], 'temporary_password_at' => null])->save();
        $request->session()->regenerate();

        return redirect()->to(LoginResponse::homeFor($user));
    }
}
