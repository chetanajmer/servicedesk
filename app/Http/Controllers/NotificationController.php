<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(20),
        ]);
    }

    /**
     * Polled by the browser for live alerts: unread count plus anything new since `after`.
     */
    public function poll(Request $request): JsonResponse
    {
        $user = $request->user();
        $after = rescue(fn () => Carbon::parse((string) $request->query('after')), now()->subMinute(), report: false);

        $items = $user->unreadNotifications()
            ->where('created_at', '>=', $after)
            ->oldest()
            ->limit(10)
            ->get()
            ->map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'event' => $n->data['event'] ?? 'status',
                'priority' => $n->data['priority'] ?? null,
                'title' => $n->data['title'] ?? 'Update',
                'message' => $n->data['message'] ?? '',
                'ticket_number' => $n->data['ticket_number'] ?? null,
                'url' => route('notifications.show', $n->id),
                'created_at' => $n->created_at->toIso8601String(),
            ]);

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $items,
            'server_time' => ($items->isNotEmpty() ? Carbon::parse($items->last()['created_at']) : $after)->toIso8601String(),
        ]);
    }

    /**
     * Mark one notification as read and jump to the ticket it is about.
     */
    public function show(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect()->to($notification->data['url'] ?? route('dashboard'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }
}
