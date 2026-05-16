<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Infrastructure;

use MonkeysLegion\Tenancy\Context\TenantContext;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Tenant-aware cache adapter.
 *
 * Automatically prefixes all cache keys with the current tenant identifier,
 * providing transparent per-tenant cache isolation.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantCacheAdapter
{
    public function __construct(
        private readonly string $prefixTemplate = 'tenant:{tenant_id}:',
    ) {}

    /**
     * Prefix a cache key with the current tenant scope.
     */
    public function key(string $key): string
    {
        $tenantId = TenantContext::id();
        if ($tenantId === null) {
            return $key;
        }

        $prefix = str_replace('{tenant_id}', (string) $tenantId, $this->prefixTemplate);
        return $prefix . $key;
    }

    /**
     * Generate a cache tag scoped to the current tenant.
     */
    public function tag(string $tag): string
    {
        $tenantId = TenantContext::id();
        if ($tenantId === null) {
            return $tag;
        }

        return "tenant_{$tenantId}:{$tag}";
    }

    /**
     * Get the flush pattern for the current tenant's cache keys.
     */
    public function flushPattern(): string
    {
        $tenantId = TenantContext::id();
        if ($tenantId === null) {
            return '*';
        }

        return str_replace('{tenant_id}', (string) $tenantId, $this->prefixTemplate) . '*';
    }
}
