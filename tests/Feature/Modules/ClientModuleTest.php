<?php

namespace Tests\Feature\Modules;

use App\Authorization\PermissionRegistry;
use App\Filament\Resources\Clients\Pages\CreateClient;
use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Clients\Pages\ListClients;
use App\Filament\Resources\Clients\Pages\ViewClient;
use App\Models\Client;
use App\Models\LegalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_shows_only_clients_of_the_active_studio(): void
    {
        $a = $this->provisionedTenant();
        $b = $this->provisionedTenant();
        $mine = Client::factory()->count(2)->create(['tenant_id' => $a->id]);
        $foreign = Client::factory()->create(['tenant_id' => $b->id]);

        $this->enterStudioPanel($this->studioUser($a, PermissionRegistry::ROLE_ASSISTANT), $a);

        Livewire::test(ListClients::class)
            ->assertCanSeeTableRecords($mine)
            ->assertCanNotSeeTableRecords([$foreign]);
    }

    public function test_assistant_creates_a_client(): void
    {
        $tenant = $this->provisionedTenant();
        $this->enterStudioPanel($this->studioUser($tenant, PermissionRegistry::ROLE_ASSISTANT), $tenant);

        Livewire::test(CreateClient::class)
            ->fillForm([
                'full_name' => 'María Choque',
                'wa_id' => '59171234567',
                'contact_phone' => '71234567',
                'availability' => 'Tardes',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $client = Client::where('wa_id', '59171234567')->firstOrFail();
        $this->assertSame($tenant->id, $client->tenant_id);
        $this->assertSame('panel', $client->source);
    }

    public function test_whatsapp_number_is_unique_within_the_studio_only(): void
    {
        $a = $this->provisionedTenant();
        $b = $this->provisionedTenant();
        Client::factory()->create(['tenant_id' => $a->id, 'wa_id' => '59170000001']);
        Client::factory()->create(['tenant_id' => $b->id, 'wa_id' => '59170000002']);

        $this->enterStudioPanel($this->studioUser($a, PermissionRegistry::ROLE_ADMIN), $a);

        Livewire::test(CreateClient::class)
            ->fillForm(['full_name' => 'Duplicado', 'wa_id' => '59170000001'])
            ->call('create')
            ->assertHasFormErrors(['wa_id']);

        // El número de otro estudio sí se puede registrar aquí.
        Livewire::test(CreateClient::class)
            ->fillForm(['full_name' => 'Mismo número que en B', 'wa_id' => '59170000002'])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_invalid_whatsapp_number_is_rejected(): void
    {
        $tenant = $this->provisionedTenant();
        $this->enterStudioPanel($this->studioUser($tenant, PermissionRegistry::ROLE_ADMIN), $tenant);

        Livewire::test(CreateClient::class)
            ->fillForm(['full_name' => 'X', 'wa_id' => '+591 7123'])
            ->call('create')
            ->assertHasFormErrors(['wa_id' => 'regex']);
    }

    public function test_lawyer_role_can_edit_but_not_create_or_delete(): void
    {
        $tenant = $this->provisionedTenant();
        $client = Client::factory()->create(['tenant_id' => $tenant->id]);
        $lawyer = $this->studioUser($tenant, PermissionRegistry::ROLE_LAWYER);
        $this->enterStudioPanel($lawyer, $tenant);

        $this->assertTrue($lawyer->can('update', $client));
        $this->assertFalse($lawyer->can('create', Client::class));
        $this->assertFalse($lawyer->can('delete', $client));

        Livewire::test(EditClient::class, ['record' => $client->getRouteKey()])
            ->fillForm(['availability' => 'Mañanas'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Mañanas', $client->fresh()->availability);
    }

    public function test_client_profile_shows_request_history(): void
    {
        $tenant = $this->provisionedTenant();
        $client = Client::factory()->create(['tenant_id' => $tenant->id, 'full_name' => 'Pedro Mamani']);
        LegalRequest::factory()->create(['client_id' => $client->id, 'reason' => 'Despido sin aviso']);

        $this->enterStudioPanel($this->studioUser($tenant, PermissionRegistry::ROLE_ADMIN), $tenant);

        Livewire::test(ViewClient::class, ['record' => $client->getRouteKey()])
            ->assertSee('Pedro Mamani')
            ->assertSee('+'.$client->wa_id);
    }

    public function test_http_access_by_role(): void
    {
        $a = $this->provisionedTenant(['slug' => 'estudio-a']);
        $b = $this->provisionedTenant(['slug' => 'estudio-b']);
        $foreign = Client::factory()->create(['tenant_id' => $b->id]);
        $assistant = $this->studioUser($a, PermissionRegistry::ROLE_ASSISTANT);

        $this->actingAs($assistant)->get('/admin/estudio-a/clientes')->assertOk();
        $this->actingAs($assistant)->get('/admin/estudio-a/clientes/create')->assertOk();
        // Un cliente de otro estudio no existe dentro de este estudio.
        $this->actingAs($assistant)->get("/admin/estudio-a/clientes/{$foreign->id}")->assertNotFound();
    }
}
