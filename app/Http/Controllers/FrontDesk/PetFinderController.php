<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Http\Request;

// Front desk: look up a pet or a pet owner. Search results are only a clickable
// name line; the details open on their own page, with a back button.
class PetFinderController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $pets = collect();
        $owners = collect();

        if ($q !== '') {
            // Pets whose own name starts with the typed text.
            $pets = Pet::with('owner')
                ->petNameStartsWith($q)
                ->orderBy('pet_name')
                ->limit(40)
                ->get();

            // Owners with an account.
            $registered = User::where('role', 'client')
                ->withCount('pets')
                ->searchName($q)
                ->orderBy('last_name')->orderBy('first_name')
                ->limit(40)
                ->get()
                ->map(fn ($u) => (object) [
                    'type' => 'user', 'id' => $u->id, 'name' => $u->formal_name,
                    'contact' => $u->contact_number, 'pets' => $u->pets_count, 'walkin' => false,
                ]);

            // Walk-in owners (no account): one row per owner, not one per pet.
            $walkins = Pet::where('is_guest', true)
                ->guestOwnerMatches($q)
                ->orderBy('guest_owner_last_name')
                ->get()
                ->groupBy(fn ($p) => mb_strtolower(implode('|', [
                    $p->guest_owner_last_name, $p->guest_owner_first_name,
                    $p->guest_owner_middle_name, $p->guest_owner_contact,
                ])))
                ->map(fn ($group) => (object) [
                    'type' => 'guest', 'id' => $group->first()->id, 'name' => $group->first()->guest_owner_formal_name,
                    'contact' => $group->first()->guest_owner_contact, 'pets' => $group->count(), 'walkin' => true,
                ])
                ->values();

            $owners = $registered->concat($walkins)
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->take(40)
                ->values();
        }

        return view('frontdesk.find', compact('q', 'pets', 'owners'));
    }

    // One pet: its information, its owner, and a button to book for it.
    public function pet(Request $request, Pet $pet)
    {
        $pet->load([
            'owner',
            'vaccinations' => fn ($q) => $q->orderByDesc('date_given'),
            'medicalRecords' => fn ($q) => $q->orderByDesc('record_date')->limit(3),
        ]);

        $upcoming = $pet->appointments()
            ->whereDate('appointment_date', '>=', today())
            ->whereNotIn('status', ['completed', 'cancelled', 'no_show'])
            ->orderBy('appointment_date')->orderBy('appointment_time')
            ->get();

        $q = trim((string) $request->input('q', ''));
        [$backUrl, $backLabel] = $this->backTarget($request, $q);

        return view('frontdesk.find_pet', compact('pet', 'upcoming', 'q', 'backUrl', 'backLabel'));
    }

    // An owner with an account: their pets.
    public function owner(Request $request, User $user)
    {
        abort_unless($user->role === 'client', 404);

        $q = trim((string) $request->input('q', ''));

        return view('frontdesk.find_owner', [
            'q' => $q,
            'ownerName' => $user->formal_name,
            'contact' => $user->contact_number,
            'email' => $user->email,
            'walkin' => false,
            'accountActive' => $user->is_active,
            'pets' => $user->pets()->orderBy('pet_name')->get(),
            'accountPet' => null,
            'backUrl' => route('frontdesk.find', ['q' => $q]),
        ]);
    }

    // A walk-in owner (no account): the pets registered under their name.
    public function guest(Request $request, Pet $pet)
    {
        abort_unless($pet->is_guest, 404);

        $q = trim((string) $request->input('q', ''));
        $pets = Pet::sameGuestOwnerAs($pet)->orderBy('pet_name')->get();

        return view('frontdesk.find_owner', [
            'q' => $q,
            'ownerName' => $pet->guest_owner_formal_name,
            'contact' => $pet->guest_owner_contact,
            'email' => null,
            'walkin' => true,
            'accountActive' => null,
            'pets' => $pets,
            'accountPet' => $pets->first(),
            'backUrl' => route('frontdesk.find', ['q' => $q]),
        ]);
    }

    // Where the back button goes: the page we came from (only our own front desk
    // pages are accepted), otherwise the search results.
    private function backTarget(Request $request, string $q): array
    {
        $back = (string) $request->input('back', '');

        if (str_starts_with($back, '/frontdesk/')) {
            return [url($back), 'Back'];
        }

        return [route('frontdesk.find', ['q' => $q]), 'Back to search results'];
    }
}