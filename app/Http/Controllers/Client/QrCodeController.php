<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class QrCodeController extends Controller
{
    public function index()
    {
        $allPets = Auth::user()->pets;
        $pets = $allPets->filter(fn ($p) => $p->hasQr())->values();
        $petsWithoutRfid = $allPets->filter(fn ($p) => !$p->hasQr())->values();

        return view('client.qr_code', compact('pets', 'petsWithoutRfid'));
    }
}
