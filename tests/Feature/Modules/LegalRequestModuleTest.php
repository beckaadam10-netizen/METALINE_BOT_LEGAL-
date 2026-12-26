<?php

namespace Tests\Feature\Modules;

use App\Authorization\PermissionRegistry;
use App\Enums\LegalRequestStatus;
use App\Filament\Resources\LegalRequests\Pages\CreateLegalRequest;
use App\Filament\Resources\LegalRequests\Pages\ListLegalRequests;
use App\Filament\Resources\LegalRequests\Pages\ViewLegalRequest;
use App\Models\Client;
use App\Models\Lawyer;
use App\Models\LegalRequest;
use App\Models\Specialty;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\LegalRequestAssigned;
use App\Services\LegalRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class LegalRequestModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = $this->provisionedTenant(['slug' => 'estudio-a']);
    }

    private function request(array $attributes = []): LegalRequest
    {
        return LegalRequest::factory()->create(array_merge([
            'client_id' => Client::factory()->create(['tenant_id' => $this->tenant->id])->id,
        ], $attributes));
    }

    private function lawyerWithUser(array $attributes = []): array
    {
        $user = $this->studioUser($this->tenant, PermissionRegistry::ROLE_LAWYER);
        $lawyer = Lawyer::factory()->create(array_merge(['tenant_id' => $this->tenant->id, 'user_id' => $user->id], $attributes));

        return [$lawyer, $user];
    }

    public function test_status_transitions_follow_the_rules(): void
    {
        $this->actingAsTenant($this->tenant);
        $service = app(LegalRequestService::class);
        $request = $this->request();

        $service->changeStatus($request, LegalRequestStatus::InReview);
        $this->assertSame(LegalRequestStatus::InReview, $request->fresh()->status);

        $service->changeStatus($request, LegalRequestStatus::Attended);
        $this->assertNotNull($request->fresh()->attended_at);

        $service->changeStatus($request, LegalRequestStatus::Closed);
        $this->assertNotNull($request->fresh()->closed_at);

        // Reabrir limpia la fecha de cierre.
        $service->changeStatus($request, LegalRequestStatus::Pending);
        $this->assertNull($request->fresh()->closed_at);

        $this->expectException(InvalidArgumentException::class);
        $service->changeStatus($request->fresh(), LegalRequestStatus::Attended); // pendiente → atendida no permitido
    }

    public function test_cannot_mark_assigned_without_lawyer(): void
    {
        $this->actingAsTenant($this->tenant);

        $this->expectException(InvalidArgumentException::class);
        app(LegalRequestService::class)->changeStatus($this->request(), LegalRequestStatus::Assigned);
    }

    public function test_assigning_sets_status_date_and_notifies_the_lawyer(): void
    {
        Notification::fake();
        $this->actingAsTenant($this->tenant);
        [$lawyer, $lawyerUser] = $this->lawyerWithUser();
        $request = $this->request();

        app(LegalRequestService::class)->assign($request, $lawyer, 'Caso laboral urgente');

        $request->refresh();
        $this->assertSame(LegalRequestStatus::Assigned, $request->status);
        $this->assertSame($lawyer->id, $request->lawyer_id);
        $this->assertNotNull($request->assigned_at);
        $this->assertStringContainsString('Caso laboral urgente', $request->internal_notes);
        Notification::assertSentTo($lawyerUser, LegalRequestAssigned::class);
    }

    public function test_cannot_assign_inactive_or_foreign_lawyer(): void
    {
        $this->actingAsTenant($this->tenant);
        $service = app(LegalRequestService::class);
        $request = $this->request();
        $inactive = Lawyer::factory()->create(['tenant_id' => $this->tenant->id, 'is_active' => false]);
        $foreign = Lawyer::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        try {
            $service->assign($request, $inactive);
            $this->fail('Debió rechazar al abogado inactivo');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);
        $service->assign($request, $foreign);
    }

    public function test_assign_action_from_the_panel(): void
    {
        Notification::fake();
        [$lawyer] = $this->lawyerWithUser();
        $assistant = $this->studioUser($this->tenant, PermissionRegistry::ROLE_ASSISTANT);
        $request = $this->request();
        $this->enterStudioPanel($assistant, $this->tenant);

        Livewire::test(ViewLegalRequest::class, ['record' => $request->getRouteKey()])
            ->callAction('assign', ['lawyer_id' => $lawyer->id, 'note' => 'Asignado por recepción'])
            ->assertHasNoActionErrors();

        $this->assertSame($lawyer->id, $request->fresh()->lawyer_id);
    }

    public function test_change_status_action_from_the_panel(): void
    {
        $admin = $this->studioUser($this->tenant, PermissionRegistry::ROLE_ADMIN);
        $request = $this->request();
        $this->enterStudioPanel($admin, $this->tenant);

        Livewire::test(ViewLegalRequest::class, ['record' => $request->getRouteKey()])
            ->callAction('changeStatus', ['status' => 'in_review'])
            ->assertHasNoActionErrors();

        $this->assertSame(LegalRequestStatus::InReview, $request->fresh()->status);
    }

    public function test_create_request_from_panel_with_lawyer_assigns_it(): void
    {
        Notification::fake();
        [$lawyer] = $this->lawyerWithUser();
        $admin = $this->studioUser($this->tenant, PermissionRegistry::ROLE_ADMIN);
        $this->enterStudioPanel($admin, $this->tenant);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $specialty = Specialty::where('slug', 'laboral')->first();

        Livewire::test(CreateLegalRequest::class)
            ->fillForm([
                'client_id' => $client->id,
                'specialty_id' => $specialty->id,
                'type' => 'consultation',
                'reason' => 'Despido sin pago de beneficios',
                'lawyer_id' => $lawyer->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $request = LegalRequest::where('client_id', $client->id)->firstOrFail();
        $this->assertSame('SOL-000001', $request->reference);
        $this->assertSame(LegalRequestStatus::Assigned, $request->status);
        $this->assertSame($lawyer->id, $request->lawyer_id);
    }

    public function test_cannot_create_request_for_a_client_of_another_studio(): void
    {
        $admin = $this->studioUser($this->tenant, PermissionRegistry::ROLE_ADMIN);
        $foreignClient = Client::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
        $this->enterStudioPanel($admin, $this->tenant);

        Livewire::test(CreateLegalRequest::class)
            ->fillForm(['client_id' => $foreignClient->id, 'type' => 'consultation'])
            ->call('create')
            ->assertHasFormErrors(['client_id']);
    }

    public function test_lawyer_without_assign_permission_only_sees_own_requests(): void
    {
        [$lawyer, $lawyerUser] = $this->lawyerWithUser();
        $mine = $this->request(['lawyer_id' => $lawyer->id, 'status' => 'assigned']);
        $others = $this->request();

        $this->enterStudioPanel($lawyerUser, $this->tenant);

        Livewire::test(ListLegalRequests::class)
            ->set('activeTab', 'all')
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$others]);

        $this->assertFalse($lawyerUser->can('view', $others));
        $this->assertFalse($lawyerUser->can('assign', $mine));
        // No se revela siquiera que la solicitud existe.
        $this->actingAs($lawyerUser)->get("/admin/estudio-a/solicitudes/{$others->id}")->assertNotFound();
    }

    public function test_assistant_sees_all_requests_of_the_studio_only(): void
    {
        $assistant = $this->studioUser($this->tenant, PermissionRegistry::ROLE_ASSISTANT);
        $mine = $this->request();
        $other = Tenant::factory()->create();
        $foreign = LegalRequest::factory()->create(['client_id' => Client::factory()->create(['tenant_id' => $other->id])->id]);

        $this->enterStudioPanel($assistant, $this->tenant);

        Livewire::test(ListLegalRequests::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$foreign]);
    }

    public function test_tabs_filter_by_status(): void
    {
        $admin = $this->studioUser($this->tenant, PermissionRegistry::ROLE_ADMIN);
        $new = $this->request();
        $closed = $this->request(['status' => 'closed']);
        $this->enterStudioPanel($admin, $this->tenant);

        Livewire::test(ListLegalRequests::class)
            ->assertCanSeeTableRecords([$new])
            ->assertCanNotSeeTableRecords([$closed])
            ->set('activeTab', 'closed')
            ->assertCanSeeTableRecords([$closed])
            ->assertCanNotSeeTableRecords([$new]);
    }

    public function test_history_is_recorded(): void
    {
        $this->actingAsTenant($this->tenant);
        $request = $this->request();
        app(LegalRequestService::class)->changeStatus($request, LegalRequestStatus::InReview);

        $history = app(LegalRequestService::class)->history($request);
        $this->assertSame(['updated', 'created'], $history->pluck('event')->all());
        $this->assertSame('in_review', $history->first()->new_values['status']);
    }

    public function test_specialties_page_access(): void
    {
        $lawyerUser = $this->studioUser($this->tenant, PermissionRegistry::ROLE_LAWYER);
        $admin = $this->studioUser($this->tenant, PermissionRegistry::ROLE_ADMIN);

        $this->actingAs($admin)->get('/admin/estudio-a/especialidades')->assertOk()->assertSee('Derecho laboral');
        $this->actingAs($lawyerUser)->get('/admin/estudio-a/especialidades')->assertOk();
        $this->assertFalse($lawyerUser->can('create', Specialty::class));
        $this->assertInstanceOf(User::class, $admin);
    }
}
