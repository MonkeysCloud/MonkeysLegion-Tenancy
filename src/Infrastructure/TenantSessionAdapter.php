<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Infrastructure;

use MonkeysLegion\Tenancy\Context\TenantContext;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Tenant-aware session key adapter.
 *
 * Prefixes session keys with the tenant identifier to ensure
 * session isolation on shared infrastructure.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantSessionAdapter
{
    /**
     * Prefix a session key with the current tenant scope.
     */
    public static function key(string $key): string
    {
        $tenantId = TenantContext::id();
        if ($tenantId === null) {
            return $key;
        }

        return "t{$tenantId}:{$key}";
    }

    /**
     * Generate a tenant-scoped session name.
     */
    public static function sessionName(string $baseName = 'MLSESSID'): string
    {
        $tenantId = TenantContext::id();
        if ($tenantId === null) {
            return $baseName;
        }

        return "{$baseName}_t{$tenantId}";
    }
}
