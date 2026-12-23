<?php

namespace App\Http\Controllers\Admin\Delivery;

use App\Domains\Delivery\Actions\SaveRider;
use App\Domains\Delivery\Models\Rider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRiderRequest;
use App\Http\Requests\Admin\UpdateRiderRequest;
use Illuminate\Http\RedirectResponse;

class RiderController extends Controller
{
    public function store(StoreRiderRequest $request, SaveRider $saveRider): RedirectResponse
    {
        $saveRider->handle($request->user('staff'), $request->validated());

        return redirect()->route('admin.delivery.index')->with('status', 'Rider added.');
    }

    public function update(
        UpdateRiderRequest $request,
        Rider $rider,
        SaveRider $saveRider,
    ): RedirectResponse {
        $saveRider->handle($request->user('staff'), $request->validated(), $rider);

        return redirect()->route('admin.delivery.index')->with('status', 'Rider updated.');
    }
}
