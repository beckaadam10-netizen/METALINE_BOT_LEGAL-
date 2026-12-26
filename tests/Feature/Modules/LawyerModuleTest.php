<?php

namespace Tests\Feature\Modules;

use App\Authorization\PermissionRegistry;
use App\Filament\Resources\Lawyers\Pages\CreateLawyer;
use App\Filament\Resources\Lawyers\Pages\ListLawyers;
use App\Models\Lawyer;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LawyerModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_a_lawyer_with_specialties_and_panel_user(): void
    {
        $tenant = $this->provisionedTenant();
        $admin = $this->studioUser($tenant, PermissionRegistry::ROLE_ADMIN);
        $panelUser = $this->studioUser($tenant, PermissionRegistry::ROLE_LAWYER);
        $this->enterStudioPanel($admin, $tenant);

        $specialties = Specialty::whereIn('slug', ['laboral', 'familiar'])->pluck('id')->all();

        Livewire::test(CreateLawyer::class)
            ->fillForm([
                'full_name' => 'Dra. Elena Vargas',
                'license_number' => 'MAT-123',
                'phone' => '70011122',
                'specialties' => $specialties,
                'user_id' => $panelUser->id,
                'receives_notifications' => true,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lawyer = Lawyer::where('full_name', 'Dra. Elena Vargas')->firstOrFail();
        $this->assertSame($tenant->id, $lawyer->tenant_id);
        $this->assertSame($panelUser->id, $lawyer->user_id);
        $this->assertEqualsCanonicalizing($specialties, $lawyer->specialties()->pluck('specialties.id')->all());
    }

    public function test_cannot_link_a_user_from_another_studio(): void
    {
        $a = $this->provisionedTenant();
        $b = $this->provisionedTenant();
        $outsider = $this->studioUser($b, PermissionRegistry::ROLE_LAWYER);
        $this->enterStudioPanel($this->studioUser($a, PermissionRegistry::ROLE_ADMIN), $a);

        Livewire::test(CreateLawyer::class)
            ->fillForm(['full_name' => 'Intruso', 'user_id' => $outsider->id])
            ->call('create')
            ->assertHasFormErrors(['user_id']);

        $this->assertSame(0, Lawyer::where('full_name', 'Intruso')->count());
    }

    public function test_cannot_attach_a_specialty_from_another_studio(): void
    {
        $a = $this->provisionedTenant();
        $b = $this->provisionedTenant();
        $foreignSpecialty = Specialty::withoutTenancy()->where('tenant_id', $b->id)->first();
        $this->enterStudioPanel($this->studioUser($a, PermissionRegistry::ROLE_ADMIN), $a);

        Livewire::test(CreateLawyer::class)
            ->fillForm(['full_name' => 'Abogado X', 'specialties' => [$foreignSpecialty->id]])
            ->call('create')
            ->assertHasFormErrors(['specialties']);

        $this->assertSame(0, Lawyer::withoutTenancy()->where('full_name', 'Abogado X')->count());
    }

    public function test_list_is_isolated_per_studio(): void
    {
        $a = $this->provisionedTenant();
        $b = $this->provisionedTenant();
        $mine = Lawyer::factory()->create(['tenant_id' => $a->id]);
        $foreign = Lawyer::factory()->create(['tenant_id' => $b->id]);

        $this->enterStudioPanel($this->studioUser($a, PermissionRegistry::ROLE_ASSISTANT), $a);

        Livewire::test(ListLawyers::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$foreign]);
    }

    public function test_permissions_by_role(): void
    {
        $tenant = $this->provisionedTenant(['slug' => 'estudio-a']);
        $assistant = $this->studioUser($tenant, PermissionRegistry::ROLE_ASSISTANT);
        $lawyerUser = $this->studioUser($tenant, PermissionRegistry::ROLE_LAWYER);

        // El asistente ve abogados pero no los crea; el abogado no ve el módulo.
        $this->actingAs($assistant)->get('/admin/estudio-a/abogados')->assertOk();
        $this->actingAs($assistant)->get('/admin/estudio-a/abogados/create')->assertForbidden();
        $this->actingAs($lawyerUser)->get('/admin/estudio-a/abogados')->assertForbidden();

        $this->assertInstanceOf(User::class, $lawyerUser);
    }
}
