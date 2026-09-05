<?php

namespace App\Services;

use App\Services\Bx24\UserService;

class ExampleService
{
    public static function exampleMethod(): bool
    {
        return UserService::isAdmin();
    }
}
