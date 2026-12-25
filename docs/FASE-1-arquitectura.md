# Metaline Legal Bot — Fase 1: Inspección y arquitectura

**Producto:** Metaline Legal Bot (Metaline.dev)
**Fecha:** 2026-12-25
**Estado:** propuesta, pendiente de validación

> Principio: automatización 100 % basada en reglas, menús, palabras clave y respuestas configuradas. **Sin IA en ninguna capa.**

---

## 1. Inspección del entorno

### 1.1 Carpeta actual (`Claude_pro/`)

| Hallazgo | Detalle | Consecuencia |
|---|---|---|
| Proyecto existente | App **Next.js 16 + Prisma + PostgreSQL + Auth.js** ("Estudio Jurídico — gestión de trámites": expedientes, plazos, documentos). | Stack distinto al pedido (Laravel + MySQL). **No se toca ni se reutiliza.** |
| Otros contenidos | `nutricionista/` (HTML estático), `.next/`, `node_modules/`. | Sin relación con el bot. |
| Repositorio git | Rama `master`; **el repositorio está dañado** (`loose object 4557750… is corrupt`), `git status` falla. | El bot debe tener **su propio repositorio git limpio**. |

Decisión: el bot vive en una carpeta nueva e independiente, `metaline-legal-bot/`, con su propio git. (Ver pregunta P1 al final.)

### 1.2 Herramientas locales

| Herramienta | Estado | Nota |
|---|---|---|
| PHP | 8.2.12 (XAMPP) | Extensiones: `pdo_mysql`, `mbstring`, `openssl`, `curl`, `intl`, `zip`, `fileinfo`. Falta `sodium` (no es imprescindible). |
| Composer | 2.9.3 | OK |
| MySQL | XAMPP (`C:\xampp\mysql`), MariaDB | Sirve para desarrollo local. |
| Node / npm | 24.12 / 11.21 | Para compilar los assets (Vite/Tailwind). |
| Docker | **No instalado** | Docker solo para el VPS, o instalar Docker Desktop (P2). |

### 1.3 n8n

- Instancia conectada: **n8n Cloud** (`radandevn2026.app.n8n.cloud`), proyecto personal, **0 workflows** y sin preferencias guardadas.
- El documento pide n8n en el VPS con Docker → decidir dónde corre n8n en producción (P3).

---

## 2. Stack propuesto

| Capa | Elección | Por qué |
|---|---|---|
| Backend | **Laravel 12** | Es compatible con PHP 8.2 (Laravel 13 exige PHP 8.3). Soporte de seguridad hasta 2027. |
| Panel admin | **Filament v4** + tema propio (verde oscuro / blanco / gris) | Trae tablas, filtros, formularios, navegación lateral, dashboard con widgets y **multi-tenancy nativa**. Así los 12 módulos salen mucho más rápido que con Blade hecho a mano. |
| Roles y permisos | `spatie/laravel-permission` (con equipos = tenant) | Es el estándar de facto y separa los roles por estudio. |
| Auditoría | `spatie/laravel-activitylog` → tabla `audit_logs` | Registro automático de cambios por modelo. |
| Copias de seguridad | `spatie/laravel-backup` (BD + storage, envío a S3 o disco externo) | Programado con el scheduler de Laravel. |
| Colas | Laravel Queue (driver `database`; Redis en producción) | Webhooks rápidos (responder 200 a Meta en menos de 1 s); el envío y los reintentos van por cola. |
| Base de datos | MySQL 8 (producción) / MariaDB de XAMPP (local) | |
| Automatización | n8n (workflows visuales que llaman a la API de Laravel) | |
| Mensajería | WhatsApp Cloud API oficial (Graph API v2x) | |
| Infraestructura | VPS + Docker Compose: `nginx`, `app` (php-fpm), `queue`, `scheduler`, `mysql`, `redis`, `n8n` | |

---

## 3. Arquitectura general

