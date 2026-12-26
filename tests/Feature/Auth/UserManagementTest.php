<?php

namespace Tests\Feature\Auth;

use App\Authorization\PermissionRegistry;
use App\Filament\Platform\Resources\Tenants\Pages\CreateTenant;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\BotMenu;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_studio_gets_its_own_system_roles(): void
    {
        $a = $this->provisionedTenant();
        $b = $this->provisionedTenant();

        $this->assertSame(3, Role::where('tenant_id', $a->id)->count());
        $this->assertSame(3, Role::where('tenant_id', $b->id)->count());

        $lawyer = Role::where('tenant_id', $a->id)->where('name', PermissionRegistry::ROLE_LAWYER)->first();
        $this->assertTrue($lawyer->hasPermissionTo('legal_requests.update'));
        $this->assertFalse($lawyer->hasPermissionTo('users.view'));
    }

    public function test_permissions_follow_the_active_studio(): void
    {
        $a = $this->provisionedTenant();
        $b = $this->provisionedTenant();
        $user = $this->studioUser($a, PermissionRegistry::ROLE_ADMIN);
        $user->tenants()->attach($b);   // pertenece a B pero sin rol allí

        $this->actingAsTenant($a);
        $this->assertTrue($user->fresh()->can('users.view'));

        $this->actingAsTenant($b);
        $this->assertFalse($user->fresh()->can('users.view'));
    }

    public function test_users_list_only_shows_users_of_the_active_studio(): void
    {
        $a = $this->provisionedTenant();
        $b = $this->provisionedTenant();
        $admin = $this->studioUser($a, PermissionRegistry::ROLE_ADMIN);
        $colleague = $this->studioUser($a, PermissionRegistry::ROLE_LAWYER);
        $stranger = $this->studioUser($b, PermissionRegistry::ROLE_ADMIN);

        $this->enterStudioPanel($admin, $a);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$admin, $colleague])
            ->assertCanNotSeeTableRecords([$stranger]);
    }

    public function test_admin_creates_a_user_inside_the_studio_with_a_role(): void
    {
        $tenant = $this->provisionedTenant();
        $admin = $this->studioUser($tenant, PermissionRegistry::ROLE_ADMIN);
        $this->enterStudioPanel($admin, $tenant);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Ana Abogada',
                'email' => 'ana@estudio.test',
                'password' => 'clave-segura-123',
                'is_active' => true,
                'role' => PermissionRegistry::ROLE_LAWYER,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'ana@estudio.test')->firstOrFail();
        $this->assertTrue($user->tenants()->whereKey($tenant->id)->exists());
        $this->actingAsTenant($tenant);
        $this->assertTrue($user->fresh()->hasRole(PermissionRegistry::ROLE_LAWYER));
    }

    public function test_super_admin_creates_a_provisioned_studio_with_its_admin(): void
    {
        $super = User::factory()->create();
        $super->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($super);
        Filament::setCurrentPanel('platform');

        Livewire::test(CreateTenant::class)
            ->fillForm([
                'name' => 'Estudio Rojas & Asociados',
                'slug' => 'rojas-asociados',
                'timezone' => 'America/La_Paz',
                'status' => 'trial',
                'admin_name' => 'Carla Rojas',
                'admin_email' => 'carla@rojas.test',
                'admin_password' => 'clave-segura-123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $tenant = Tenant::where('slug', 'rojas-asociados')->firstOrFail();
        $adminUser = User::where('email', 'carla@rojas.test')->firstOrFail();

        $this->actingAsTenant($tenant);
        $this->assertSame(6, BotMenu::count());
        $this->assertTrue($adminUser->tenants()->whereKey($tenant->id)->exists());
        $this->assertTrue($adminUser->hasRole(PermissionRegistry::ROLE_ADMIN));
        $this->assertTrue($adminUser->can('users.create'));
    }
}
