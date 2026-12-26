<?php

namespace App\Policies;

class ClientPolicy extends TenantModulePolicy
{
    protected function module(): string
    {
        return 'clients';
    }
}
