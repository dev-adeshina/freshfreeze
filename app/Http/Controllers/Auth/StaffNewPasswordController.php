<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Identity\Actions\RecordAuthenticationAudit;
use App\Enums\AccountType;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

class StaffNewPasswordController
{
    public function create(Request $request): Response
    {
        return Inertia::render('admin/ResetPassword', [
            'email' => $request->query('email'),
            'token' => $request->route('token'),
        ]);
    }

    public function store(Request $request, RecordAuthenticationAudit $recordAuthenticationAudit): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $email = strtolower($validated['email']);
        $staff = User::query()->where('email', $email)->first();

        if (! $staff?->isStaff() || ! $staff->is_active) {
            return back()->withErrors(['email' => __(Password::INVALID_USER)]);
        }

        $status = Password::broker('staff')->reset(
            [...$validated, 'email' => $email],
            function (User $user) use ($validated, $recordAuthenticationAudit, $request): void {
                $user->forceFill([
                    'password' => Hash::make($validated['password']),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                $recordAuthenticationAudit->handle(
                    event: 'staff.password_reset',
                    user: $user,
                    accountType: AccountType::Staff->value,
                    identifier: $user->email,
                    request: $request,
                );
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('admin.login')->with('status', __($status));
        }

        return back()->withErrors(['email' => __($status)]);
    }
}
