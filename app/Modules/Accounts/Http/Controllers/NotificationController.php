<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Http\Requests\NotificationIndexRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The in-app inbox: what changed while the user was away, and how many items
 * are still unread.
 */
class NotificationController extends Controller
{
    public function index(NotificationIndexRequest $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validated();

        // The bell asks for the unread ones; the inbox shows everything.
        $page = $user->notifications()
            ->when(
                (bool) ($data['unread'] ?? false),
                fn ($query) => $query->whereNull('read_at'),
            )
            ->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map(fn ($notification) => [
                'id' => $notification->id,
                'type' => $notification->data['type'] ?? null,
                'data' => $notification->data,
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'unread_count' => $user->unreadNotifications()->count(),
            ],
        ]);
    }

    public function read(Request $request, string $notification): JsonResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();

        $item->markAsRead();

        return response()->json([
            'data' => ['id' => $item->id, 'read_at' => $item->read_at?->toIso8601String()],
            'meta' => ['unread_count' => $request->user()->unreadNotifications()->count()],
        ]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['data' => ['unread_count' => 0]]);
    }
}
