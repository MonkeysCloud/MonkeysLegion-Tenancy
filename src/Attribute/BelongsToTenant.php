<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Attribute;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Marks an entity as tenant-scoped.
 *
 * Entities annotated with this attribute will automatically have
 * a `WHERE tenant_id = :current_tenant` clause applied to all queries,
 * and the tenant_id will be auto-set on insert.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class BelongsToTenant
{
    public function __construct(
        public readonly string $column = 'tenant_id',
    ) {}
}
