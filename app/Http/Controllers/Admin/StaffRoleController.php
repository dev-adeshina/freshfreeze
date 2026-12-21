<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Identity\Actions\RecordAuthenticationAudit;
use App\Enums\AccountType;
use App\Http\Requests\Admin\AssignStaffRolesRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class StaffRoleController
{
    public function update(
        AssignStaffRolesRequest $request,
        User $user,
        RecordAuthenticationAudit $recordAuthenticationAudit,
    ): RedirectResponse {
        abort_unless($user->isStaff(), 404);

        $roleIds = $request->validated('roles');
        $previousRoleIds = $user->roles()->pluck('roles.id')->all();

        $user->roles()->sync($roleIds);

        $recordAuthenticationAudit->handle(
            event: 'staff.roles.updated',
            user: $request->user('staff'),
            accountType: AccountType::Staff->value,
            identifier: $user->email,
            request: $request,
            metadata: [
                'target_user_id' => $user->id,
                'previous_role_ids' => $previousRoleIds,
                'role_ids' => $roleIds,
            ],
        );

        return back()->with('status', 'Staff roles updated.');
    }
}
