<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domains\Identity\Actions\IssueCustomerOtp;
use App\Domains\Identity\Actions\RecordAuthenticationAudit;
use App\Domains\Identity\Actions\VerifyCustomerOtp;
use App\Enums\AccountType;
use App\Http\Requests\Auth\RequestCustomerOtpRequest;
use App\Http\Requests\Auth\VerifyCustomerOtpRequest;
use App\Services\WhatsApp\WhatsAppDeliveryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerAuthController
{
    public function requestOtp(RequestCustomerOtpRequest $request, IssueCustomerOtp $issueCustomerOtp): JsonResponse
    {
        try {
            $issueCustomerOtp->handle($request->validated('phone'), $request);
        } catch (WhatsAppDeliveryException) {
            return response()->json([
                'message' => 'Unable to send verification code right now. Please try again.',
                'errors' => (object) [],
            ], 503);
        }

        return response()->json([
            'message' => 'If the phone number is eligible, a verification code has been sent.',
        ]);
    }

    public function verifyOtp(VerifyCustomerOtpRequest $request, VerifyCustomerOtp $verifyCustomerOtp): JsonResponse
    {
        $validated = $request->validated();
        $user = $verifyCustomerOtp->handle($validated['phone'], $validated['code'], $request);
        $deviceName = $validated['device_name'] ?? 'mobile';

        $token = $user->createToken($deviceName, ['customer:access'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'phone' => $user->phone,
                'account_type' => $user->account_type->value,
            ],
        ]);
    }

    public function logout(Request $request, RecordAuthenticationAudit $recordAuthenticationAudit): JsonResponse
    {
        $user = $request->user();

        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        $recordAuthenticationAudit->handle(
            event: 'customer.logout',
            user: $user,
            accountType: AccountType::Customer->value,
            identifier: $user?->phone,
            request: $request,
        );

        return response()->json([
            'message' => 'Signed out.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user?->id,
                'phone' => $user?->phone,
                'account_type' => $user?->account_type?->value,
            ],
        ]);
    }
}
