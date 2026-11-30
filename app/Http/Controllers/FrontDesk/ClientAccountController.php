<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ClientAccountController extends Controller
{
    public function create(Pet $pet)
    {
        abort_unless($pet->is_guest, 404);
        return view('frontdesk.create_account', compact('pet'));
    }

    public function store(Request $request, Pet $pet)
    {
        abort_unless($pet->is_guest, 404);

        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:50'],
            'middle_name' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'unique:users,email'],
            'contact_number' => ['nullable', 'string'],
        ]);

        $tempPassword = 'furr-' . Str::lower(Str::random(6));

        DB::transaction(function () use ($data, $pet, $tempPassword) {
            $user = User::create([
                'last_name' => $data['last_name'],
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'email' => $data['email'],
                'password' => Hash::make($tempPassword),
                'role' => 'client',
                'contact_number' => $data['contact_number'] ?? null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            // Every pet registered under this walk-in owner gets attached to
            // the new account, not just the one that was clicked.
            Pet::where('is_guest', true)
                ->where('guest_owner_last_name', $pet->guest_owner_last_name)
                ->where('guest_owner_first_name', $pet->guest_owner_first_name)
                ->when(
                    $pet->guest_owner_middle_name,
                    fn ($q, $mn) => $q->where('guest_owner_middle_name', $mn),
                    fn ($q) => $q->whereNull('guest_owner_middle_name')
                )
                ->when(
                    $pet->guest_owner_contact,
                    fn ($q, $c) => $q->where('guest_owner_contact', $c),
                    fn ($q) => $q->whereNull('guest_owner_contact')
                )
                ->update([
                    'owner_id' => $user->id,
                    'is_guest' => false,
                    'guest_owner_last_name' => null,
                    'guest_owner_first_name' => null,
                    'guest_owner_middle_name' => null,
                    'guest_owner_contact' => null,
                ]);
        });

        return redirect()->route('frontdesk.checkin')
            ->with('success', "Account created for {$data['first_name']} {$data['last_name']}. Login email: {$data['email']}, temporary password: {$tempPassword}");
    }
}