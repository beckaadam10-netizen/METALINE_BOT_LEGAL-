<?php

namespace Tests\Feature\Auth;

use App\Authorization\PermissionRegistry;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_studio_user_can_log_in_through_the_studio_login_form(): void
    {
        $tenant = $this->provisionedTenant();
        $this->studioUser($tenant, PermissionRegistry::ROLE_LAWYER, ['email' => 'abogado@demo.test', 'password' => 'Demo-clave-123']);

        Filament::setCurrentPanel('admin');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'abogado@demo.test', 'password' => 'Demo-clave-123'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticated();
    }

    public function test_studio_user_is_rejected_on_the_platform_login(): void
    {
        $tenant = $this->provisionedTenant();
        $this->studioUser($tenant, PermissionRegistry::ROLE_ADMIN, ['email' => 'admin@demo.test', 'password' => 'Demo-clave-123']);

        Filament::setCurrentPanel('platform');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'admin@demo.test', 'password' => 'Demo-clave-123'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);

        $this->assertGuest();
    }
}
