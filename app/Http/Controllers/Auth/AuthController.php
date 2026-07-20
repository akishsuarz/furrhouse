<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Invalid email or password.']);
        }

        $request->session()->regenerate();

        return match (Auth::user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'vet' => redirect()->route('vet.dashboard'),
            'frontdesk' => redirect()->route('frontdesk.dashboard'),
            'client' => redirect()->route('client.dashboard'),
        };
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'contact_number' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'pet_name' => ['required', 'string'],
            'species' => ['nullable', 'string'],
            'breed' => ['nullable', 'string'],
            'sex' => ['nullable', 'in:Male,Female'],
            'birthdate' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'client',
                'contact_number' => $data['contact_number'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            // qr_uuid is auto-generated in the Pet model's booted() hook.
            // rfid_serial is left null here; it gets linked later when
            // front desk staff scans a physical tag (see FrontDesk\TagController).
            Pet::create([
                'owner_id' => $user->id,
                'pet_name' => $data['pet_name'],
                'species' => $data['species'] ?? null,
                'breed' => $data['breed'] ?? null,
                'sex' => $data['sex'] ?? null,
                'birthdate' => $data['birthdate'] ?? null,
            ]);
        });

        return redirect()->route('login')->with('success', 'Registration successful! You can now log in.');
    }
}
