<?php

namespace App\Services;

use App\Models\Pet;
use App\Models\User;

// Finds a pet owner who is probably already registered, so the same person is not entered twice.
// Same first + last name (any capitals) and, in addition, the same pet name or the same phone number.
class DuplicateOwners
{
    public static function norm(?string $s): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $s)));
    }

    public static function digits(?string $s): string
    {
        return preg_replace('/\D+/', '', (string) $s);
    }

    /**
     * @param  array<int,string>  $petNames  names of the pets being registered now
     * @return array<int,array{kind:string,name:string,contact:?string,pets:array,url:?string}>
     */
    public static function find(string $first, string $last, ?string $contact, array $petNames): array
    {
        $first = self::norm($first);
        $last = self::norm($last);
        $myDigits = self::digits($contact);
        $myPets = array_map([self::class, 'norm'], array_filter($petNames));
        $found = [];

        $matches = function (?string $theirContact, array $theirPets) use ($myDigits, $myPets) {
            $sameNumber = $myDigits !== '' && self::digits($theirContact) === $myDigits;
            $samePet = count(array_intersect($myPets, array_map([self::class, 'norm'], $theirPets))) > 0;

            return $sameNumber || $samePet;
        };

        // Owners with an online account
        $accounts = User::where('role', 'client')
            ->whereRaw('lower(first_name) = ?', [$first])
            ->whereRaw('lower(last_name) = ?', [$last])
            ->with('pets')
            ->get();
        foreach ($accounts as $u) {
            $pets = $u->pets->pluck('pet_name')->all();
            if ($matches($u->contact_number, $pets)) {
                $found[] = ['kind' => 'account', 'name' => $u->formal_name, 'contact' => $u->contact_number, 'pets' => $pets,
                    'url' => route('frontdesk.find.owner', $u)];
            }
        }

        // Walk-in owners (no account): grouped by name and number
        $guests = Pet::where('is_guest', true)
            ->whereRaw('lower(guest_owner_first_name) = ?', [$first])
            ->whereRaw('lower(guest_owner_last_name) = ?', [$last])
            ->get()
            ->groupBy(fn ($p) => self::digits($p->guest_owner_contact) . '|' . self::norm($p->guest_owner_middle_name));
        foreach ($guests as $group) {
            $p = $group->first();
            $pets = $group->pluck('pet_name')->all();
            if ($matches($p->guest_owner_contact, $pets)) {
                $found[] = ['kind' => 'walk-in', 'name' => $p->owner_formal_name, 'contact' => $p->guest_owner_contact, 'pets' => $pets,
                    'url' => route('frontdesk.find.guest', $p)];
            }
        }

        return $found;
    }
}
