<?php

namespace Tests\Feature\Auth;

use App\Authorization\PermissionRegistry;
use App\Enums\TenantStatus;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/plataforma')->assertRedirect('/plataforma/login');
    }

    public function test_login_pages_render(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Metaline Legal Bot');
        $this->get('/plataforma/login')->assertOk();
    }

    public function test_studio_admin_reaches_own_studio_and_is_redirected_there(): void
    {
        $tenant = $this->provisionedTenant(['slug' => 'estudio-a']);
        $user = $this->studioUser($tenant, PermissionRegistry::ROLE_ADMIN);

        $this->actingAs($user)->get('/admin')->assertRedirect('/admin/estudio-a');
        $this->actingAs($user)->get('/admin/estudio-a')->assertOk();
        $this->actingAs($user)->get('/admin/estudio-a/usuarios')->assertOk();
    }

    public function test_user_cannot_open_another_studio(): void
    {
        $a = $this->provisionedTenant(['slug' => 'estudio-a']);
        $this->provisionedTenant(['slug' => 'estudio-b']);
        $user = $this->studioUser($a, PermissionRegistry::ROLE_ADMIN);

        $this->actingAs($user)->get('/admin/estudio-b')->assertNotFound();
        $this->actingAs($user)->get('/admin/estudio-b/usuarios')->assertNotFound();
    }

    public function test_role_without_permission_cannot_open_users_module(): void
    {
        $tenant = $this->provisionedTenant(['slug' => 'estudio-a']);
        $assistant = $this->studioUser($tenant, PermissionRegistry::ROLE_ASSISTANT);

        $this->actingAs($assistant)->get('/admin/estudio-a')->assertOk();
        $this->actingAs($assistant)->get('/admin/estudio-a/usuarios')->assertForbidden();
        $this->actingAs($assistant)->get('/admin/estudio-a/roles')->assertForbidden();
    }

    public function test_inactive_user_is_rejected(): void
    {
        $tenant = $this->provisionedTenant(['slug' => 'estudio-a']);
        $user = $this->studioUser($tenant, PermissionRegistry::ROLE_ADMIN, ['is_active' => false]);

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
        $this->actingAs($user)->get('/admin/estudio-a')->assertForbidden();
    }

    public function test_suspended_studio_blocks_its_users_but_not_super_admin(): void
    {
        $tenant = $this->provisionedTenant(['slug' => 'estudio-a', 'status' => TenantStatus::Suspended]);
        $user = $this->studioUser($tenant, PermissionRegistry::ROLE_ADMIN);
        $super = User::factory()->create();
        $super->forceFill(['is_super_admin' => true])->save();

        $this->actingAs($user)->get('/admin/estudio-a')->assertForbidden();
        $this->actingAs($super)->get('/admin/estudio-a')->assertOk();
    }

    public function test_platform_panel_is_only_for_super_admins(): void
    {
        $tenant = $this->provisionedTenant();
        $admin = $this->studioUser($tenant, PermissionRegistry::ROLE_ADMIN);
        $super = User::factory()->create();
        $super->forceFill(['is_super_admin' => true])->save();

        $this->actingAs($admin)->get('/plataforma/estudios')->assertForbidden();
        $this->actingAs($super)->get('/plataforma/estudios')->assertOk()->assertSee($tenant->name);
    }

    public function test_login_is_recorded(): void
    {
        $user = User::factory()->create();

        auth()->login($user);

        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'login', 'user_id' => $user->id]);
    }
}
