<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Technician = 'technician';
    case Requester = 'requester';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Technician => 'Technician',
            self::Requester => 'Requester',
        };
    }

    // Route name of this role's dashboard
    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Technician => 'technician.dashboard',
            self::Requester => 'requester.dashboard',
        };
    }
}
