<?php

namespace App\Http\Controllers;

// The Terms of Service and the Privacy Policy. Open to everyone, also before logging in.
class LegalController extends Controller
{
    public function terms()
    {
        return view('legal.terms');
    }

    public function privacy()
    {
        return view('legal.privacy');
    }
}
