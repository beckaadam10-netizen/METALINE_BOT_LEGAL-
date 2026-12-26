<?php

namespace App\Authorization;

/**
 * Catálogo único de permisos y roles por defecto.
 *
 * Nombre de permiso: "{módulo}.{acción}", por ejemplo "clients.update".
 * Los permisos son globales; los roles pertenecen a cada estudio (Spatie Permission con equipos = tenant_id).
 */
final class PermissionRegistry
{
    public const ROLE_ADMIN = 'admin_estudio';

    public const ROLE_LAWYER = 'abogado';

    public const ROLE_ASSISTANT = 'asistente';

    /**
     * Módulos del panel con su etiqueta y acciones disponibles.
     *
     * @var array<string, array{label: string, actions: list<string>}>
     */
    public const MODULES = [
        'dashboard' => ['label' => 'Dashboard', 'actions' => ['view']],
        'clients' => ['label' => 'Clientes', 'actions' => ['view', 'create', 'update', 'delete']],
        'lawyers' => ['label' => 'Abogados', 'actions' => ['view', 'create', 'update', 'delete']],
        'specialties' => ['label' => 'Especialidades', 'actions' => ['view', 'create', 'update', 'delete']],
        'legal_requests' => ['label' => 'Solicitudes', 'actions' => ['view', 'create', 'update', 'delete', 'assign']],
        'appointments' => ['label' => 'Citas', 'actions' => ['view', 'create', 'update', 'delete']],
        'conversations' => ['label' => 'Conversaciones', 'actions' => ['view', 'takeover']],
        'messages' => ['label' => 'Mensajes', 'actions' => ['view', 'create']],
        'bot_configuration' => ['label' => 'Configuración del bot', 'actions' => ['view', 'update']],
        'whatsapp' => ['label' => 'Integración WhatsApp', 'actions' => ['view', 'update']],
        'reports' => ['label' => 'Reportes', 'actions' => ['view', 'export']],
        'users' => ['label' => 'Usuarios y permisos', 'actions' => ['view', 'create', 'update', 'delete']],
        'audit' => ['label' => 'Auditoría', 'actions' => ['view']],
    ];

    public const ACTION_LABELS = [
        'view' => 'Ver',
        'create' => 'Crear',
        'update' => 'Editar',
        'delete' => 'Eliminar',
        'assign' => 'Asignar abogado',
        'takeover' => 'Tomar / devolver conversación',
        'export' => 'Exportar',
    ];

    public const ROLE_LABELS = [
        self::ROLE_ADMIN => 'Administrador del estudio',
        self::ROLE_LAWYER => 'Abogado',
        self::ROLE_ASSISTANT => 'Asistente',
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $permissions = [];

        foreach (self::MODULES as $module => $config) {
            foreach ($config['actions'] as $action) {
                $permissions[] = "{$module}.{$action}";
            }
        }

        return $permissions;
    }

    /**
     * Permisos iniciales de cada rol del sistema (luego editables por el estudio).
     *
     * @return array<string, list<string>>
     */
    public static function defaultRoles(): array
    {
        return [
            self::ROLE_ADMIN => self::all(),
            self::ROLE_LAWYER => [
                'dashboard.view',
                'clients.view', 'clients.update',
                'specialties.view',
                'legal_requests.view', 'legal_requests.update',
                'appointments.view', 'appointments.create', 'appointments.update',
                'conversations.view', 'conversations.takeover',
                'messages.view', 'messages.create',
                'reports.view',
            ],
            self::ROLE_ASSISTANT => [
                'dashboard.view',
                'clients.view', 'clients.create', 'clients.update',
                'lawyers.view',
                'specialties.view',
                'legal_requests.view', 'legal_requests.create', 'legal_requests.update', 'legal_requests.assign',
                'appointments.view', 'appointments.create', 'appointments.update', 'appointments.delete',
                'conversations.view', 'conversations.takeover',
                'messages.view', 'messages.create',
            ],
        ];
    }

    public static function label(string $permission): string
    {
        [$module, $action] = explode('.', $permission, 2);

        return (self::MODULES[$module]['label'] ?? $module).' · '.(self::ACTION_LABELS[$action] ?? $action);
    }
}
