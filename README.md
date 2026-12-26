# Metaline Legal Bot

Asistente de WhatsApp **basado en reglas** (sin IA) para estudios jurídicos, multiempresa. Un producto de Metaline.dev.

**Stack:** Laravel 13 · PHP 8.4 · MySQL · Filament 4 · n8n · WhatsApp Cloud API · Docker/Nginx (VPS)

## Desarrollo local (Windows)

Requisitos: PHP 8.4 (`C:\php84`), Composer, MySQL/MariaDB (XAMPP) y Node.

```powershell
C:\php84\php.exe C:\composer\composer.phar install
copy .env.example .env   # completar DB_* y SEED_SUPERADMIN_PASSWORD
C:\php84\php.exe artisan key:generate
C:\php84\php.exe artisan migrate --seed
C:\php84\php.exe artisan test
```

Bases de datos: `metaline_legal_bot` (desarrollo) y `metaline_legal_bot_test` (pruebas).

## Documentación por fase

- [Fase 1: Arquitectura](docs/FASE-1-arquitectura.md)
- [Fase 2: Base de datos](docs/FASE-2-base-de-datos.md)
- [Fase 3: Autenticación, usuarios y permisos](docs/FASE-3-autenticacion-usuarios.md)
- [Fase 4: Clientes y abogados](docs/FASE-4-clientes-abogados.md)
- [Fase 5: Especialidades y solicitudes](docs/FASE-5-especialidades-solicitudes.md)
