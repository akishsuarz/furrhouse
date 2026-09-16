<?php

namespace App\Http\Controllers\Groomer;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        return view('groomer.dashboard');
    }
}