```
            ┌──────────────────────── VPS (Docker Compose) ─────────────────────────┐
 Cliente    │                                                                       │
 WhatsApp   │   Nginx (TLS)                                                         │
    │       │     │                                                                 │
    ▼       │     ├──► Laravel  /webhooks/whatsapp   (verifica Meta, firma HMAC,    │
 Meta Cloud ┼─────┘      │                               dedup wamid, tenant)       │
   API  ◄───┼──────┐     │ encola                                                   │
            │      │     ▼                                                          │
            │      │   Queue worker ──► POST n8n /webhook/inbound (payload normal.) │
            │      │                         │                                      │
            │      │                         ▼                                      │
            │      │   n8n workflows ──► API interna Laravel /api/n8n/*  (token)   │
            │      │   (Switch, IF, HTTP Request, Wait…)   │                        │
            │      │                                       ▼                        │
            │      └──── Laravel WhatsAppClient (token del tenant, cifrado) ◄──────┘
            │                       │                                               │
            │                    MySQL / Redis                                      │
            └───────────────────────────────────────────────────────────────────────┘
```

### 3.1 Reparto de responsabilidades

**Laravel (fuente de verdad):**
- Webhook de Meta: verificación `hub.challenge`, validación de la firma `X-Hub-Signature-256` con el App Secret, idempotencia por `wamid` (índice único) y resolución del tenant por `phone_number_id`.
- Persistencia de clientes, conversaciones, mensajes, solicitudes y citas.
- **Motor de reglas** (`BotEngine`): dado el estado de la conversación y la entrada, devuelve la *acción siguiente* (mostrar un menú, pedir un dato, crear una solicitud, derivar, mensaje fuera de horario…). Los menús viven en la BD, así que la lógica no depende de código cableado.
- Envío a WhatsApp: los tokens de cada tenant se guardan **cifrados** y nunca salen de Laravel.
- Control de la ventana de 24 h: fuera de la ventana solo se permiten plantillas aprobadas.
- El panel Filament, la auditoría y los reportes.

**n8n (orquestación visual):**
- Recibe el evento normalizado desde Laravel, consulta el estado, ramifica con nodos **Switch / IF**, llama a la API interna (`HTTP Request`) para registrar clientes, solicitudes y citas, envía respuestas, notifica a los abogados (correo y/o WhatsApp con plantilla) y gestiona las derivaciones.
- Nada de JavaScript propio salvo que sea imprescindible. Las decisiones de "qué responder" se piden a Laravel; n8n decide el *flujo*, Laravel guarda los *datos* y las *reglas*.
- **Respaldo:** si n8n no responde, Laravel reintenta con backoff y, si sigue fallando, ejecuta el `BotEngine` directamente, para que el bot no quede mudo. (Configurable por tenant: modo `n8n` o `directo`.)

### 3.2 Por qué Meta llama a Laravel y no directamente a n8n

1. **Un solo webhook para todos los estudios**: una única app de Meta, donde cada estudio es un `phone_number_id`. Laravel resuelve el tenant.
2. La validación de la firma HMAC y la deduplicación quedan en código probado (son requisitos de seguridad).
3. Meta exige responder 200 enseguida. Laravel responde y encola el resto.
4. Los tokens de WhatsApp no pasan por n8n.

---

## 4. Multiempresa (multi-tenant)

- Modelo: **una base de datos compartida y una columna `tenant_id`** en todas las tablas de negocio.
- Aislamiento:
  - Trait `BelongsToTenant`, que aplica un *global scope* `where tenant_id = ?` y completa `tenant_id` al crear un registro.
  - Tenancy de Filament (`->tenant(Tenant::class)`): cada usuario solo ve los estudios a los que pertenece.
  - Policies de Laravel en cada recurso, y tests que verifican que el tenant A **no puede** leer datos del tenant B.
  - API de n8n: cada petición lleva el `tenant_id` resuelto por Laravel y se firma con un token de servicio. n8n nunca elige el tenant por su cuenta.
- Rol `super_admin` (Metaline) fuera del scope del tenant, para el alta de estudios y la facturación.

---

## 5. Modelo de datos (borrador para la Fase 2)

