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
 * Schema-per-tenant driver.
 *
 * Switches the PostgreSQL search_path or MySQL schema for each tenant.
 * Ideal for moderate isolation with shared infrastructure.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class SchemaDatabaseDriver implements TenancyDriverInterface
{
    private ?TenantInterface $tenant = null;

    public function __construct(
        private readonly ConnectionManagerInterface $db,
        private readonly string $schemaPrefix = 'tenant_',
    ) {}

    public function connect(TenantInterface $tenant): void
    {
        $this->tenant = $tenant;
        $schemaName = $this->resolveSchemaName($tenant);

        $conn = $this->db->connection();
        $driver = $conn->getDriver();

        // Switch schema based on database driver
        match ($driver->value) {
            'pgsql' => $conn->execute("SET search_path TO \"{$schemaName}\", public"),
            'mysql' => $conn->execute("USE `{$schemaName}`"),
            default => throw new \RuntimeException(
                "Schema-per-tenant is not supported for driver: {$driver->value}"
            ),
        };
    }

    public function disconnect(): void
    {
        if ($this->tenant === null) {
            return;
        }

        $conn = $this->db->connection();
        $driver = $conn->getDriver();

        // Restore default schema
        match ($driver->value) {
            'pgsql' => $conn->execute('SET search_path TO public'),
            'mysql' => $conn->execute('USE `' . $this->getDefaultDatabase() . '`'),
            default => null,
        };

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

    /**
     * Create a schema for a tenant.
     */
    public function createSchema(TenantInterface $tenant): void
    {
        $schemaName = $this->resolveSchemaName($tenant);
        $conn = $this->db->connection();
        $driver = $conn->getDriver();

        match ($driver->value) {
            'pgsql' => $conn->execute("CREATE SCHEMA IF NOT EXISTS \"{$schemaName}\""),
            'mysql' => $conn->execute("CREATE DATABASE IF NOT EXISTS `{$schemaName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"),
            default => throw new \RuntimeException(
                "Schema creation not supported for driver: {$driver->value}"
            ),
        };
    }

    /**
     * Drop a tenant's schema.
     */
    public function dropSchema(TenantInterface $tenant): void
    {
        $schemaName = $this->resolveSchemaName($tenant);
        $conn = $this->db->connection();
        $driver = $conn->getDriver();

        match ($driver->value) {
            'pgsql' => $conn->execute("DROP SCHEMA IF EXISTS \"{$schemaName}\" CASCADE"),
            'mysql' => $conn->execute("DROP DATABASE IF EXISTS `{$schemaName}`"),
            default => throw new \RuntimeException(
                "Schema drop not supported for driver: {$driver->value}"
            ),
        };
    }

    // ── Internal ────────────────────────────────────────────────

    private function resolveSchemaName(TenantInterface $tenant): string
    {
        $schema = $tenant->getSchema();
        if ($schema !== null && $schema !== '') {
            return $schema;
        }

        return $this->schemaPrefix . $tenant->getKey();
    }

    private function getDefaultDatabase(): string
    {
        // Read from the connection's PDO attributes
        $conn = $this->db->connection();
        $pdo = $conn->pdo();
        $stmt = $pdo->query('SELECT DATABASE()');

        if ($stmt === false) {
            return 'default';
        }

        $result = $stmt->fetchColumn();
        return is_string($result) ? $result : 'default';
    }
}
