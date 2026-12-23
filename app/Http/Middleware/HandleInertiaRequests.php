<?php

namespace App\Http\Middleware;

use App\Domains\Cart\Models\Cart;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $cartCount = 0;

        if ($user && $user->isCustomer() && $user->is_active) {
            $cartCount = (int) (Cart::query()
                ->where('user_id', $user->id)
                ->withCount('items')
                ->value('items_count') ?? 0);
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
            ],
            'cartCount' => $cartCount,
            'flash' => [
                'status' => $request->session()->get('status'),
            ],
        ];
    }
}
