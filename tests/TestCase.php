<?php

namespace Tests;

use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function actingAsTenant(Tenant $tenant): void
    {
        app(TenantContext::class)->set($tenant);
    }

    protected function withoutTenant(): void
    {
        app(TenantContext::class)->clear();
    }
}
