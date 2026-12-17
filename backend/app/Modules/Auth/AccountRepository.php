<?php

namespace App\Modules\Auth;

use App\Models\User;

class AccountRepository
{
    public function register(array $data): User
    {
        return User::create($data);
    }
}
