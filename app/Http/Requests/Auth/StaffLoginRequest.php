<?php

namespace App\Http\Requests\Auth;

use App\Domains\Identity\Actions\RecordAuthenticationAudit;
use App\Enums\AccountType;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StaffLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $email = $this->string('email')->lower()->toString();
        $user = User::query()->where('email', $email)->first();
        $credentials = ['email' => $email, 'password' => $this->string('password')->toString()];

        if (! $user || ! $user->isStaff() || ! $user->is_active || ! Auth::guard('staff')->validate($credentials)) {
            app(RecordAuthenticationAudit::class)->handle(
                event: 'staff.login.failed',
                user: $user?->isStaff() ? $user : null,
                accountType: AccountType::Staff->value,
                identifier: $email,
                request: $this,
            );

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        Auth::guard('staff')->login($user, $this->boolean('remember'));

        app(RecordAuthenticationAudit::class)->handle(
            event: 'staff.login.succeeded',
            user: $user,
            accountType: AccountType::Staff->value,
            identifier: $user->email,
            request: $this,
        );
    }
}
