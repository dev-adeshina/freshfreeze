<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class AdminNotificationController
{
    public function index(Request $request): Response
    {
        $notifications = $request->user('staff')->notifications()
            ->latest()
            ->paginate(20)
            ->through(fn (DatabaseNotification $notification): array => [
                'id' => $notification->id,
                'type' => $notification->data['type'] ?? $notification->type,
                'title' => $notification->data['title'] ?? 'Notification',
                'message' => $notification->data['message'] ?? '',
                'read_at' => $notification->read_at?->toISOString(),
                'created_at' => $notification->created_at?->toISOString(),
            ]);

        return Inertia::render('admin/Notifications', [
            'notifications' => $notifications,
            'staffUserId' => (int) $request->user('staff')->id,
        ]);
    }

    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $request->user('staff')->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return to_route('admin.notifications.index');
    }
}
