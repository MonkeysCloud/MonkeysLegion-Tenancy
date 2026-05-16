<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Entity;

use MonkeysLegion\Tenancy\Contracts\TenantInterface;
use MonkeysLegion\Tenancy\Enum\TenancyMode;
use MonkeysLegion\Tenancy\Enum\TenantStatus;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Default Tenant entity mapped to the `tenants` table.
 *
 * Supports all three isolation modes and includes lifecycle
 * management methods for suspend/activate/archive workflows.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
class Tenant implements TenantInterface
{
    // ── Fields ──────────────────────────────────────────────────

    public private(set) int $id = 0;

    public string $key = '';

    public string $name = '';

    public ?string $domain = null;

    public ?string $database = null;

    public ?string $schema = null;

    public string $plan = 'free';

    private string $statusValue = 'pending';

    private string $modeValue = 'single_db';

    /** @var array<string, mixed> */
    private array $metadataStore = [];

    public ?string $created_at = null;

    public ?string $updated_at = null;

    // ── Computed Properties ─────────────────────────────────────

    public TenantStatus $status {
        get => TenantStatus::from($this->statusValue);
    }

    public TenancyMode $mode {
        get => TenancyMode::from($this->modeValue);
    }

    public bool $isActive {
        get => $this->status->isOperational();
    }

    public bool $isSuspended {
        get => $this->status === TenantStatus::Suspended;
    }

    public string $displayName {
        get => $this->name !== '' ? $this->name : $this->key;
    }

    /**
     * Build the database connection config for this tenant.
     *
     * @return array<string, string|null>
     */
    public function connectionConfig(): array
    {
        return [
            'database' => $this->database,
            'schema'   => $this->schema,
            'key'      => $this->key,
        ];
    }

    // ── TenantInterface ─────────────────────────────────────────

    public function getId(): int|string
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getStatus(): TenantStatus
    {
        return $this->status;
    }

    public function getMode(): TenancyMode
    {
        return $this->mode;
    }

    public function getDomain(): ?string
    {
        return $this->domain;
    }

    public function getDatabase(): ?string
    {
        return $this->database;
    }

    public function getSchema(): ?string
    {
        return $this->schema;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getMetadata(): array
    {
        return $this->metadataStore;
    }

    // ── Factory ─────────────────────────────────────────────────

    /**
     * Create a new tenant instance.
     */
    public static function create(
        string $key,
        string $name,
        TenancyMode $mode = TenancyMode::SingleDb,
        string $plan = 'free',
    ): self {
        $tenant = new self();
        $tenant->key = $key;
        $tenant->name = $name;
        $tenant->modeValue = $mode->value;
        $tenant->statusValue = TenantStatus::Pending->value;
        $tenant->plan = $plan;

        return $tenant;
    }

    // ── Lifecycle Actions ───────────────────────────────────────

    public function activate(): void
    {
        $this->statusValue = TenantStatus::Active->value;
    }

    public function suspend(): void
    {
        $this->statusValue = TenantStatus::Suspended->value;
    }

    public function archive(): void
    {
        $this->statusValue = TenantStatus::Archived->value;
    }

    public function markDeleted(): void
    {
        $this->statusValue = TenantStatus::Deleted->value;
    }

    // ── Metadata ────────────────────────────────────────────────

    public function setMetadata(string $key, mixed $value): void
    {
        $this->metadataStore[$key] = $value;
    }

    public function getMetadataValue(string $key, mixed $default = null): mixed
    {
        return $this->metadataStore[$key] ?? $default;
    }

    // ── Hydration ───────────────────────────────────────────────

    /**
     * Hydrate from a database row.
     *
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $tenant = new self();
        $rawId = $row['id'] ?? 0;
        $tenant->id = is_int($rawId) ? $rawId : (is_numeric($rawId) ? intval($rawId) : 0);
        $tenant->key = is_string($row['key'] ?? null) ? $row['key'] : '';
        $tenant->name = is_string($row['name'] ?? null) ? $row['name'] : '';
        $tenant->domain = is_string($row['domain'] ?? null) ? $row['domain'] : null;
        $tenant->database = is_string($row['database_name'] ?? null) ? $row['database_name'] : null;
        $tenant->schema = is_string($row['schema_name'] ?? null) ? $row['schema_name'] : null;
        $tenant->plan = is_string($row['plan'] ?? null) ? $row['plan'] : 'free';
        $tenant->statusValue = is_string($row['status'] ?? null) ? $row['status'] : 'pending';
        $tenant->modeValue = is_string($row['mode'] ?? null) ? $row['mode'] : 'single_db';
        $tenant->created_at = is_string($row['created_at'] ?? null) ? $row['created_at'] : null;
        $tenant->updated_at = is_string($row['updated_at'] ?? null) ? $row['updated_at'] : null;

        // Hydrate metadata from JSON
        $metaRaw = $row['metadata'] ?? null;
        if (is_string($metaRaw) && $metaRaw !== '') {
            $decoded = json_decode($metaRaw, true);
            $tenant->metadataStore = is_array($decoded) ? $decoded : [];
        }

        return $tenant;
    }

    /**
     * Serialize to an array suitable for database persistence.
     *
     * @return array<string, mixed>
     */
    public function toRow(): array
    {
        return [
            'key'           => $this->key,
            'name'          => $this->name,
            'domain'        => $this->domain,
            'database_name' => $this->database,
            'schema_name'   => $this->schema,
            'plan'          => $this->plan,
            'status'        => $this->statusValue,
            'mode'          => $this->modeValue,
            'metadata'      => json_encode($this->metadataStore, JSON_THROW_ON_ERROR),
        ];
    }
}
