<?php

namespace App\Domains\Identity\Actions;

use App\Models\AuthenticationAudit;
use App\Models\User;
use Illuminate\Http\Request;

class RecordAuthenticationAudit
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function handle(
        string $event,
        ?User $user = null,
        ?string $accountType = null,
        ?string $identifier = null,
        ?Request $request = null,
        array $metadata = [],
    ): AuthenticationAudit {
        return AuthenticationAudit::query()->create([
            'user_id' => $user?->id,
            'account_type' => $accountType ?? $user?->account_type?->value,
            'event' => $event,
            'identifier' => $identifier,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }
}
