<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Identity\Actions\RecordAuthenticationAudit;
use App\Enums\AccountType;
use App\Http\Requests\Auth\StaffLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class StaffAuthController
{
    public function create(): Response
    {
        return Inertia::render('admin/SignIn');
    }

    public function store(StaffLoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request, RecordAuthenticationAudit $recordAuthenticationAudit): RedirectResponse
    {
        $user = $request->user('staff');

        Auth::guard('staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $recordAuthenticationAudit->handle(
            event: 'staff.logout',
            user: $user,
            accountType: AccountType::Staff->value,
            identifier: $user?->email,
            request: $request,
        );

        return redirect()->route('admin.login');
    }
}
