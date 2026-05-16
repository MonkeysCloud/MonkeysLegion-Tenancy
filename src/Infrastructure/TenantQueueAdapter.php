<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Infrastructure;

use MonkeysLegion\Tenancy\Context\TenantContext;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Tenant-aware queue adapter.
 *
 * Provides per-tenant queue name resolution and automatic tenant_id
 * injection into job payloads. Each tenant gets its own dedicated queue.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantQueueAdapter
{
    public function __construct(
        private readonly string $nameTemplate = 'tenant_{tenant_key}',
        private readonly bool $perTenant = true,
    ) {}

    /**
     * Resolve the queue name for the current tenant.
     */
    public function queueName(string $defaultQueue = 'default'): string
    {
        if (!$this->perTenant) {
            return $defaultQueue;
        }

        $key = TenantContext::key();
        if ($key === null) {
            return $defaultQueue;
        }

        return str_replace('{tenant_key}', $key, $this->nameTemplate);
    }

    /**
     * Add tenant metadata to a job payload.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function enrichPayload(array $payload): array
    {
        $tenantId = TenantContext::id();
        $tenantKey = TenantContext::key();

        if ($tenantId !== null) {
            $payload['__tenant_id'] = $tenantId;
            $payload['__tenant_key'] = $tenantKey;
        }

        return $payload;
    }

    /**
     * Extract tenant info from a job payload for context restoration.
     *
     * @param array<string, mixed> $payload
     *
     * @return array{tenant_id: int|string|null, tenant_key: string|null}
     */
    public function extractTenantFromPayload(array $payload): array
    {
        $id = $payload['__tenant_id'] ?? null;
        $key = $payload['__tenant_key'] ?? null;

        return [
            'tenant_id'  => is_int($id) || is_string($id) ? $id : null,
            'tenant_key' => is_string($key) ? $key : null,
        ];
    }

    /**
     * Whether per-tenant queues are enabled.
     */
    public function isPerTenant(): bool
    {
        return $this->perTenant;
    }
}
