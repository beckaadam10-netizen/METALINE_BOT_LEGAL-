<?php

namespace App\Policies;

class LawyerPolicy extends TenantModulePolicy
{
    protected function module(): string
    {
        return 'lawyers';
    }
}
