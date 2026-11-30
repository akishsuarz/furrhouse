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

    public function index(Request $request)
    {
        $tab = $request->input('tab') === 'owners' ? 'owners' : 'staff';

        $staff = User::whereIn('role', self::STAFF_ROLES)
            ->orderByDesc('created_at')
            ->get();

        // Pet owners (clients), searchable by name or email.
        $search = trim((string) $request->input('q', ''));
        $ownersQuery = User::where('role', 'client')->withCount('pets');
        if ($search !== '') {
            $ownersQuery->where(function ($q) use ($search) {
                $q->searchName($search)->orWhere('email', 'like', "%{$search}%");
            });
        }
        $owners = $ownersQuery->orderBy('last_name')->orderBy('first_name')->paginate(15)->withQueryString();

        return view('admin.user_management', [
            'tab' => $tab,
            'staff' => $staff,
            'counts' => [
                'admin' => $staff->where('role', 'admin')->count(),
                'vet' => $staff->where('role', 'vet')->count(),
                'frontdesk' => $staff->where('role', 'frontdesk')->count(),
                'groomer' => $staff->where('role', 'groomer')->count(),
            ],
            'owners' => $owners,
            'search' => $search,
            'ownerCounts' => [
                'total' => User::where('role', 'client')->count(),
                'active' => User::where('role', 'client')->where('is_active', true)->count(),
                'inactive' => User::where('role', 'client')->where('is_active', false)->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:50'],
            'middle_name' => ['nullable', 'string', 'max:50'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'role' => ['required', 'in:' . implode(',', self::STAFF_ROLES)],
            'email' => ['required', 'email', 'unique:users,email'],
            'contact_number' => ['nullable', 'string'],
        ]);

        // Auto-generated temp password, shown once on screen (matches the
        // "furr-x8d2k9" style pattern from the mockup). An admin can change it
        // later with "Change password" on the staff list.
        $tempPassword = 'furr-' . Str::lower(Str::random(6));

        User::create([
            'last_name' => $data['last_name'],
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => Hash::make($tempPassword),
            'role' => $data['role'],
            'contact_number' => $data['contact_number'] ?? null,
            'is_active' => true,
            'email_verified_at' => now(), // staff accounts skip client email verification
        ]);

        return back()->with('success', "Account created for {$data['first_name']} {$data['last_name']}. Temporary password: {$tempPassword}");
    }

    // Activate / deactivate any account (staff or pet owner).
    public function toggleStatus(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['status' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => !$user->is_active]);

        return back()->with('success', $user->full_name . ' is now ' . ($user->is_active ? 'active' : 'deactivated') . '.');
    }

    // Admin sets a new password for a staff member.
    public function changePassword(Request $request, User $user)
    {
        abort_unless(in_array($user->role, self::STAFF_ROLES), 404);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'The new password must be at least 8 characters.',
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();

        return back()->with('success', "Password changed for {$user->full_name}. Please give them the new password.");
    }
}