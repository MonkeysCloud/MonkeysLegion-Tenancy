<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Enum;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Database isolation mode for multi-tenant architecture.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
enum TenancyMode: string
{
    case SingleDb = 'single_db';
    case Schema   = 'schema';
    case Database = 'database';

    public function label(): string
    {
        return match ($this) {
            self::SingleDb => 'Single Database (tenant_id scoping)',
            self::Schema   => 'Schema per Tenant',
            self::Database => 'Database per Tenant',
        };
    }

    public function requiresSeparateConnection(): bool
    {
        return match ($this) {
            self::SingleDb => false,
            self::Schema   => false,
            self::Database => true,
        };
    }
}
