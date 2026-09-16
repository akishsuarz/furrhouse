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
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'contact_number' => ['nullable', 'string'],
        ]);

        $tempPassword = 'furr-' . Str::lower(Str::random(6));

        DB::transaction(function () use ($data, $pet, $tempPassword) {
            $user = User::create([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'password' => Hash::make($tempPassword),
                'role' => 'client',
                'contact_number' => $data['contact_number'] ?? null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            // Every pet this guest previously brought in gets attached to
            // the new account, not just the one currently being checked in.
            Pet::where('is_guest', true)
                ->where('guest_owner_name', $pet->guest_owner_name)
                ->update([
                    'owner_id' => $user->id,
                    'is_guest' => false,
                    'guest_owner_name' => null,
                    'guest_owner_contact' => null,
                ]);
        });

        return redirect()->route('frontdesk.checkin')
            ->with('success', "Account created for {$data['full_name']}. Login email: {$data['email']}, temporary password: {$tempPassword}");
    }
}
