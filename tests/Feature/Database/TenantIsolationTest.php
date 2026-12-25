<?php

namespace Tests\Feature\Database;

use App\Models\Client;
use App\Models\LegalRequest;
use App\Models\Specialty;
use App\Models\Tenant;
use App\Tenancy\MissingTenantException;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $studioA;

    private Tenant $studioB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->studioA = Tenant::factory()->create(['name' => 'Estudio A']);
        $this->studioB = Tenant::factory()->create(['name' => 'Estudio B']);

        Client::factory()->count(3)->create(['tenant_id' => $this->studioA->id]);
        Client::factory()->count(2)->create(['tenant_id' => $this->studioB->id]);
    }

    public function test_queries_only_return_records_of_the_active_tenant(): void
    {
        $this->actingAsTenant($this->studioA);
        $this->assertCount(3, Client::all());
        $this->assertTrue(Client::all()->every(fn (Client $c) => $c->tenant_id === $this->studioA->id));

        $this->actingAsTenant($this->studioB);
        $this->assertCount(2, Client::all());
    }

    public function test_a_tenant_cannot_find_another_tenants_record_by_id(): void
    {
        $foreign = Client::withoutTenancy()->where('tenant_id', $this->studioB->id)->first();

        $this->actingAsTenant($this->studioA);

        $this->assertNull(Client::find($foreign->id));
        $this->assertFalse(Client::whereKey($foreign->id)->exists());
    }

    public function test_tenant_id_is_filled_automatically_on_create(): void
    {
        $this->actingAsTenant($this->studioB);

        $specialty = Specialty::create(['name' => 'Derecho tributario', 'slug' => 'tributario']);

        $this->assertSame($this->studioB->id, $specialty->tenant_id);
    }

    public function test_creating_without_tenant_is_rejected(): void
    {
        $this->withoutTenant();

        $this->expectException(MissingTenantException::class);

        Specialty::create(['name' => 'Sin estudio', 'slug' => 'sin-estudio']);
    }

    public function test_a_record_cannot_be_moved_to_another_tenant(): void
    {
        $this->actingAsTenant($this->studioA);
        $client = Client::first();

        $this->expectException(\LogicException::class);

        $client->update(['tenant_id' => $this->studioB->id]);
    }

    public function test_same_whatsapp_number_can_be_a_client_in_two_studios(): void
    {
        Client::factory()->create(['tenant_id' => $this->studioA->id, 'wa_id' => '59170000001']);
        Client::factory()->create(['tenant_id' => $this->studioB->id, 'wa_id' => '59170000001']);

        $this->assertSame(2, Client::withoutTenancy()->where('wa_id', '59170000001')->count());
    }

    public function test_request_references_are_sequential_per_tenant(): void
    {
        $clientA = Client::withoutTenancy()->where('tenant_id', $this->studioA->id)->first();
        $clientB = Client::withoutTenancy()->where('tenant_id', $this->studioB->id)->first();

        $a1 = LegalRequest::factory()->create(['client_id' => $clientA->id]);
        $a2 = LegalRequest::factory()->create(['client_id' => $clientA->id]);
        $b1 = LegalRequest::factory()->create(['client_id' => $clientB->id]);

        $this->assertSame('SOL-000001', $a1->reference);
        $this->assertSame('SOL-000002', $a2->reference);
        $this->assertSame('SOL-000001', $b1->reference);
    }

    public function test_context_run_restores_the_previous_tenant(): void
    {
        $context = app(TenantContext::class);
        $context->set($this->studioA);

        $countInB = $context->run($this->studioB, fn () => Client::count());

        $this->assertSame(2, $countInB);
        $this->assertSame($this->studioA->id, $context->id());
    }
}
