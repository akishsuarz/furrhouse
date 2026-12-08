<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Client\MyPetsController;
use App\Models\Pet;
use App\Models\User;
use App\Services\DuplicateOwners;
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

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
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
            'terms' => ['accepted'],
            'last_name' => ['required', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:50'],
            'middle_name' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'contact_number' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
        ];

        // Pet name, species and size are required unless the client skipped this step.
        $petRequired = $skipPet ? 'nullable' : 'required';
        $rules['pet_name'] = [$petRequired, 'string'];
        $rules['species_select'] = [$petRequired, 'string'];
        $rules['pet_size'] = [$petRequired, 'in:small,medium,large,extra_large'];
        $rules['species_other'] = [
            (!$skipPet && $request->input('species_select') === 'Other') ? 'required' : 'nullable',
            'string',
            'max:50',
        ];
        $rules['breed'] = ['nullable', 'string'];
        $rules['color'] = ['nullable', 'string', 'max:50'];
        $rules['sex'] = ['nullable', 'in:Male,Female'];
        $rules['birthdate'] = ['nullable', 'date'];
        $rules['weight'] = ['nullable', 'numeric', 'min:0'];
        $rules['photo'] = ['nullable', 'image', 'max:4096'];

        $data = $request->validate($rules, [
            'terms.accepted' => 'Please agree to the Terms of Service and the Privacy Policy to register.',
            'pet_name.required' => 'Please enter your pet\'s name, or tap "Skip for now".',
            'species_select.required' => 'Please choose your pet\'s species.',
            'pet_size.required' => 'Please choose your pet\'s size.',
            'species_other.required' => 'Please specify your pet\'s species.',
        ]);

        // Already registered? Same name and the same phone number or pet name. We do not show other people's details here.
        if (!$request->boolean('allow_duplicate')) {
            $duplicates = DuplicateOwners::find(
                $data['first_name'], $data['last_name'], $data['contact_number'] ?? null,
                $skipPet ? [] : [$data['pet_name'] ?? '']
            );

            if ($duplicates) {
                $message = $duplicates[0]['kind'] === 'walk-in'
                    ? 'The clinic already has a record under this name (registered at the front desk). Please ask the front desk to create your online account so your pet\'s records stay together. If you are a different person, tick the box and continue.'
                    : 'An account with this name already exists. Try logging in (use Forgot password if needed). If you are a different person, tick the box and continue.';

                return back()->withInput()->with('duplicate_warning', true)->withErrors(['duplicate' => $message]);
            }
        }

        $user = DB::transaction(function () use ($data, $skipPet, $request) {
            $user = User::create([
                'last_name' => $data['last_name'],
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'client',
                'contact_number' => $data['contact_number'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            // Only create a pet if the client actually filled in a name
            // and didn't tap "Skip for now" — they can add one later
            // from the My Pet Records page.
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
                    'size' => $data['pet_size'] ?? null,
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