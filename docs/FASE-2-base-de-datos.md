# Fase 2: Base de datos

**Fecha:** 2026-12-26 · **Estado:** completada, pendiente de validación

## Cambios de entorno respecto de la Fase 1

| Tema | Decisión |
|---|---|
| PHP | **8.4.29** en `C:\php84` (el PHP 8.2 de XAMPP no alcanza: Filament y Spatie exigen 8.3+ y 8.2 queda sin soporte el 31-12-2026). XAMPP no se modificó. |
| Laravel | **13.49** (con PHP 8.4 ya era posible usarlo y Filament 4 lo soporta). |
| Paquetes | `filament/filament` 4.17, `spatie/laravel-permission` 8.6 (equipos = `tenant_id`), `spatie/laravel-backup` 10.6. |
| Auditoría | Tabla `audit_logs` **propia** (trait `Auditable`). Se descartó `spatie/laravel-activitylog` v5 porque no permite renombrar su tabla ni guarda `tenant_id`. |
| Base de datos | MariaDB 10.4 de XAMPP: `metaline_legal_bot` (desarrollo) y `metaline_legal_bot_test` (pruebas). |

## Archivos creados o modificados

**Migraciones** (`database/migrations/`), en orden:

| Archivo | Tabla(s) |
|---|---|
| `2026_12_26_000001` | `tenants` |
| `2026_12_26_000002` | `users` (+ `is_super_admin`, `is_active`, `last_login_at`) y pivote `tenant_user` |
| `2026_12_26_000003` | `whatsapp_accounts` (`phone_number_id` único, token cifrado) |
| `2026_12_26_000004` | `specialties` |
| `2026_12_26_000005` | `lawyers` y pivote `lawyer_specialty` |
| `2026_12_26_000006` | `clients` (único `tenant_id + wa_id`) |
| `2026_12_26_000007` | `bot_configurations` (una por estudio) |
| `2026_12_26_000008` | `bot_menus` (árbol de menús, clave única por estudio) |
| `2026_12_26_000009` | `bot_options` (número único dentro de cada menú) |
| `2026_12_26_000010` | `bot_keywords` |
| `2026_12_26_000011` | `conversations` (modo bot/humano, estado, ventana de 24 h) |
| `2026_12_26_000012` | `legal_requests` (referencia `SOL-000001` por estudio) |
| `2026_12_26_000013` | `appointments` (con enlace a la cita reprogramada) |
| `2026_12_26_000014` | `messages` (`wamid` único, para no procesar mensajes duplicados) |
| `2026_12_26_000015` | `whatsapp_templates` |
| `2026_12_26_000016` | `audit_logs` |
| `2026_12_25_233148` | Tablas de Spatie Permission con `tenant_id` |

**Multiempresa:** `app/Tenancy/TenantContext.php`, `TenantScope.php`, `MissingTenantException.php` y `app/Models/Concerns/BelongsToTenant.php`.
**Auditoría:** `app/Models/Concerns/Auditable.php` y `app/Models/AuditLog.php`.
**Modelos (16):** `Tenant`, `User` (modificado), `Lawyer`, `Client`, `Specialty`, `LegalRequest`, `Appointment`, `Conversation`, `Message`, `BotConfiguration`, `BotMenu`, `BotOption`, `BotKeyword`, `WhatsAppAccount`, `WhatsAppTemplate`, `AuditLog`.
**Enums (17)** en `app/Enums/`, con etiqueta en español y color para el panel (estados de solicitud, cita, mensaje, etc.).
**Servicio:** `app/Services/TenantProvisioner.php`.
**Seeders y factories:** `database/seeders/DatabaseSeeder.php` y 7 factories nuevas.
**Configuración:** `config/permission.php` (equipos activados con `tenant_id`), `.env.example`, `phpunit.xml` (MySQL), `app/Providers/AppServiceProvider.php`, y el panel Filament base (`app/Providers/Filament/AdminPanelProvider.php`, sin personalizar aún).

## Funcionalidades

### Aislamiento entre estudios
- Todo modelo con `BelongsToTenant` se filtra automáticamente por el estudio activo (`TenantContext`).
- Al crear un registro se completa `tenant_id`. **Si no hay estudio activo, se rechaza** (`MissingTenantException`), así que nada puede quedar huérfano.
- No se puede mover un registro de un estudio a otro.
- `Model::withoutTenancy()` existe solo para procesos de plataforma (webhook de Meta, super admin).
- `TenantContext` es *scoped*: se reinicia en cada petición y en cada job de la cola.

### Alta de un estudio (`TenantProvisioner`)
Un estudio nuevo queda listo con:
- **Configuración del bot:** mensajes de bienvenida, mensaje para respuestas no entendidas, aviso de privacidad, derivación, fuera de horario, horario de lunes a viernes de 08:30 a 12:30 y de 14:30 a 18:30, y los textos para pedir nombre, motivo, teléfono y disponibilidad.
- **Las 5 especialidades del documento.**
- **El menú principal** con las 7 opciones, en formato de lista interactiva.
- **Un submenú por especialidad** con sus 5 temas y la opción «Volver al menú».
- **Palabras clave:** `menu`, `inicio`, `hola`, `abogado`, `cancelar` y `cita`.

Se puede ejecutar varias veces sin duplicar nada. Todo el contenido se edita después desde el panel (Fase 6).

### Otros
- `WhatsAppAccount.access_token` y `app_secret` se guardan **cifrados** y no aparecen en `toArray()` ni en la auditoría.
- La auditoría registra altas, cambios y bajas, con el estudio, el usuario, la IP y los valores anterior y nuevo.
- No se puede borrar un cliente que tiene solicitudes (clave foránea `restrict`).

## Notas
- **Límites de WhatsApp:** los títulos de fila tienen como máximo 24 caracteres. Por eso «Asesoramiento empresarial» (25) quedó como **«Asesoría empresarial»**. Se puede cambiar desde el panel, que validará el límite.
- **Acentos:** MySQL compara sin distinguir acentos (`utf8mb4_unicode_ci`). La palabra clave `menu` también reconoce «menú» y no se pueden registrar las dos.
- **Credenciales de desarrollo:** el super admin local se crea con `SEED_SUPERADMIN_EMAIL` y `SEED_SUPERADMIN_PASSWORD` del archivo `.env`, que no se versiona.
- **Pendiente para la Fase 5:** validar en los formularios que las relaciones (cliente, abogado, especialidad) pertenezcan al mismo estudio. Los selectores del panel ya vendrán filtrados por el scope.

## Pruebas

```
php artisan test → 20 pruebas, 135 verificaciones, todas OK
```

| Archivo | Qué verifica |
|---|---|
| `tests/Feature/Database/TenantIsolationTest.php` | Filtrado por estudio, `find` de registros ajenos, `tenant_id` automático, rechazo sin estudio, bloqueo de cambio de estudio, mismo número en dos estudios, correlativo por estudio, `run()` restaura el contexto. |
| `tests/Feature/Database/TenantProvisionerTest.php` | Menú principal con 7 opciones, submenús, límites de WhatsApp (24 caracteres y 10 filas), idempotencia, copias independientes por estudio. |
| `tests/Feature/Database/ModelsTest.php` | Relaciones, ventana de 24 h, `wamid` duplicado rechazado, token cifrado en la BD, auditoría sin secretos, borrado de cliente bloqueado. |

## Cómo ejecutarlo

```powershell
cd metaline-legal-bot
C:\php84\php.exe artisan migrate:fresh --seed
C:\php84\php.exe artisan test
```