| Tabla | Campos principales | Notas |
|---|---|---|
| `tenants` | id, name, slug, status, timezone, plan, settings(json) | Estudio jurídico. |
| `users` | id, name, email, password, is_super_admin | Pivote `tenant_user` (un usuario puede estar en varios estudios). |
| `lawyers` | tenant_id, user_id?, name, phone, email, active | Pivote `lawyer_specialty`. |
| `clients` | tenant_id, wa_id, name, contact_phone, availability, consent_at | Único `(tenant_id, wa_id)`. Sin datos jurídicos sensibles. |
| `specialties` | tenant_id, name, slug, description, sort, active | Penal, civil, laboral, familiar, comercial (seed). |
| `legal_requests` | tenant_id, client_id, specialty_id, bot_option_id?, reason (texto breve), status, lawyer_id?, internal_notes, requested_at | Estados: nueva, pendiente, en_revision, asignada, atendida, cerrada. |
| `appointments` | tenant_id, legal_request_id, client_id, lawyer_id?, scheduled_at, status, rescheduled_from_id? | Estados: solicitada, confirmada, reprogramada, cancelada, atendida. |
| `conversations` | tenant_id, client_id, whatsapp_account_id, state, mode (bot/human), current_menu_id, context(json), assigned_user_id, last_inbound_at, window_expires_at | `last_inbound_at` define la ventana de 24 h. |
| `messages` | tenant_id, conversation_id, direction, wamid (único), type, body, payload(json), status (sent/delivered/read/failed), error_code | Idempotencia por `wamid`. |
| `bot_configurations` | tenant_id, enabled, welcome_message, fallback_message, out_of_hours_message, handoff_message, business_hours(json), handoff_notify(json), mode (n8n/direct) | Uno por tenant. |
| `bot_menus` | tenant_id, key, title, body, type (list/buttons/text), parent_id? | Menú principal y submenús. |
| `bot_options` | tenant_id, bot_menu_id, label, number, action (submenu/collect_data/appointment/handoff/reply), target_menu_id?, specialty_id?, reply_text?, sort, active | Es lo que se edita desde el panel. |
| `bot_keywords` | tenant_id, keyword, match_type (exact/contains), action, target, priority | Por ejemplo "menu", "abogado", "cancelar". |
| `whatsapp_accounts` | tenant_id, phone_number_id (único), waba_id, display_phone, access_token (cifrado), status | |
| `whatsapp_templates` | tenant_id, whatsapp_account_id, name, language, category, status, components(json) | Sincronizadas desde Meta. |
| `audit_logs` | tenant_id, user_id, event, subject_type/id, old/new (json), ip, created_at | |

Todas las tablas llevan claves foráneas e índices en `tenant_id` y en las combinaciones que se usan en filtros (`tenant_id, status`, `tenant_id, created_at`).

---

## 6. Máquina de estados de la conversación

```
 [nuevo mensaje] ─► ¿bot habilitado? ─no─► (silencio / registrar)
         │ sí
         ▼
   ¿modo = human? ─sí─► registrar mensaje, notificar al asesor, NO responder
         │ no
         ▼
   ¿palabra clave global? ("menu", "abogado", "cancelar") ─sí─► acción de la keyword
         │ no
         ▼
   ¿fuera de horario? ─sí─► mensaje fuera de horario (+ seguir registrando datos)
         │ no
         ▼
   según state:
     idle / menu       → evaluar opción (número, botón o lista) → submenú | registro | cita | derivación
     collecting.name   → guardar nombre → pedir motivo
     collecting.reason → guardar motivo (texto corto) → pedir teléfono
     collecting.phone  → validar → pedir disponibilidad
     collecting.avail  → crear cliente + solicitud (estado "nueva") → confirmar + notificar al estudio
     appointment.*     → solicitar / consultar / confirmar / cancelar / reprogramar
     (entrada no válida) → mensaje de ayuda + volver a mostrar el menú (máx. N intentos → derivar)
```

Derivación ("Hablar con un abogado"): `mode = human`, se crea una solicitud de atención humana, se notifica al personal y el bot calla. El asesor devuelve la conversación al bot desde el panel, o con el comando interno `#bot`.

---

## 7. Restricciones de WhatsApp que condicionan el diseño

