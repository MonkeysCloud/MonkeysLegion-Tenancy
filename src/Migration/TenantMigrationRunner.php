<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Migration;

use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\Tenancy\Contracts\TenantInterface;
use MonkeysLegion\Tenancy\Context\TenantContext;
use MonkeysLegion\Tenancy\Contracts\TenancyDriverInterface;
use Psr\Log\LoggerInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Runs migrations across tenant schemas/databases.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantMigrationRunner
{
    public function __construct(
        private readonly ConnectionManagerInterface $db,
        private readonly TenancyDriverInterface $driver,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    /**
     * Run migrations for a specific tenant.
     *
     * @param list<string> $migrationSqls SQL migration statements to execute.
     */
    public function migrateTenant(TenantInterface $tenant, array $migrationSqls): void
    {
        $this->logger?->info("Running migrations for tenant: {$tenant->getKey()}");

        TenantContext::run($tenant, function () use ($tenant, $migrationSqls): void {
            $this->driver->connect($tenant);

            try {
                $conn = $this->driver->tenantConnection();

                foreach ($migrationSqls as $sql) {
                    $conn->execute($sql);
                }

                $this->logger?->info("Migrations complete for tenant: {$tenant->getKey()}");
            } finally {
                $this->driver->disconnect();
            }
        });
    }

    /**
     * Run migrations for all active tenants.
     *
     * @param list<string> $migrationSqls SQL migration statements to execute.
     *
     * @return array<string, bool> Key => success status.
     */
    public function migrateAll(array $migrationSqls): array
    {
        $results = [];
        $tenants = $this->loadAllTenants();

        foreach ($tenants as $tenant) {
            try {
                $this->migrateTenant($tenant, $migrationSqls);
                $results[$tenant->getKey()] = true;
            } catch (\Throwable $e) {
                $this->logger?->error("Migration failed for tenant {$tenant->getKey()}: {$e->getMessage()}");
                $results[$tenant->getKey()] = false;
            }
        }

        return $results;
    }

    /**
     * Ensure the central `tenants` table exists.
     */
    public function ensureCentralTable(): void
    {
        $conn = $this->db->connection();

        $conn->execute(<<<'SQL'
            CREATE TABLE IF NOT EXISTS tenants (
                id          INTEGER PRIMARY KEY AUTO_INCREMENT,
                `key`       VARCHAR(64)  NOT NULL UNIQUE,
                name        VARCHAR(255) NOT NULL,
                domain      VARCHAR(255) DEFAULT NULL,
                database_name VARCHAR(128) DEFAULT NULL,
                schema_name VARCHAR(128) DEFAULT NULL,
                plan        VARCHAR(64)  NOT NULL DEFAULT 'free',
                status      VARCHAR(32)  NOT NULL DEFAULT 'pending',
                mode        VARCHAR(32)  NOT NULL DEFAULT 'single_db',
                metadata    JSON         DEFAULT NULL,
                created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_tenants_key (`key`),
                INDEX idx_tenants_domain (domain),
                INDEX idx_tenants_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);

        $this->logger?->info('Central tenants table ensured.');
    }

    // ── Internal ────────────────────────────────────────────────

    /**
     * Load all non-deleted tenants from the central table.
     *
     * @return list<TenantInterface>
     */
    private function loadAllTenants(): array
    {
        $conn = $this->db->connection();
        $stmt = $conn->query("SELECT * FROM tenants WHERE status != 'deleted' ORDER BY id ASC");

        $tenants = [];
        while (true) {
            /** @var array<string, mixed>|false $row */
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row === false) {
                break;
            }
            $tenants[] = \MonkeysLegion\Tenancy\Entity\Tenant::fromRow($row);
        }

        return $tenants;
    }
}
