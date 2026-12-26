<?php

namespace Tests\Feature\Database;

use App\Authorization\PermissionRegistry;
use App\Models\Lawyer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_demo_studio_with_one_user_per_role(): void
    {
        $this->seed();
        $this->seed(); // idempotente

        $tenant = Tenant::where('slug', 'estudio-demo')->firstOrFail();
        $this->actingAsTenant($tenant);

        $expected = [
            'admin@estudio-demo.test' => PermissionRegistry::ROLE_ADMIN,
            'abogado@estudio-demo.test' => PermissionRegistry::ROLE_LAWYER,
            'asistente@estudio-demo.test' => PermissionRegistry::ROLE_ASSISTANT,
        ];

        foreach ($expected as $email => $role) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertTrue($user->hasRole($role), "{$email} debería tener el rol {$role}");
            $this->assertSame(1, $user->roles()->count());
            $this->assertTrue($user->tenants()->whereKey($tenant->id)->exists());
        }

        $lawyer = Lawyer::whereRelation('user', 'email', 'abogado@estudio-demo.test')->firstOrFail();
        $this->assertSame(2, $lawyer->specialties()->count());
        $this->assertSame(1, Lawyer::count());
    }
}
