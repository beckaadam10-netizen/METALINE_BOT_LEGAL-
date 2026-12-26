# Fase 3: Autenticación, usuarios y permisos

**Fecha:** 2026-12-26 · **Estado:** completada, pendiente de validación

## Resumen

| Panel | URL | Para quién |
|---|---|---|
| **Estudio** | `/admin/{estudio}` (por ejemplo `/admin/estudio-demo`) | Usuarios de cada estudio jurídico |
| **Plataforma** | `/plataforma` | Solo super administradores de Metaline |

- Inicio de sesión, recuperación de contraseña (por correo) y perfil (nombre, correo y contraseña).
- Selector de estudio si el usuario pertenece a varios.
- Tema Metaline: verde oscuro `#14532d`, acento verde `#16a34a`, grises Slate, fondo blanco y tipografía Inter. El modo oscuro está desactivado para mantener la paleta corporativa.
- Navegación lateral plegable, con los grupos Atención, Bot, Análisis y Administración. Los módulos se irán sumando en cada fase.
- `/` redirige a `/admin`.

## Roles y permisos

Permisos con el formato `módulo.acción` (catálogo en `app/Authorization/PermissionRegistry.php`). Cubren los 12 módulos del documento más Auditoría.

| Rol del sistema | Permisos iniciales |
|---|---|
| **Administrador del estudio** (`admin_estudio`) | Todos |
| **Abogado** (`abogado`) | Dashboard; ver y editar clientes; ver especialidades; ver y editar solicitudes; ver, crear y editar citas; tomar conversaciones y responder; ver reportes |
| **Asistente** (`asistente`) | Dashboard; clientes (ver, crear, editar); ver abogados y especialidades; solicitudes (ver, crear, editar, asignar); citas (todo); tomar conversaciones y responder |
| **Super admin** (`users.is_super_admin`) | Todo, en todos los estudios (`Gate::before`) |

- **Los roles pertenecen a cada estudio** (Spatie Permission con equipos = `tenant_id`). Ajustar los permisos del rol «Abogado» en un estudio no afecta a los demás.
- Cada estudio puede **ajustar los permisos** de sus roles y **crear roles propios** (por ejemplo «recepción»). Los roles del sistema no se renombran ni se eliminan.
- Los permisos se evalúan **según el estudio activo**: un usuario puede ser administrador en un estudio y no tener rol en otro.

## Seguridad aplicada

- Un usuario solo entra a los estudios a los que pertenece. Las URL de otro estudio responden **404**.
- **Usuario inactivo:** no puede entrar (403).
- **Estudio suspendido:** sus usuarios reciben un 403. El super admin sí puede entrar.
- **`/plataforma`:** solo es accesible para el super admin (403 para el resto).
- **Usuarios de varios estudios:** el listado se filtra de forma **explícita** por el estudio activo (`UserResource::getEloquentQuery`). Las pruebas detectaron que confiar solo en Filament no alcanzaba en este caso.
- **Quitar un usuario:** «Quitar del estudio» le saca el rol y el acceso a ese estudio. Si no pertenece a ningún otro, queda desactivado. Nadie puede quitarse ni desactivarse a sí mismo.
- **Auditoría:** cada inicio de sesión queda en `audit_logs` (evento `login`, con IP y navegador) y actualiza `last_login_at`.
- **Contraseñas:** mínimo 10 caracteres, guardadas con hash (bcrypt).

## Alta de un estudio desde la plataforma

`/plataforma/estudios/create`: datos del estudio, suscripción (estado, plan, fin de la prueba) y, opcionalmente, el primer administrador.
Al guardar se ejecuta `TenantProvisioner`, que crea la configuración del bot, las especialidades, los menús, las palabras clave y **los 3 roles con sus permisos**, y le da al administrador el rol «Administrador del estudio».

## Archivos

**Nuevos**
- `app/Authorization/PermissionRegistry.php`: catálogo de permisos y roles por defecto.
- `app/Models/Role.php`: rol por estudio (extiende el de Spatie, con auditoría).
- `app/Http/Middleware/ApplyTenantContext.php`: estudio activo, equipo de Spatie y bloqueo de estudios suspendidos.
- `app/Listeners/RecordSuccessfulLogin.php`
- `app/Policies/UserPolicy.php`, `RolePolicy.php`, `TenantPolicy.php`
- `app/Providers/Filament/MetalineTheme.php` y `PlatformPanelProvider.php`
- `app/Filament/Resources/Users/*`: módulo «Usuarios».
- `app/Filament/Resources/Roles/*`: módulo «Roles y permisos».
- `app/Filament/Platform/Resources/Tenants/*`: alta y gestión de estudios.
- `tests/Feature/Auth/PanelAccessTest.php` y `UserManagementTest.php`

**Modificados**
- `app/Models/User.php`: `FilamentUser`, `HasTenants`, `HasDefaultTenant` y valores por defecto.
- `app/Models/Tenant.php`: relación `roles()`.
- `app/Services/TenantProvisioner.php`: creación de permisos y roles.
- `app/Providers/Filament/AdminPanelProvider.php`: multiempresa, tema, autenticación y grupos.
- `app/Providers/AppServiceProvider.php`: `Gate::before` para el super admin.
- `config/permission.php`: modelo `App\Models\Role`.
- `bootstrap/providers.php`, `routes/web.php`, `tests/TestCase.php`
- `../.claude/launch.json`: servidor de desarrollo para la vista previa.

## Pruebas

```
php artisan test → 34 pruebas, 182 verificaciones, todas OK
```

Nuevas (14): redirección al login, páginas de login, acceso al propio estudio, 404 en un estudio ajeno, 403 por falta de permiso, usuario inactivo, estudio suspendido, panel de plataforma solo para el super admin, registro del login, roles propios por estudio, permisos según el estudio activo, listado de usuarios aislado, alta de un usuario con rol, y alta completa de un estudio desde la plataforma.

**Verificación en el navegador:** login del super admin, redirección a `/admin/estudio-demo`, menú en español, edición de los permisos del rol «Abogado» (sin botón de borrar en los roles del sistema) y formulario de alta de estudio en `/plataforma`. Sin errores en la consola.

## Cómo probarlo

```powershell
C:\php84\php.exe artisan serve
```
- Estudio: http://localhost:8000/admin
- Plataforma: http://localhost:8000/plataforma
- Usuario: `SEED_SUPERADMIN_EMAIL` y `SEED_SUPERADMIN_PASSWORD` del archivo `.env`.

## Pendiente para fases siguientes
- **Envío de correos:** la recuperación de contraseña necesita configurar `MAIL_*`. En local, los correos van a `storage/logs`.
- **Invitar a un usuario existente:** si el correo ya existe en otro estudio, hoy aparece «ya registrado». Se puede agregar una opción para invitar a ese usuario más adelante.
- **2FA opcional:** se puede activar con el MFA nativo de Filament en la Fase 10.
- **Tema visual completo** (barra lateral verde oscuro, logo): Fase 9, con un tema de Vite propio.
