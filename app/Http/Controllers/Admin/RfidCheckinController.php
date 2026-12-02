<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Pet;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class RfidCheckinController extends Controller
{
    public function index()
    {
        $pets = Pet::with('owner')->get();

        $recentCheckIns = CheckIn::with(['pet.owner', 'appointment'])
            ->orderByDesc('checked_in_at')
            ->limit(30)
            ->get();

        // Pets without a tag: show 8 at a time with Previous / Next.
        $unlinked = $pets->filter(fn ($p) => empty($p->rfid_serial))->values();
        $perPage = 8;
        $page = Paginator::resolveCurrentPage('pets_page');
        $unlinkedPaged = new LengthAwarePaginator(
            $unlinked->forPage($page, $perPage)->values(),
            $unlinked->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'pets_page']
        );

        return view('admin.rfid_checkin', [
            'totalPets' => $pets->count(),
            'linkedCount' => $pets->filter(fn ($p) => !empty($p->rfid_serial))->count(),
            'unlinkedPets' => $unlinkedPaged,
            'todayCheckIns' => CheckIn::whereDate('checked_in_at', today())->count(),
            'recentCheckIns' => $recentCheckIns,
        ]);
    }
}
