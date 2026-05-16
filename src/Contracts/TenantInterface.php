<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Contracts;

use MonkeysLegion\Tenancy\Enum\TenancyMode;
use MonkeysLegion\Tenancy\Enum\TenantStatus;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Contract for a tenant entity.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
interface TenantInterface
{
    /**
     * Primary key of the tenant.
     */
    public function getId(): int|string;

    /**
     * Unique slug/identifier used for resolution (e.g., subdomain, header value).
     */
    public function getKey(): string;

    /**
     * Human-readable display name.
     */
    public function getName(): string;

    /**
     * Current tenant status.
     */
    public function getStatus(): TenantStatus;

    /**
     * Tenancy isolation mode.
     */
    public function getMode(): TenancyMode;

    /**
     * The full domain assigned to this tenant (null if not using domain resolution).
     */
    public function getDomain(): ?string;

    /**
     * The database name for database-per-tenant mode (null for single-db/schema).
     */
    public function getDatabase(): ?string;

    /**
     * The schema name for schema-per-tenant mode (null for single-db/database).
     */
    public function getSchema(): ?string;

    /**
     * Whether the tenant is currently operational.
     */
    public function isActive(): bool;

    /**
     * Tenant-specific metadata.
     *
     * @return array<string, mixed>
     */
    public function getMetadata(): array;
}
