<?php

namespace Tests\Feature\Database;

use App\Enums\BotOptionAction;
use App\Models\BotConfiguration;
use App\Models\BotKeyword;
use App\Models\BotMenu;
use App\Models\BotOption;
use App\Models\Specialty;
use App\Models\Tenant;
use App\Services\TenantProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantProvisionerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_default_bot_for_a_new_studio(): void
    {
        $tenant = Tenant::factory()->create();
        app(TenantProvisioner::class)->provision($tenant);
        $this->actingAsTenant($tenant);

        $this->assertNotNull(BotConfiguration::first());
        $this->assertSame(5, Specialty::count());

        $main = BotMenu::where('is_root', true)->firstOrFail();
        $labels = $main->options()->pluck('label')->all();

        $this->assertSame([
            'Derecho penal', 'Derecho civil', 'Derecho laboral', 'Derecho familiar',
            'Derecho comercial', 'Agendar una consulta', 'Hablar con un abogado',
        ], $labels);

        $this->assertSame(BotOptionAction::Handoff, $main->options()->where('number', 7)->first()->action);
    }

    public function test_each_specialty_menu_has_its_topics(): void
    {
        $tenant = Tenant::factory()->create();
        app(TenantProvisioner::class)->provision($tenant);
        $this->actingAsTenant($tenant);

        $familiar = BotMenu::where('key', 'familiar')->firstOrFail();

        $this->assertSame(
            ['Asistencia familiar', 'Divorcios', 'Guarda', 'Régimen de visitas', 'Otras consultas', 'Volver al menú'],
            $familiar->options()->pluck('label')->all(),
        );
        $this->assertTrue($familiar->options()->where('action', 'collect_data')->get()
            ->every(fn (BotOption $o) => $o->specialty_id === $familiar->specialty_id));
    }

    public function test_option_labels_fit_whatsapp_list_limits(): void
    {
        $tenant = Tenant::factory()->create();
        app(TenantProvisioner::class)->provision($tenant);
        $this->actingAsTenant($tenant);

        foreach (BotOption::all() as $option) {
            $this->assertLessThanOrEqual(24, mb_strlen($option->label), "Etiqueta demasiado larga: {$option->label}");
        }

        foreach (BotMenu::all() as $menu) {
            $this->assertLessThanOrEqual(10, $menu->options()->count(), "El menú {$menu->key} supera 10 filas");
        }
    }

    public function test_provisioning_is_idempotent(): void
    {
        $tenant = Tenant::factory()->create();
        $provisioner = app(TenantProvisioner::class);

        $provisioner->provision($tenant);
        $provisioner->provision($tenant);
        $this->actingAsTenant($tenant);

        $this->assertSame(1, BotConfiguration::count());
        $this->assertSame(5, Specialty::count());
        $this->assertSame(6, BotMenu::count());
        $this->assertSame(37, BotOption::count());
        $this->assertSame(6, BotKeyword::count());
    }

    public function test_two_studios_get_independent_copies(): void
    {
        [$a, $b] = Tenant::factory()->count(2)->create();
        $provisioner = app(TenantProvisioner::class);
        $provisioner->provision($a);
        $provisioner->provision($b);

        $this->actingAsTenant($a);
        BotConfiguration::first()->update(['welcome_message' => 'Hola desde A']);

        $this->actingAsTenant($b);
        $this->assertNotSame('Hola desde A', BotConfiguration::first()->welcome_message);
        $this->assertSame(6, BotMenu::count());
    }
}
