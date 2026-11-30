<?php

namespace App\Http\Controllers\Groomer;

use App\Http\Controllers\Controller;
use App\Services\StaffScheduleService;
use Illuminate\Support\Facades\Auth;

// The groomer's home page: today's groomings, with the checklist.
class DashboardController extends Controller
{
    public function index(StaffScheduleService $staff)
    {
        $today = $staff->forDay('groomer', Auth::id(), today(), false);

        // The first appointment that still has something to do, in time order.
        $next = $today['items']->first(fn ($i) => $i->totalCount > 0 && $i->doneCount < $i->totalCount);

        return view('groomer.dashboard', $today + ['next' => $next]);
    }
}