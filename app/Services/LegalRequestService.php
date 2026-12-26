<?php

namespace App\Services;

use App\Enums\LegalRequestStatus;
use App\Models\AuditLog;
use App\Models\Lawyer;
use App\Models\LegalRequest;
use App\Notifications\LegalRequestAssigned;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Reglas de negocio de las solicitudes. Lo usan el panel, el bot y la API de n8n,
 * para que una solicitud cambie siempre de la misma forma.
 */
class LegalRequestService
{
    /**
     * Asigna (o reasigna) un abogado y deja la solicitud en estado "Asignada".
     */
    public function assign(LegalRequest $request, Lawyer $lawyer, ?string $note = null): LegalRequest
    {
        if ((int) $lawyer->tenant_id !== (int) $request->tenant_id) {
            throw new InvalidArgumentException('El abogado no pertenece al mismo estudio que la solicitud.');
        }

        if (! $lawyer->is_active) {
            throw new InvalidArgumentException('No se puede asignar un abogado inactivo.');
        }

        if (! $request->status->isOpen() && $request->status !== LegalRequestStatus::Attended) {
            throw new InvalidArgumentException('La solicitud está cerrada. Reábrela antes de asignarla.');
        }

        $previousLawyerId = $request->lawyer_id;

        DB::transaction(function () use ($request, $lawyer, $note): void {
            $request->lawyer_id = $lawyer->id;
            $request->status = LegalRequestStatus::Assigned;
            $request->assigned_at = now();
            $request->internal_notes = $this->appendNote($request->internal_notes, $note);
            $request->save();
        });

        if ($previousLawyerId !== $lawyer->id && $lawyer->receives_notifications && $lawyer->user) {
            $lawyer->user->notify(new LegalRequestAssigned($request));
        }

        return $request;
    }

    /**
     * Cambia el estado respetando las transiciones permitidas y fija las fechas correspondientes.
     */
    public function changeStatus(LegalRequest $request, LegalRequestStatus $target, ?string $note = null): LegalRequest
    {
        $current = $request->status;

        if ($current === $target) {
            return $request;
        }

        if (! $current->canTransitionTo($target)) {
            throw new InvalidArgumentException("No se puede pasar de «{$current->getLabel()}» a «{$target->getLabel()}».");
        }

        if ($target === LegalRequestStatus::Assigned && ! $request->lawyer_id) {
            throw new InvalidArgumentException('Para marcarla como asignada, elige un abogado.');
        }

        $request->status = $target;

        match ($target) {
            LegalRequestStatus::Attended => $request->attended_at = now(),
            LegalRequestStatus::Closed => $request->closed_at = now(),
            LegalRequestStatus::Pending => $current === LegalRequestStatus::Closed ? $request->closed_at = null : null,
            default => null,
        };

        $request->internal_notes = $this->appendNote($request->internal_notes, $note);
        $request->save();

        return $request;
    }

    /**
     * Abogados activos sugeridos para la solicitud: primero los de su especialidad.
     *
     * @return array<int, string>
     */
    public function lawyerOptions(LegalRequest|int|null $requestOrSpecialty = null): array
    {
        $specialtyId = $requestOrSpecialty instanceof LegalRequest ? $requestOrSpecialty->specialty_id : $requestOrSpecialty;

        return Lawyer::query()
            ->where('is_active', true)
            ->with('specialties:id')
            ->orderBy('full_name')
            ->get()
            ->sortByDesc(fn (Lawyer $l) => $specialtyId && $l->specialties->contains('id', $specialtyId))
            ->mapWithKeys(fn (Lawyer $l) => [
                $l->id => $l->full_name.($specialtyId && $l->specialties->contains('id', $specialtyId) ? ' ★' : ''),
            ])
            ->all();
    }

    /**
     * Historial de la solicitud (auditoría) en orden cronológico inverso.
     *
     * @return Collection<int, AuditLog>
     */
    public function history(LegalRequest $request)
    {
        return AuditLog::query()
            ->where('auditable_type', $request->getMorphClass())
            ->where('auditable_id', $request->id)
            ->with('user:id,name')
            ->latest('id')
            ->get();
    }

    private function appendNote(?string $notes, ?string $note): ?string
    {
        if (blank($note)) {
            return $notes;
        }

        $line = '['.now()->format('d/m/Y H:i').' · '.(auth()->user()?->name ?? 'Sistema').'] '.trim($note);

        return trim(($notes ? $notes."\n" : '').$line);
    }
}
