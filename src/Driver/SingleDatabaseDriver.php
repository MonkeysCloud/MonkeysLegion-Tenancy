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
 * Single-database driver.
 *
 * No connection switching — operates on the default connection.
 * Isolation is achieved via TenantScope's automatic WHERE clauses.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class SingleDatabaseDriver implements TenancyDriverInterface
{
    private ?TenantInterface $tenant = null;

    public function __construct(
        private readonly ConnectionManagerInterface $db,
    ) {}

    public function connect(TenantInterface $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function disconnect(): void
    {
        $this->tenant = null;
    }

    public function tenantConnection(): ConnectionInterface
    {
        if ($this->tenant === null) {
            throw new \RuntimeException('No tenant is active. Call connect() first.');
        }

        return $this->db->connection();
    }

    public function isConnected(): bool
    {
        return $this->tenant !== null;
    }
}
