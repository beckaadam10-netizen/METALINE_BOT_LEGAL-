<?php

namespace Tests\Feature\Database;

use App\Enums\LegalRequestStatus;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Conversation;
use App\Models\Lawyer;
use App\Models\LegalRequest;
use App\Models\Message;
use App\Models\Specialty;
use App\Models\Tenant;
use App\Models\WhatsAppAccount;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::factory()->create();
        $this->actingAsTenant($this->tenant);
    }

    public function test_legal_request_relations(): void
    {
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $specialty = Specialty::factory()->create(['tenant_id' => $this->tenant->id]);
        $lawyer = Lawyer::factory()->create(['tenant_id' => $this->tenant->id]);
        $lawyer->specialties()->attach($specialty);

        $request = LegalRequest::factory()->create([
            'client_id' => $client->id,
            'specialty_id' => $specialty->id,
            'lawyer_id' => $lawyer->id,
            'status' => LegalRequestStatus::Assigned,
        ]);

        $request->refresh()->load('client', 'specialty', 'lawyer');

        $this->assertTrue($request->client->is($client));
        $this->assertTrue($request->specialty->is($specialty));
        $this->assertTrue($request->lawyer->is($lawyer));
        $this->assertSame(LegalRequestStatus::Assigned, $request->status);
        $this->assertNotNull($request->requested_at);
        $this->assertTrue($lawyer->specialties()->first()->is($specialty));
        $this->assertSame(1, $client->legalRequests()->count());
    }

    public function test_conversation_messages_and_service_window(): void
    {
        $conversation = Conversation::factory()->create([
            'client_id' => Client::factory()->create(['tenant_id' => $this->tenant->id])->id,
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'direction' => 'inbound',
            'wamid' => 'wamid.TEST1',
            'type' => 'text',
            'body' => 'Hola',
        ]);

        $this->assertSame(1, $conversation->messages()->count());
        $this->assertTrue($conversation->isWithinServiceWindow());
        $this->assertFalse($conversation->isHandledByHuman());

        $conversation->update(['window_expires_at' => now()->subMinute()]);
        $this->assertFalse($conversation->fresh()->isWithinServiceWindow());
    }

    public function test_duplicate_whatsapp_message_ids_are_rejected(): void
    {
        $conversation = Conversation::factory()->create([
            'client_id' => Client::factory()->create(['tenant_id' => $this->tenant->id])->id,
        ]);

        $data = ['conversation_id' => $conversation->id, 'direction' => 'inbound', 'wamid' => 'wamid.DUP', 'type' => 'text'];
        Message::create($data);

        $this->expectException(QueryException::class);
        Message::create($data);
    }

    public function test_whatsapp_access_token_is_encrypted_at_rest(): void
    {
        $account = WhatsAppAccount::factory()->create([
            'tenant_id' => $this->tenant->id,
            'access_token' => 'EAAG-super-secreto',
        ]);

        $raw = DB::table('whatsapp_accounts')->where('id', $account->id)->value('access_token');

        $this->assertNotSame('EAAG-super-secreto', $raw);
        $this->assertStringNotContainsString('super-secreto', $raw);
        $this->assertSame('EAAG-super-secreto', $account->fresh()->access_token);
        $this->assertArrayNotHasKey('access_token', $account->toArray());
    }

    public function test_changes_are_audited_without_secrets(): void
    {
        $account = WhatsAppAccount::factory()->create(['tenant_id' => $this->tenant->id]);
        $account->update(['name' => 'Línea nueva', 'access_token' => 'otro-token']);

        $log = AuditLog::where('auditable_type', $account->getMorphClass())
            ->where('auditable_id', $account->id)
            ->where('event', 'updated')
            ->firstOrFail();

        $this->assertSame($this->tenant->id, $log->tenant_id);
        $this->assertSame('Línea nueva', $log->new_values['name']);
        $this->assertArrayNotHasKey('access_token', $log->new_values);
        $this->assertArrayNotHasKey('access_token', $log->old_values ?? []);
    }

    public function test_deleting_a_client_with_requests_is_blocked(): void
    {
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        LegalRequest::factory()->create(['client_id' => $client->id]);

        $this->expectException(QueryException::class);
        $client->forceDelete();
    }
}
