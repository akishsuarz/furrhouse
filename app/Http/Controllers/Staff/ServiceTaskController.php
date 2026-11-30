<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AppointmentService;
use App\Services\ServiceChecklist;
use Illuminate\Support\Facades\Auth;

// The ✔ Done button on the vet's and the groomer's schedule.
class ServiceTaskController extends Controller
{
    public function done(AppointmentService $line, ServiceChecklist $checklist)
    {
        $message = $checklist->markDone($line, Auth::user());

        return $this->backTo($line)->with('success', $message);
    }

    public function undo(AppointmentService $line, ServiceChecklist $checklist)
    {
        $message = $checklist->markUndone($line, Auth::user());

        return $this->backTo($line)->with('success', $message);
    }

    // Back to the same page, at the same pet's card.
    private function backTo(AppointmentService $line)
    {
        $previous = strtok(url()->previous(), '#');

        return redirect()->to($previous . '#appt-' . $line->appointment_id);
    }
}