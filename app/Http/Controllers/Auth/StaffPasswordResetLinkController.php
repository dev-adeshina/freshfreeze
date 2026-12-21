<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Identity\Actions\RecordAuthenticationAudit;
use App\Enums\AccountType;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class StaffPasswordResetLinkController
{
    public function create(): Response
    {
        return Inertia::render('admin/ForgotPassword');
    }

    public function store(Request $request, RecordAuthenticationAudit $recordAuthenticationAudit): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower($validated['email']);
        $staff = User::query()->where('email', $email)->first();

        if (! $staff?->isStaff() || ! $staff->is_active) {
            $recordAuthenticationAudit->handle(
                event: 'staff.password_reset_link_denied',
                accountType: AccountType::Staff->value,
                identifier: $email,
                request: $request,
                metadata: ['reason' => 'inactive_or_wrong_context'],
            );

            return back()->with('status', __(Password::RESET_LINK_SENT));
        }

        $status = Password::broker('staff')->sendResetLink(['email' => $email]);

        $recordAuthenticationAudit->handle(
            event: 'staff.password_reset_link_requested',
            user: $staff,
            accountType: AccountType::Staff->value,
            identifier: $email,
            request: $request,
            metadata: ['status' => $status],
        );

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', __($status));
        }

        return back()->withErrors(['email' => __($status)]);
    }
}
