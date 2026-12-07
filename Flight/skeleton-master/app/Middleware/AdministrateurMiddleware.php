<?php

declare(strict_types=1);

namespace App\Middleware;

class AdministrateurMiddleware extends RoleMiddleware
{
    /** @return array<int,string> */
    protected function allowedRoles(): array
    {
        return ['administrateur'];
    }
}
