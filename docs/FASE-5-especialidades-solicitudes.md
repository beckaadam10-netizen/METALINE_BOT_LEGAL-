# Fase 5: Especialidades y solicitudes

**Fecha:** 2026-12-26 · **Estado:** completada, pendiente de validación

## Módulo Especialidades (`/admin/{estudio}/especialidades`), grupo «Estudio»

- **Una sola pantalla** con alta y edición en ventana emergente.
- **Orden de aparición en el bot:** se cambia **arrastrando las filas**.
- **Columnas:** nombre (máximo 24 caracteres, el límite de WhatsApp para las opciones de lista), abogados activos (en rojo si no hay ninguno), número de solicitudes y un interruptor para activarla o desactivarla.
- **Especialidad inactiva o eliminada:** deja de ofrecerse en los formularios. En el bot dejará de ofrecerse cuando se implemente en la Fase 6. Las solicitudes existentes conservan su especialidad.
- **Pendiente para la Fase 6:** que la especialidad y el submenú del bot se mantengan sincronizados.

## Módulo Solicitudes (`/admin/{estudio}/solicitudes`), grupo «Atención», primero del menú

**Listado**
- Pestañas con conteo: **Abiertas** (la vista por defecto), Nueva, Pendiente, En revisión, Asignada, Atendida, Cerrada y Todas.
- Contador de solicitudes **nuevas** junto al menú.
- Columnas: número, cliente y WhatsApp, especialidad, motivo, estado, abogado, fecha y hora (en la zona del estudio).
- Filtros: especialidad, abogado, tipo, sin asignar y rango de fechas.
- Búsqueda por número, nombre o WhatsApp, también en la búsqueda global.

**Ficha de la solicitud**
- Datos del cliente (con enlace a su ficha), especialidad, tema elegido en el bot, disponibilidad y motivo general.
- Seguimiento: abogado, fecha de recepción, de asignación y de cierre, y observaciones internas.
- **Historial:** quién cambió qué y cuándo, a partir de la auditoría. Los cambios que haga el bot aparecen como «Sistema / bot».

**Acciones**
- **Asignar o reasignar abogado:** solo abogados activos, primero los de la especialidad (marcados con ★). Se puede agregar una nota. La solicitud pasa a «Asignada» y se registra la fecha.
- **Cambiar estado:** solo ofrece las transiciones permitidas y acepta una nota.
- **Editar:** especialidad, tipo, motivo, disponibilidad y observaciones. El cliente no se cambia.
- **Nueva solicitud:** registro manual (por ejemplo, de una llamada) con un abogado opcional, que la deja asignada.

### Estados y transiciones

| Desde | Puede pasar a |
|---|---|
| Nueva | Pendiente, En revisión, Asignada, Cerrada |
| Pendiente | En revisión, Asignada, Cerrada |
| En revisión | Pendiente, Asignada, Atendida, Cerrada |
| Asignada | En revisión, Atendida, Cerrada |
| Atendida | Cerrada, Asignada |
| Cerrada | Pendiente (reabrir) |

- «Asignada» exige un abogado.
- Las fechas `assigned_at`, `attended_at` y `closed_at` se fijan solas. Al reabrir, se borra la fecha de cierre.
- Las observaciones se agregan con fecha y autor, por ejemplo `[26/12/2026 10:15 · Laura Méndez] …`.

### Quién ve qué

| | Admin. estudio | Asistente | Abogado |
|---|:-:|:-:|:-:|
| Ver solicitudes | Todas | Todas | **Solo las suyas** |
| Crear | ✓ | ✓ | — |
| Editar y cambiar estado | ✓ | ✓ | Las suyas |
| Asignar abogado | ✓ | ✓ | — |

- Regla: quien **no** tiene el permiso «Asignar abogado» y es abogado del estudio solo ve las solicitudes que tiene asignadas.
- Una solicitud ajena responde **404**: ni siquiera se revela que existe.
- Si se le da a un abogado el permiso de asignar desde «Roles y permisos», pasa a ver todas.

### Avisos
- Al asignar una solicitud, el abogado (si tiene usuario en el panel y tiene activado «recibe avisos») recibe una **notificación en la campana** del panel, con un enlace a la solicitud.
- El aviso por **WhatsApp o correo** se agrega con n8n en la Fase 7.

## Servicio `LegalRequestService`

Agrupa las reglas de negocio: asignar, cambiar de estado, sugerir abogados e historial. **Lo usarán también el bot y la API de n8n**, para que una solicitud cambie siempre de la misma forma, venga de donde venga.

**Validaciones:**
- el abogado debe ser del mismo estudio y estar activo;
- no se asigna una solicitud cerrada;
- solo se permiten las transiciones de la tabla;
- los selectores (cliente, especialidad, abogado) usan `BelongsToCurrentTenant`.

## Datos de ejemplo (solo desarrollo)
`DemoDataSeeder` crea 7 clientes y solicitudes ficticias en el estudio demo, en distintos estados, con el abogado demo asignado a algunas. No se ejecuta si el estudio ya tiene solicitudes.

## Archivos

**Nuevos**
- `app/Services/LegalRequestService.php`
- `app/Notifications/LegalRequestAssigned.php`
- `app/Policies/LegalRequestPolicy.php` y `SpecialtyPolicy.php`
- `app/Filament/Resources/Specialties/*`
- `app/Filament/Resources/LegalRequests/*`: recurso, formulario, ficha con historial, tabla, acciones y 4 páginas.
- `database/migrations/2026_12_26_004446_create_notifications_table.php`
- `database/seeders/DemoDataSeeder.php`
- `tests/Feature/Modules/LegalRequestModuleTest.php` (13 pruebas)

**Modificados**
- `app/Enums/LegalRequestStatus.php`: transiciones, `isOpen()` y `openValues()`.
- `app/Models/LegalRequest.php`, `Lawyer.php`, `Specialty.php` y `Client.php`: valores por defecto en memoria.
- `app/Providers/Filament/MetalineTheme.php`: notificaciones del panel.
- `database/seeders/DatabaseSeeder.php`

## Pruebas

```
php artisan test → 62 pruebas, 313 verificaciones, todas OK
```

**Problemas que encontraron y quedaron corregidos:**
- **El abogado no recibía el aviso:** al recién crearse, el abogado no tenía en memoria el valor por defecto de «recibe avisos». Se agregaron valores por defecto a los modelos.
- **Los filtros recibían la consulta vacía:** Filament pasa los argumentos a los filtros según el **nombre** del parámetro, y el código usaba `$q` en lugar de `$query`.

**Verificación en el navegador:** listado con pestañas y conteos, contador de nuevas en el menú, campana de avisos, ficha de `SOL-000001` y ventana para asignar abogado.
