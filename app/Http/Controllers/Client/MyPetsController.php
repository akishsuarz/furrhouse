<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class MyPetsController extends Controller
{
    public function index()
    {
        $pets = Auth::user()->pets()->with('medicalRecords')->get();
        return view('client.my_pets', compact('pets'));
    }
}
