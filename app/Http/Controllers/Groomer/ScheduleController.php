<?php

namespace App\Http\Controllers\Groomer;

use App\Http\Controllers\Controller;
use App\Services\StaffScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// The groomer's own schedule. Finished visits leave it (unless asked for).
class ScheduleController extends Controller
{
    public function index(Request $request, StaffScheduleService $staff)
    {
        $date = $this->resolveDate($request->input('date'));
        $everyone = $request->boolean('all');
        $showFinished = $request->boolean('finished');

        return view('schedule.staff', $staff->forDay('groomer', Auth::id(), $date, $everyone, $showFinished) + [
            'role' => 'groomer',
            'routeName' => 'groomer.schedule',
            'date' => $date,
            'everyone' => $everyone,
            'showFinished' => $showFinished,
        ]);
    }

    private function resolveDate(?string $input): Carbon
    {
        if ($input && preg_match('/^\d{4}-\d{2}-\d{2}$/', $input)) {
            try {
                return Carbon::createFromFormat('Y-m-d', $input)->startOfDay();
            } catch (\Throwable $e) {
                // fall through to today
            }
        }

        return today();
    }
}