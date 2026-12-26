<?php

namespace App\Services;

use App\Authorization\PermissionRegistry;
use App\Enums\BotMenuType;
use App\Enums\BotOptionAction;
use App\Enums\KeywordAction;
use App\Enums\KeywordMatchType;
use App\Models\BotConfiguration;
use App\Models\BotKeyword;
use App\Models\BotMenu;
use App\Models\BotOption;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Deja un estudio jurídico nuevo listo para usar: configuración del bot,
 * especialidades, menú principal, submenús y palabras clave por defecto.
 *
 * Es idempotente: si el estudio ya tiene contenido, no lo duplica ni lo pisa.
 */
class TenantProvisioner
{
    /**
     * Especialidades por defecto con sus opciones de submenú.
     *
     * @var array<string, array{name: string, options: list<string>}>
     */
    public const SPECIALTIES = [
        'penal' => ['name' => 'Derecho penal', 'options' => ['Denuncias', 'Defensa penal', 'Audiencias', 'Procesos penales', 'Otras consultas']],
        'civil' => ['name' => 'Derecho civil', 'options' => ['Contratos', 'Procesos civiles', 'Deudas', 'Propiedades', 'Otras consultas']],
        'laboral' => ['name' => 'Derecho laboral', 'options' => ['Despidos', 'Beneficios sociales', 'Finiquitos', 'Derechos laborales', 'Otras consultas']],
        'familiar' => ['name' => 'Derecho familiar', 'options' => ['Asistencia familiar', 'Divorcios', 'Guarda', 'Régimen de visitas', 'Otras consultas']],
        'comercial' => ['name' => 'Derecho comercial', 'options' => ['Contratos comerciales', 'Constitución de empresas', 'Cobros', 'Asesoría empresarial', 'Otras consultas']],
    ];

    public function __construct(private readonly TenantContext $context) {}

    public function provision(Tenant $tenant): void
    {
        $this->context->run($tenant, function () use ($tenant): void {
            DB::transaction(function () use ($tenant): void {
                $this->configuration($tenant);
                $specialties = $this->specialties();
                $this->menus($specialties);
                $this->keywords();
                $this->roles($tenant);
            });
        });
    }

    private function configuration(Tenant $tenant): void
    {
        BotConfiguration::firstOrCreate([], [
            'is_enabled' => true,
            'processing_mode' => 'n8n',
            'welcome_message' => "¡Bienvenido a {$tenant->name}!\nEstamos aquí para ayudarte.\nSelecciona una opción:",
            'fallback_message' => 'No entendí tu respuesta. Elige una opción de la lista o escribe su número. Escribe *menú* para volver al inicio.',
            'privacy_notice' => 'Por tu seguridad, no envíes documentos ni datos sensibles por este medio. Un abogado te pedirá lo necesario en la consulta.',
            'handoff_message' => 'Te comunicamos con un abogado. En breve una persona del estudio continuará la conversación.',
            'handoff_return_message' => 'La conversación vuelve al asistente automático. Escribe *menú* para ver las opciones.',
            'out_of_hours_enabled' => true,
            'out_of_hours_message' => 'Nuestro horario de atención es de lunes a viernes de 08:30 a 18:30. Registraremos tu consulta y te contactaremos en horario hábil.',
            'business_hours' => [
                'mon' => [['08:30', '12:30'], ['14:30', '18:30']],
                'tue' => [['08:30', '12:30'], ['14:30', '18:30']],
                'wed' => [['08:30', '12:30'], ['14:30', '18:30']],
                'thu' => [['08:30', '12:30'], ['14:30', '18:30']],
                'fri' => [['08:30', '12:30'], ['14:30', '18:30']],
                'sat' => [],
                'sun' => [],
            ],
            'holidays' => [],
            'data_collection_prompts' => [
                'full_name' => 'Para registrar tu consulta, indícanos tu *nombre completo*.',
                'reason' => 'Cuéntanos en pocas palabras el *motivo general* de tu consulta (sin datos sensibles).',
                'contact_phone' => '¿A qué *número de contacto* podemos llamarte? Si es este mismo, escribe *este*.',
                'availability' => '¿Qué *días y horarios* te quedan mejor para que te atendamos?',
                'confirmation' => 'Gracias, {nombre}. Registramos tu solicitud {referencia}. Un abogado del área de {especialidad} se comunicará contigo.',
            ],
            'max_invalid_attempts' => 3,
            'session_timeout_minutes' => 720,
            'handoff_notify_channels' => ['email'],
            'handoff_notify_emails' => array_values(array_filter([$tenant->contact_email])),
        ]);
    }

