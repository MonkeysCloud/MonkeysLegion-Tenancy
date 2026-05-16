<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Driver;

use MonkeysLegion\Database\Contracts\ConnectionInterface;
use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\Tenancy\Contracts\TenancyDriverInterface;
use MonkeysLegion\Tenancy\Contracts\TenantInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Database-per-tenant driver.
 *
 * Routes each tenant to a dedicated database connection using the
 * ConnectionManagerInterface's named connection support.
 * Maximum isolation — each tenant has a fully separate database.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class SeparateDatabaseDriver implements TenancyDriverInterface
{
    private ?TenantInterface $tenant = null;
    private ?string $previousDefault = null;

    public function __construct(
        private readonly ConnectionManagerInterface $db,
    ) {}

    public function connect(TenantInterface $tenant): void
    {
        $this->previousDefault = $this->db->getDefaultConnectionName();
        $this->tenant = $tenant;

        // Build tenant connection name
        $connectionName = $this->resolveConnectionName($tenant);

        // Switch the default connection to the tenant's dedicated database
        $this->db->setDefaultConnection($connectionName);
    }

    public function disconnect(): void
    {
        if ($this->tenant === null) {
            return;
        }

        // Restore the previous default connection
        if ($this->previousDefault !== null) {
            $this->db->setDefaultConnection($this->previousDefault);
        }

        $this->tenant = null;
        $this->previousDefault = null;
    }

    public function tenantConnection(): ConnectionInterface
    {
        if ($this->tenant === null) {
            throw new \RuntimeException('No tenant is active. Call connect() first.');
        }

        return $this->db->connection($this->resolveConnectionName($this->tenant));
    }

    public function isConnected(): bool
    {
        return $this->tenant !== null;
    }

    // ── Internal ────────────────────────────────────────────────

    private function resolveConnectionName(TenantInterface $tenant): string
    {
        $database = $tenant->getDatabase();
        if ($database !== null && $database !== '') {
            return $database;
        }

        return 'tenant_' . $tenant->getKey();
    }
}
