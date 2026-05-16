<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Lifecycle;

use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\Tenancy\Contracts\TenancyDriverInterface;
use MonkeysLegion\Tenancy\Contracts\TenantInterface;
use MonkeysLegion\Tenancy\Driver\SchemaDatabaseDriver;
use MonkeysLegion\Tenancy\Entity\Tenant;
use MonkeysLegion\Tenancy\Enum\TenancyMode;
use MonkeysLegion\Tenancy\Event\TenantActivated;
use MonkeysLegion\Tenancy\Event\TenantCreated;
use MonkeysLegion\Tenancy\Event\TenantDeleted;
use MonkeysLegion\Tenancy\Event\TenantSuspended;
use MonkeysLegion\Tenancy\Migration\TenantMigrationRunner;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Orchestrates tenant lifecycle: creation, activation, suspension, deletion.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantManager
{
    public function __construct(
        private readonly ConnectionManagerInterface $db,
        private readonly TenancyDriverInterface $driver,
        private readonly TenantMigrationRunner $migration,
        private readonly ?EventDispatcherInterface $events = null,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    /**
     * Create and provision a new tenant.
     *
     * @param list<string> $migrationSqls Optional migration SQL to run.
     */
    public function create(
        string $key,
        string $name,
        TenancyMode $mode = TenancyMode::SingleDb,
        string $plan = 'free',
        ?string $domain = null,
        array $migrationSqls = [],
    ): TenantInterface {
        $this->logger?->info("Creating tenant: {$key}");

        // Build entity
        $tenant = Tenant::create($key, $name, $mode, $plan);
        if ($domain !== null) {
            $tenant->domain = $domain;
        }

        // Persist to central tenants table
        $conn = $this->db->connection();
        $data = $tenant->toRow();
        $columns = implode(', ', array_map(fn(string $col) => "`{$col}`", array_keys($data)));
        $placeholders = implode(', ', array_map(fn(string $col) => ":{$col}", array_keys($data)));

        $conn->execute(
            "INSERT INTO tenants ({$columns}) VALUES ({$placeholders})",
            $data,
        );

        $insertId = $conn->lastInsertId();
        $newTenant = $this->findByKey($key);

        if ($newTenant === null) {
            throw new \RuntimeException("Failed to create tenant: {$key}");
        }

        // Create schema/database if needed
        if ($mode === TenancyMode::Schema && $this->driver instanceof SchemaDatabaseDriver) {
            $this->driver->createSchema($newTenant);
        }

        // Run migrations if provided
        if ($migrationSqls !== []) {
            $this->migration->migrateTenant($newTenant, $migrationSqls);
        }

        // Activate
        $conn->execute(
            "UPDATE tenants SET status = :status WHERE `key` = :key",
            ['status' => 'active', 'key' => $key],
        );

        $activeTenant = $this->findByKey($key);
        if ($activeTenant === null) {
            throw new \RuntimeException("Failed to activate tenant: {$key}");
        }

        $this->events?->dispatch(new TenantCreated($activeTenant));
        $this->logger?->info("Tenant created and activated: {$key}");

        return $activeTenant;
    }

    /**
     * Suspend a tenant.
     */
    public function suspend(TenantInterface $tenant, string $reason = ''): void
    {
        $conn = $this->db->connection();
        $conn->execute(
            "UPDATE tenants SET status = :status WHERE `key` = :key",
            ['status' => 'suspended', 'key' => $tenant->getKey()],
        );

        $this->events?->dispatch(new TenantSuspended($tenant, $reason));
        $this->logger?->info("Tenant suspended: {$tenant->getKey()} — {$reason}");
    }

    /**
     * Activate a suspended/pending tenant.
     */
    public function activate(TenantInterface $tenant): void
    {
        $conn = $this->db->connection();
        $conn->execute(
            "UPDATE tenants SET status = :status WHERE `key` = :key",
            ['status' => 'active', 'key' => $tenant->getKey()],
        );

        $this->events?->dispatch(new TenantActivated($tenant));
        $this->logger?->info("Tenant activated: {$tenant->getKey()}");
    }

    /**
     * Delete a tenant (soft-delete by default).
     */
    public function delete(TenantInterface $tenant, bool $hard = false): void
    {
        $conn = $this->db->connection();

        if ($hard) {
            // Drop schema/database if applicable
            if ($tenant->getMode() === TenancyMode::Schema && $this->driver instanceof SchemaDatabaseDriver) {
                $this->driver->dropSchema($tenant);
            }

            $conn->execute("DELETE FROM tenants WHERE `key` = :key", ['key' => $tenant->getKey()]);
        } else {
            $conn->execute(
                "UPDATE tenants SET status = :status WHERE `key` = :key",
                ['status' => 'deleted', 'key' => $tenant->getKey()],
            );
        }

        $this->events?->dispatch(new TenantDeleted($tenant->getId(), $tenant->getKey()));
        $this->logger?->info("Tenant deleted: {$tenant->getKey()} (hard: " . ($hard ? 'yes' : 'no') . ')');
    }

    /**
     * Find a tenant by key.
     */
    public function findByKey(string $key): ?TenantInterface
    {
        $conn = $this->db->connection();
        $stmt = $conn->query(
            "SELECT * FROM tenants WHERE `key` = :key LIMIT 1",
            ['key' => $key],
        );

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return Tenant::fromRow($row);
    }

    /**
     * List all tenants.
     *
     * @return list<TenantInterface>
     */
    public function all(): array
    {
        $conn = $this->db->connection();
        $stmt = $conn->query("SELECT * FROM tenants WHERE status != 'deleted' ORDER BY name ASC");

        $tenants = [];
        while (true) {
            /** @var array<string, mixed>|false $row */
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if ($row === false) {
                break;
            }
            $tenants[] = Tenant::fromRow($row);
        }

        return $tenants;
    }
}
