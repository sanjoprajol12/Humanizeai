<?php

namespace App\Policies;

use App\Models\User;

class DocumentPolicy
{
    public function access(User $user, object $document): bool
    {
        return $user->id === $document->user_id;
    }
}
