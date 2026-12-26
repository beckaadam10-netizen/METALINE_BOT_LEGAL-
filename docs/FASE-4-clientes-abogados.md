# Fase 4: Clientes y abogados

**Fecha:** 2026-12-26 · **Estado:** completada, pendiente de validación

## Módulo Clientes (`/admin/{estudio}/clientes`), grupo «Atención»

- **Listado:**
  - Columnas: nombre (y nombre de perfil en WhatsApp), número de WhatsApp, teléfono, solicitudes abiertas, última interacción.
  - Búsqueda por nombre, número y teléfono, también desde la búsqueda global de arriba.
  - Filtros: origen (bot o manual), con solicitudes abiertas, eliminados.
  - Columnas opcionales: disponibilidad, total de solicitudes, fecha de registro.
- **Alta y edición:**
  - Campos: nombre, número de WhatsApp en formato internacional (solo dígitos, de 8 a 15), teléfono, correo, disponibilidad y notas internas.
  - El formulario recuerda que no se debe registrar información jurídica sensible.
  - El número de WhatsApp es **único dentro del estudio**: la misma persona puede ser cliente de dos estudios distintos.
  - El número no se edita después del alta, porque es la clave que usa el bot para reconocer al cliente.
  - Origen: `whatsapp` si lo registró el bot, `panel` si se cargó a mano.
- **Ficha del cliente:** datos, enlace directo a `wa.me` y tres pestañas de historial: **Solicitudes**, **Citas** y **Conversaciones**, en solo lectura. Su gestión completa llega en las Fases 5 a 8.
- **Eliminar:** es un borrado lógico. El cliente se oculta, pero su historial se conserva y se puede **restaurar**. El borrado definitivo no se ofrece en el panel.

## Módulo Abogados (`/admin/{estudio}/abogados`), grupo «Estudio»

- **Listado:**
  - Columnas: nombre y matrícula, especialidades (etiquetas), teléfono, correo, solicitudes abiertas, si usa el panel y si está activo.
  - Filtros: especialidad, activo, eliminados.
- **Formulario:**
  - Datos: nombre, matrícula, correo, WhatsApp o teléfono (para avisos) y **especialidades** (varias).
  - Usuario del panel: opcional, se elige entre los usuarios del estudio que todavía no tienen perfil de abogado.
  - Opciones: «recibe avisos de nuevas solicitudes», «activo» y notas internas.
- Un abogado inactivo o eliminado no recibirá asignaciones. La lógica de asignación llega en la Fase 5.

## Permisos (por defecto)

| Acción | Admin. estudio | Abogado | Asistente |
|---|:-:|:-:|:-:|
| Ver clientes | ✓ | ✓ | ✓ |
| Crear clientes | ✓ | — | ✓ |
| Editar clientes | ✓ | ✓ | ✓ |
| Eliminar clientes | ✓ | — | — |
| Ver abogados | ✓ | — | ✓ |
| Crear, editar o eliminar abogados | ✓ | — | — |

Se ajustan por estudio en «Roles y permisos».

## Seguridad

- **Política base** `TenantModulePolicy`: exige el permiso `módulo.acción` **y** que el registro sea del estudio activo. Las URL con el ID de un registro de otro estudio responden 404.
- **Regla nueva `BelongsToCurrentTenant`:** verifica del lado del servidor que los IDs elegidos en un selector sean del estudio activo. **Las pruebas detectaron** que el selector de especialidades aceptaba el ID de una especialidad de otro estudio si alguien manipulaba la petición. Ya está corregido y la regla se usará en todos los selectores relacionados de las próximas fases.
- **Usuario del panel vinculado a un abogado:** se valida que pertenezca al estudio.
- **Zona horaria:** el panel muestra las fechas en la del estudio (`tenants.timezone`, por defecto `America/La_Paz`). En la base de datos se guardan en UTC.

## Archivos

**Nuevos**
- `app/Policies/TenantModulePolicy.php`, `ClientPolicy.php`, `LawyerPolicy.php`
- `app/Rules/BelongsToCurrentTenant.php`
- `app/Filament/Resources/Clients/*`: recurso, formulario, ficha, tabla, 4 páginas y 3 pestañas de historial.
- `app/Filament/Resources/Lawyers/*`: recurso y 3 páginas.
- `tests/Feature/Modules/ClientModuleTest.php` (7 pruebas) y `LawyerModuleTest.php` (5 pruebas)

**Modificados**
- `app/Providers/Filament/AdminPanelProvider.php`: grupo de navegación «Estudio».
- `app/Http/Middleware/ApplyTenantContext.php`: zona horaria del estudio.

## Pruebas

```
php artisan test → 49 pruebas, todas OK
```

**Cubren:**
- listados aislados por estudio;
- alta de un cliente con su estudio y origen asignados;
- número único por estudio pero repetible entre estudios;
- validación del formato del número;
- el abogado edita clientes pero no los crea ni elimina;
- la ficha con el historial;
- acceso por URL según el rol (404 para un cliente de otro estudio);
- alta de un abogado con especialidades y usuario del panel;
- rechazo de un usuario o una especialidad de otro estudio;
- permisos del módulo Abogados según el rol.

**Verificación en el navegador:** listado de abogados con el abogado demo, alta de un cliente de prueba («María Choque (prueba)») y su ficha con las pestañas, y hora mostrada en la zona del estudio (20:40 en La Paz, guardada como 00:40 UTC).

## Observación
El logo de «Metaline Legal Bot», arriba a la izquierda, lleva al primer estudio por orden alfabético, no al estudio abierto. Solo afecta a quien pertenece a varios estudios, como el super admin. Se puede ajustar en la Fase 9, junto con el diseño.
