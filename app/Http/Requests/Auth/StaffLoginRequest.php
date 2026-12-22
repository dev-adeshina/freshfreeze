<?php

namespace App\Http\Requests\Auth;

use App\Domains\Identity\Actions\RecordAuthenticationAudit;
use App\Domains\Identity\Actions\ResolveDevelopmentAdmin;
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
        $password = $this->string('password')->toString();
        $user = User::query()->where('email', $email)->first();
        $developmentAdmin = app(ResolveDevelopmentAdmin::class)->handle($email, $password);

        $authenticatedUser = $developmentAdmin;

        if ($authenticatedUser === null && $user !== null && $user->isStaff() && $user->is_active
            && Auth::guard('staff')->validate(['email' => $email, 'password' => $password])) {
            $authenticatedUser = $user;
        }

        if ($authenticatedUser === null) {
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

        Auth::guard('staff')->login($authenticatedUser, $this->boolean('remember'));

        app(RecordAuthenticationAudit::class)->handle(
            event: 'staff.login.succeeded',
            user: $authenticatedUser,
            accountType: AccountType::Staff->value,
            identifier: $authenticatedUser->email,
            request: $this,
            metadata: $developmentAdmin !== null ? ['mode' => 'development_default_admin'] : [],
        );
    }
}
