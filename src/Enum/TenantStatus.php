<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Enum;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Tenant lifecycle status.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
enum TenantStatus: string
{
    case Active    = 'active';
    case Suspended = 'suspended';
    case Pending   = 'pending';
    case Archived  = 'archived';
    case Deleted   = 'deleted';

    public function isOperational(): bool
    {
        return $this === self::Active;
    }

    public function isFinal(): bool
    {
        return $this === self::Deleted;
    }

    public function label(): string
    {
        return match ($this) {
            self::Active    => 'Active',
            self::Suspended => 'Suspended',
            self::Pending   => 'Pending Activation',
            self::Archived  => 'Archived',
            self::Deleted   => 'Deleted',
        };
    }
}
