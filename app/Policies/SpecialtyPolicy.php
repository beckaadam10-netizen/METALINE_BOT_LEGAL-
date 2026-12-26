<?php

namespace App\Policies;

class SpecialtyPolicy extends TenantModulePolicy
{
    protected function module(): string
    {
        return 'specialties';
    }
}
