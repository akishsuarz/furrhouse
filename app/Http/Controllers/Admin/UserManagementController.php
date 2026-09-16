<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserManagementController extends Controller
{
    public const STAFF_ROLES = ['admin', 'vet', 'frontdesk', 'groomer'];

    public function index()
    {
        $staff = User::whereIn('role', self::STAFF_ROLES)
            ->orderByDesc('created_at')
            ->get();

        return view('admin.user_management', [
            'staff' => $staff,
            'counts' => [
                'admin' => $staff->where('role', 'admin')->count(),
                'vet' => $staff->where('role', 'vet')->count(),
                'frontdesk' => $staff->where('role', 'frontdesk')->count(),
                'groomer' => $staff->where('role', 'groomer')->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'role' => ['required', 'in:' . implode(',', self::STAFF_ROLES)],
            'email' => ['required', 'email', 'unique:users,email'],
            'contact_number' => ['nullable', 'string'],
        ]);

        // Auto-generated temp password, shown once on screen (matches the
        // "furr-x8d2k9" style pattern from the mockup). Staff should
        // change it after first login — a "force password change" flow
        // is a reasonable next addition but isn't built yet.
        $tempPassword = 'furr-' . Str::lower(Str::random(6));

        User::create([
            'full_name' => $data['full_name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => Hash::make($tempPassword),
            'role' => $data['role'],
            'contact_number' => $data['contact_number'] ?? null,
            'is_active' => true,
            'email_verified_at' => now(), // staff accounts skip client email verification
        ]);

        return back()->with('success', "Account created for {$data['full_name']}. Temporary password: {$tempPassword}");
    }

    public function toggleStatus(User $user)
    {
        $user->update(['is_active' => !$user->is_active]);
        return back()->with('success', $user->full_name . ' is now ' . ($user->is_active ? 'active' : 'inactive') . '.');
    }
}
