<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Contracts;

use MonkeysLegion\Database\Contracts\ConnectionInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Contract for database-level tenant isolation drivers.
 *
 * Implementations handle the actual database/schema switching or
 * connection routing based on the tenancy mode.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
interface TenancyDriverInterface
{
    /**
     * Activate tenant context — switch connection/schema as needed.
     */
    public function connect(TenantInterface $tenant): void;

    /**
     * Deactivate tenant context — return to central/default connection.
     */
    public function disconnect(): void;

    /**
     * Get the connection scoped to the current tenant.
     *
     * @throws \RuntimeException If no tenant is active.
     */
    public function tenantConnection(): ConnectionInterface;

    /**
     * Whether a tenant connection is currently active.
     */
    public function isConnected(): bool;
}