    /**
     * @return array<string, Specialty>
     */
    private function specialties(): array
    {
        $result = [];
        $order = 1;

        foreach (self::SPECIALTIES as $slug => $data) {
            $result[$slug] = Specialty::firstOrCreate(
                ['slug' => $slug],
                ['name' => $data['name'], 'sort_order' => $order++, 'is_active' => true],
            );
        }

        return $result;
    }

    /**
     * @param  array<string, Specialty>  $specialties
     */
    private function menus(array $specialties): void
    {
        if (BotMenu::where('key', 'main')->exists()) {
            return;
        }

        $main = BotMenu::create([
            'key' => 'main',
            'title' => 'Menú principal',
            'body' => 'Selecciona el área de tu consulta o la acción que necesitas.',
            'footer' => 'Escribe el número de la opción',
            'button_label' => 'Ver opciones',
            'type' => BotMenuType::List,
            'is_root' => true,
            'sort_order' => 0,
        ]);

        $number = 1;

        foreach ($specialties as $slug => $specialty) {
            $submenu = BotMenu::create([
                'parent_id' => $main->id,
                'specialty_id' => $specialty->id,
                'key' => $slug,
                'title' => $specialty->name,
                'body' => "¿Sobre qué tema de {$specialty->name} es tu consulta?",
                'footer' => 'Escribe el número de la opción',
                'button_label' => 'Ver temas',
                'type' => BotMenuType::List,
                'sort_order' => $number,
            ]);

            BotOption::create([
                'bot_menu_id' => $main->id,
                'number' => $number,
                'label' => $specialty->name,
                'action' => BotOptionAction::Submenu,
                'target_menu_id' => $submenu->id,
                'specialty_id' => $specialty->id,
                'sort_order' => $number,
            ]);

            $optionNumber = 1;

            foreach (self::SPECIALTIES[$slug]['options'] as $label) {
                BotOption::create([
                    'bot_menu_id' => $submenu->id,
                    'number' => $optionNumber,
                    'label' => $label,
                    'action' => BotOptionAction::CollectData,
                    'specialty_id' => $specialty->id,
                    'sort_order' => $optionNumber,
                ]);
                $optionNumber++;
            }

            BotOption::create([
                'bot_menu_id' => $submenu->id,
                'number' => $optionNumber,
                'label' => 'Volver al menú',
                'action' => BotOptionAction::MainMenu,
                'sort_order' => $optionNumber,
            ]);

            $number++;
        }

        BotOption::create([
            'bot_menu_id' => $main->id,
            'number' => $number,
            'label' => 'Agendar una consulta',
            'description' => 'Solicita, consulta o reprograma tu cita',
            'action' => BotOptionAction::Appointment,
            'sort_order' => $number,
        ]);

        $number++;

        BotOption::create([
            'bot_menu_id' => $main->id,
            'number' => $number,
            'label' => 'Hablar con un abogado',
            'description' => 'Te atiende una persona del estudio',
            'action' => BotOptionAction::Handoff,
            'sort_order' => $number,
        ]);
    }

    private function keywords(): void
    {
        $defaults = [
            ['keyword' => 'menu', 'match_type' => KeywordMatchType::Exact, 'action' => KeywordAction::MainMenu, 'priority' => 100],
            ['keyword' => 'inicio', 'match_type' => KeywordMatchType::Exact, 'action' => KeywordAction::MainMenu, 'priority' => 90],
            ['keyword' => 'hola', 'match_type' => KeywordMatchType::StartsWith, 'action' => KeywordAction::MainMenu, 'priority' => 50],
            ['keyword' => 'abogado', 'match_type' => KeywordMatchType::Contains, 'action' => KeywordAction::Handoff, 'priority' => 80],
            ['keyword' => 'cancelar', 'match_type' => KeywordMatchType::Exact, 'action' => KeywordAction::Cancel, 'priority' => 95],
            ['keyword' => 'cita', 'match_type' => KeywordMatchType::Contains, 'action' => KeywordAction::Appointment, 'priority' => 40],
        ];

        foreach ($defaults as $keyword) {
            BotKeyword::firstOrCreate(['keyword' => $keyword['keyword']], $keyword);
        }
    }

    /**
     * Crea (si faltan) todos los permisos globales del catálogo.
     */
    public static function syncPermissions(): void
    {
        foreach (PermissionRegistry::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Roles del sistema del estudio con sus permisos por defecto (no pisa ajustes existentes).
     */
    private function roles(Tenant $tenant): void
    {
        static::syncPermissions();

        foreach (PermissionRegistry::defaultRoles() as $name => $permissions) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web', 'tenant_id' => $tenant->id]);

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($permissions);
            }
        }
    }
}
