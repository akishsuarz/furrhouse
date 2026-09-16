<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Client\MyPetsController;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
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

        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            return back()->withErrors(['email' => 'This account has been deactivated. Please contact the clinic administrator.']);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $request->session()->regenerate();

        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'vet' => redirect()->route('vet.dashboard'),
            'frontdesk' => redirect()->route('frontdesk.dashboard'),
            'groomer' => redirect()->route('groomer.dashboard'),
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
        $skipPet = $request->boolean('skip_pet');

        $rules = [
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'contact_number' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
        ];

        // Pet fields are only required if the client didn't skip this step.
        if (!$skipPet) {
            $rules['pet_name'] = ['required', 'string'];
        } else {
            $rules['pet_name'] = ['nullable', 'string'];
        }
        $rules['species_select'] = ['nullable', 'string'];
        $rules['species_other'] = ['nullable', 'string', 'max:50'];
        $rules['breed'] = ['nullable', 'string'];
        $rules['color'] = ['nullable', 'string', 'max:50'];
        $rules['sex'] = ['nullable', 'in:Male,Female'];
        $rules['birthdate'] = ['nullable', 'date'];
        $rules['weight'] = ['nullable', 'numeric', 'min:0'];
        $rules['photo'] = ['nullable', 'image', 'max:4096'];

        $data = $request->validate($rules);

        $user = DB::transaction(function () use ($data, $skipPet, $request) {
            $user = User::create([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'client',
                'contact_number' => $data['contact_number'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            // Only create a pet if the client actually filled in a name
            // and didn't tap "Skip for now" — they can add one later
            // from the My Pets page.
            if (!$skipPet && !empty($data['pet_name'])) {
                $species = ($data['species_select'] ?? '') === 'Other'
                    ? ($data['species_other'] ?? 'Other')
                    : ($data['species_select'] ?? null);

                $photoPath = null;
                if ($request->hasFile('photo')) {
                    $photoPath = $request->file('photo')->store('pets', 'public');
                }

                Pet::create([
                    'owner_id' => $user->id,
                    'pet_name' => $data['pet_name'],
                    'species' => $species,
                    'breed' => $data['breed'] ?? null,
                    'color' => $data['color'] ?? null,
                    'photo_path' => $photoPath,
                    'sex' => $data['sex'] ?? null,
                    'birthdate' => $data['birthdate'] ?? null,
                    'weight' => $data['weight'] ?? null,
                ]);
            }

            return $user;
        });

        // Fires Laravel's built-in listener that emails the verification
        // link. The account exists but stays unverified until they click it.
        event(new Registered($user));

        return redirect()->route('login')->with('success', 'Registration successful! You can now log in.');
    }
}
