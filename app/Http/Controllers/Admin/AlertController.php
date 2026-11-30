<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use Illuminate\Support\Facades\Auth;

// The admin's alerts: what needs restocking now, and the alerts that were sent.
class AlertController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $notifications = $user->notifications()->paginate(15);

        // Remember which ones were new, then mark everything as read.
        $unreadIds = $user->unreadNotifications()->pluck('id')->all();
        $user->unreadNotifications()->update(['read_at' => now()]);

        $lowItems = Inventory::whereColumn('quantity', '<=', 'reorder_level')
            ->orderBy('quantity')
            ->get();

        return view('admin.alerts', compact('notifications', 'unreadIds', 'lowItems'));
    }
}