- **Menú principal (7 opciones):** se envía como **lista interactiva** (máx. 10 filas, título de fila ≤ 24 caracteres). Los botones de respuesta admiten como máximo 3, así que solo sirven para confirmaciones (Sí / No / Menú).
- También se acepta la respuesta escrita con el número ("1"…"7"), para compatibilidad.
- **Ventana de 24 h:** pasadas 24 h desde el último mensaje del cliente, solo se pueden enviar **plantillas aprobadas** (recordatorio y confirmación de cita). Laravel bloquea el envío de texto libre fuera de la ventana.
- **Estados de entrega:** los webhooks `statuses` actualizan `messages.status` y registran los errores (código y detalle).
- **Duplicados:** Meta reintenta los webhooks, así que se usa un índice único en `wamid` y se ignora lo que ya fue procesado.

---

## 8. Seguridad

- Autenticación de Filament con 2FA opcional; contraseñas con bcrypt o argon2.
- Roles por tenant: `admin_estudio`, `abogado`, `asistente`; global: `super_admin`.
- Secretos de cada tenant (tokens de WhatsApp) con el cast `encrypted` de Laravel; las claves globales (App Secret, token de n8n) en `.env` y nunca en el repositorio.
- Webhook: firma HMAC-SHA256 con `hash_equals` y rate limiting.
- API interna de n8n: token Bearer de servicio, solo accesible desde la red interna de Docker o con IP permitida.
- Datos personales: solo se pide nombre, motivo general, teléfono y disponibilidad. El bot avisa de **no enviar documentos ni datos sensibles**; los adjuntos que lleguen no se descargan automáticamente (configurable). Hay una política de retención y un borrado a pedido del cliente.
- Auditoría de cambios de configuración, asignaciones y cambios de estado.
- Backups diarios cifrados con rotación.

---

## 9. Estructura de carpetas prevista

```
metaline-legal-bot/
├── app/
│   ├── Domain/Bot/          BotEngine, KeywordMatcher, BusinessHours, actions
│   ├── Domain/WhatsApp/     WhatsAppClient, WebhookVerifier, MessageNormalizer, TemplateSync
│   ├── Filament/            Recursos de los 12 módulos, widgets del dashboard
│   ├── Http/Controllers/    WhatsAppWebhookController, Api/N8n/*
│   ├── Models/              (con el trait BelongsToTenant)
│   ├── Jobs/                ProcessInboundMessage, SendWhatsAppMessage, NotifyLawyer
│   └── Policies/
├── database/migrations, seeders (especialidades y menús por defecto)
├── n8n/workflows/*.json     Exportaciones versionadas de los workflows
├── docker/                  nginx.conf, php.ini, Dockerfile
├── docker-compose.yml
├── tests/Feature, tests/Unit
└── docs/                    Una nota por fase
```

---

## 10. Plan de fases (recordatorio)

| Fase | Entregable | Validación |
|---|---|---|
| 1 | Este documento | ← **ahora** |
| 2 | Laravel instalado, migraciones, modelos, relaciones, seeders y tests de aislamiento | `php artisan migrate --seed`, `php artisan test` |
| 3 | Login, tenants, usuarios, roles y permisos en Filament | Tests de acceso |
| 4 | Recursos Clientes y Abogados | |
| 5 | Especialidades y Solicitudes (estados, asignación) | |
| 6 | Configuración del bot: menús, opciones, keywords, horarios y mensajes; `BotEngine` con tests | Simulador de conversación en el panel |
| 7 | Workflows de n8n (los 10 del documento) + API interna | Ejecución de prueba en n8n |
| 8 | Webhook de Meta, envío, interactivos, estados, plantillas, ventana de 24 h | Número de prueba de Meta |
| 9 | Dashboard y reportes | |
| 10 | Docker Compose para el VPS, Nginx con TLS, backups, guía de despliegue | Despliegue de staging |

---

## 11. Decisiones tomadas (2026-12-25)

- **P1 — Repositorio:** `https://github.com/beckaadam10-netizen/METALINE_BOT_LEGAL-.git` (estaba vacío). Copia local en `Claude_pro/metaline-legal-bot/`, con su propio git (rama `main`), independiente del git dañado de `Claude_pro`.
- **P2 — Desarrollo local:** PHP 8.2 y MySQL de XAMPP. Docker solo en el VPS (Fase 10).
- **P3 — n8n:** se desarrolla en n8n Cloud y los workflows se exportan a `n8n/workflows/`. En producción, n8n autoalojado en el VPS con Docker.
- **P4 — Panel:** Filament v4 con tema propio.
