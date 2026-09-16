<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Pet;

class RfidCheckinController extends Controller
{
    public function index()
    {
        $pets = Pet::with('owner')->get();

        $recentCheckIns = CheckIn::with(['pet.owner', 'appointment'])
            ->orderByDesc('checked_in_at')
            ->limit(30)
            ->get();

        return view('admin.rfid_checkin', [
            'totalPets' => $pets->count(),
            'linkedCount' => $pets->filter(fn ($p) => !empty($p->rfid_serial))->count(),
            'unlinkedPets' => $pets->filter(fn ($p) => empty($p->rfid_serial))->values(),
            'todayCheckIns' => CheckIn::whereDate('checked_in_at', today())->count(),
            'recentCheckIns' => $recentCheckIns,
        ]);
    }
}
