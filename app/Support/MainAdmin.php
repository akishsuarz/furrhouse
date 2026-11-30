<?php

namespace App\Support;

use App\Models\User;

// The main administrator account (admin@furrhouse.com) is protected.
class MainAdmin
{
    public static function email(): string
    {
        return mb_strtolower((string) config('clinic.main_admin_email', 'admin@furrhouse.com'));
    }

    public static function is(?User $user): bool
    {
        return $user !== null && mb_strtolower((string) $user->email) === self::email();
    }
}