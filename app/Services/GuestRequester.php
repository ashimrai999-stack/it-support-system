<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class GuestRequester
{
    /**
     * Return the hidden system account that owns every guest ticket.
     */
    public function user(): User
    {
        return User::firstOrCreate(
            ['email' => 'guest@it-support.local'],
            [
                'name' => 'Guest Requester',
                'password' => Str::random(64), // hashed by the User model cast
                'role' => 'requester',
                'status' => 'active',
            ]
        );
    }
}
