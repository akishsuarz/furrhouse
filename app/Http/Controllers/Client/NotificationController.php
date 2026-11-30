<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// The client's notifications: New, Earlier (read) and Done (archived).
class NotificationController extends Controller
{
    private const VACCINATION_TYPES = ['vaccination_declined', 'vaccination_reminder'];

    public function index(Request $request)
    {
        $user = Auth::user();
        $tab = in_array($request->input('tab'), ['new', 'earlier', 'done'], true) ? $request->input('tab') : 'new';

        $counts = [
            'new' => $user->notifications()->whereNull('archived_at')->whereNull('read_at')->count(),
            'earlier' => $user->notifications()->whereNull('archived_at')->whereNotNull('read_at')->count(),
            'done' => $user->notifications()->whereNotNull('archived_at')->count(),
        ];

        $query = $user->notifications();

        if ($tab === 'new') {
            $query->whereNull('archived_at')->whereNull('read_at');
        } elseif ($tab === 'earlier') {
            $query->whereNull('archived_at')->whereNotNull('read_at');
        } else {
            $query->whereNotNull('archived_at');
        }

        $notifications = $query->paginate(10)->withQueryString();

        return view('client.notifications', compact('notifications', 'tab', 'counts'));
    }

    // Clicking a notification: it is marked as read and its page opens.
    public function open(string $id)
    {
        $notification = Auth::user()->notifications()->where('id', $id)->firstOrFail();

        if (!$notification->read_at) {
            $notification->markAsRead();
        }

        $url = $notification->data['url'] ?? null;

        if (!$url) {
            return redirect()->route('client.notifications', ['tab' => 'earlier']);
        }

        return redirect(url($url) . (str_contains($url, '?') ? '&' : '?') . 'from=notifications');
    }

    public function markRead(string $id)
    {
        $notification = Auth::user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return back()->with('success', 'Marked as read.');
    }

    public function markAllRead()
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications are marked as read.');
    }

    // Done: read, and moved to the Done tab.
    public function done(string $id)
    {
        $notification = Auth::user()->notifications()->where('id', $id)->firstOrFail();

        $notification->forceFill([
            'read_at' => $notification->read_at ?? now()->toDateTimeString(),
            'archived_at' => now()->toDateTimeString(),
        ])->save();

        return back()->with('success', 'Moved to Done.');
    }

    public function restore(string $id)
    {
        $notification = Auth::user()->notifications()->where('id', $id)->firstOrFail();
        $notification->forceFill(['archived_at' => null])->save();

        return back()->with('success', 'Moved back to Earlier.');
    }

    // "Got it" on the vaccination reminder pop-up.
    public function dismissVaccination()
    {
        Auth::user()->unreadNotifications
            ->filter(fn ($n) => in_array($n->data['type'] ?? '', self::VACCINATION_TYPES, true))
            ->each->markAsRead();

        return response()->json(['ok' => true]);
    }
}