<?php

namespace Database\Seeders;

use App\Enums\LegalRequestStatus;
use App\Models\Client;
use App\Models\Lawyer;
use App\Models\LegalRequest;
use App\Models\Specialty;
use App\Models\Tenant;
use App\Services\LegalRequestService;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Clientes y solicitudes ficticias para el estudio demo (solo desarrollo).
 * No se ejecuta si el estudio ya tiene solicitudes.
 */
class DemoDataSeeder extends Seeder
{
    private const SAMPLES = [
        ['Rosa Mamani', '59171110001', 'laboral', 'Despido sin pago de beneficios sociales', 'Mañanas', 'new'],
        ['Carlos Gutiérrez', '59171110002', 'familiar', 'Consulta sobre asistencia familiar para dos hijos', 'Tardes', 'new'],
        ['Ana Flores', '59171110003', 'civil', 'Contrato de alquiler incumplido', 'Lunes y miércoles', 'pending'],
        ['Luis Choque', '59171110004', 'penal', 'Necesita defensa en audiencia próxima', 'Cualquier horario', 'assigned'],
        ['Patricia Rojas', '59171110005', 'comercial', 'Constitución de una empresa unipersonal', 'Viernes', 'in_review'],
        ['Jorge Vargas', '59171110006', 'civil', 'Cobro de deuda de un préstamo', 'Tardes', 'attended'],
        ['Elena Quispe', '59171110007', 'laboral', 'Cálculo de finiquito', 'Mañanas', 'closed'],
    ];

    public function run(): void
    {
        $tenant = Tenant::where('slug', 'estudio-demo')->firstOrFail();

        app(TenantContext::class)->run($tenant, function (): void {
            if (LegalRequest::exists()) {
                $this->command?->info('El estudio demo ya tiene solicitudes; no se agregan datos de ejemplo.');

                return;
            }

            $service = app(LegalRequestService::class);
            $lawyer = Lawyer::first();

            foreach (self::SAMPLES as $i => [$name, $waId, $specialty, $reason, $availability, $status]) {
                $client = Client::firstOrCreate(
                    ['wa_id' => $waId],
                    ['full_name' => $name, 'whatsapp_name' => explode(' ', $name)[0], 'availability' => $availability, 'last_interaction_at' => now()->subHours($i * 5)],
                );

                $request = LegalRequest::create([
                    'client_id' => $client->id,
                    'specialty_id' => Specialty::where('slug', $specialty)->value('id'),
                    'reason' => $reason,
                    'availability' => $availability,
                    'requested_at' => now()->subHours($i * 5),
                ]);

                $target = LegalRequestStatus::from($status);

                if (in_array($target, [LegalRequestStatus::Assigned, LegalRequestStatus::Attended, LegalRequestStatus::Closed], true) && $lawyer) {
                    $service->assign($request, $lawyer);
                }

                match ($target) {
                    LegalRequestStatus::Pending, LegalRequestStatus::InReview => $service->changeStatus($request, $target),
                    LegalRequestStatus::Attended => $service->changeStatus($request, $target),
                    LegalRequestStatus::Closed => $service->changeStatus($service->changeStatus($request, LegalRequestStatus::Attended), $target),
                    default => null,
                };
            }

            $this->command?->info('Datos de ejemplo: '.count(self::SAMPLES).' clientes y solicitudes.');
        });
    }
}
