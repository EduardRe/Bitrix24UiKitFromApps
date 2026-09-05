<?php

namespace App\Services\Bx24;

use CUser;

class UserService
{
    public static function getCurrentUser(): ?CUser
    {
        global $USER;

        return $USER;
    }

    public static function isAdmin(): bool
    {
        return self::getCurrentUser()?->IsAdmin() ?? false;
    }
}
