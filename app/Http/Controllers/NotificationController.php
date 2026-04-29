<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 10), 50));
        $onlyUnread = $request->boolean('unread_only');

        $query = $request->user()
            ->notifications()
            ->when($onlyUnread, fn($notifications) => $notifications->whereNull('read_at'))
            ->latest();

        $notifications = $query->paginate($perPage);

        return response()->json([
            'data' => $notifications->getCollection()->map(fn($notification) => $this->transformNotification($notification))->values(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ],
        ]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        return response()->json([
            'message' => 'Notificación marcada como leída.',
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json([
            'message' => 'Todas las notificaciones fueron marcadas como leídas.',
            'unread_count' => 0,
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    private function transformNotification($notification): array
    {
        $data = $notification->data;

        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'icon' => $data['icon'] ?? 'fas fa-bell',
            'icon_color' => $data['icon_color'] ?? 'text-warning',
            'title' => $data['title'] ?? 'Notificación',
            'message' => $data['message'] ?? '',
            'link' => $data['link'] ?? '#',
            'loan_id' => $data['loan_id'] ?? null,
            'asset_name' => $data['asset_name'] ?? null,
            'borrower_name' => $data['borrower_name'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'days_remaining' => $data['days_remaining'] ?? null,
            'is_read' => !is_null($notification->read_at),
            'read_at' => optional($notification->read_at)?->toDateTimeString(),
            'created_at' => optional($notification->created_at)?->toDateTimeString(),
            'created_at_human' => optional($notification->created_at)?->diffForHumans(),
        ];
    }
}