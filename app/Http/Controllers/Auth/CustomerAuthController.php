<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Identity\Actions\IssueCustomerOtp;
use App\Domains\Identity\Actions\RecordAuthenticationAudit;
use App\Domains\Identity\Actions\VerifyCustomerOtp;
use App\Enums\AccountType;
use App\Http\Requests\Auth\RequestCustomerOtpRequest;
use App\Http\Requests\Auth\VerifyCustomerOtpRequest;
use App\Services\WhatsApp\WhatsAppDeliveryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class CustomerAuthController
{
    public function create(): Response
    {
        return Inertia::render('customer/Login');
    }

    public function requestOtp(RequestCustomerOtpRequest $request, IssueCustomerOtp $issueCustomerOtp): RedirectResponse
    {
        $phone = $request->validated('phone');

        try {
            $issueCustomerOtp->handle($phone, $request);
        } catch (WhatsAppDeliveryException) {
            return back()->withErrors([
                'phone' => 'We could not send a verification code right now. Please try again in a moment.',
            ]);
        }

        $request->session()->put('customer_auth_phone', $phone);

        return redirect()->route('customer.login.verify')->with('status', 'If the phone number is eligible, a verification code has been sent.');
    }

    public function showVerify(Request $request): Response|RedirectResponse
    {
        $phone = $request->session()->get('customer_auth_phone');

        if (! is_string($phone) || $phone === '') {
            return redirect()->route('customer.login');
        }

        return Inertia::render('customer/VerifyOtp', [
            'phone' => $phone,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function verify(VerifyCustomerOtpRequest $request, VerifyCustomerOtp $verifyCustomerOtp): RedirectResponse
    {
        $validated = $request->validated();
        $user = $verifyCustomerOtp->handle($validated['phone'], $validated['code'], $request);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->forget('customer_auth_phone');

        return redirect()->intended(route('account'));
    }

    public function destroy(Request $request, RecordAuthenticationAudit $recordAuthenticationAudit): RedirectResponse
    {
        $user = $request->user('web');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $recordAuthenticationAudit->handle(
            event: 'customer.logout',
            user: $user,
            accountType: AccountType::Customer->value,
            identifier: $user?->phone,
            request: $request,
        );

        return redirect()->route('home');
    }
}
