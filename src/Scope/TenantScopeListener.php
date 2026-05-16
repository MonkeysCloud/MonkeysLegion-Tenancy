<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Scope;

use MonkeysLegion\Tenancy\Attribute\BelongsToTenant;
use MonkeysLegion\Tenancy\Context\TenantContext;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Entity lifecycle listener for automatic tenant_id handling.
 *
 * - On INSERT: auto-sets the tenant_id column
 * - On UPDATE/DELETE: validates the entity belongs to the current tenant
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantScopeListener
{
    /**
     * Check if an entity class is tenant-scoped.
     *
     * @param class-string|object $entityOrClass
     */
    public static function isTenantScoped(string|object $entityOrClass): bool
    {
        $class = is_object($entityOrClass) ? $entityOrClass::class : $entityOrClass;

        try {
            $ref = new \ReflectionClass($class);
            $attrs = $ref->getAttributes(BelongsToTenant::class);
            return $attrs !== [];
        } catch (\ReflectionException) {
            return false;
        }
    }

    /**
     * Get the tenant column name from the BelongsToTenant attribute.
     *
     * @param class-string|object $entityOrClass
     */
    public static function getTenantColumn(string|object $entityOrClass): string
    {
        $class = is_object($entityOrClass) ? $entityOrClass::class : $entityOrClass;

        try {
            $ref = new \ReflectionClass($class);
            $attrs = $ref->getAttributes(BelongsToTenant::class);
            if ($attrs !== []) {
                /** @var BelongsToTenant $attr */
                $attr = $attrs[0]->newInstance();
                return $attr->column;
            }
        } catch (\ReflectionException) {
            // Fall through
        }

        return 'tenant_id';
    }

    /**
     * Prepare insert data with tenant_id.
     *
     * @param object               $entity
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public static function beforeInsert(object $entity, array $data): array
    {
        if (!self::isTenantScoped($entity)) {
            return $data;
        }

        $column = self::getTenantColumn($entity);
        $tenantId = TenantContext::id();

        if ($tenantId === null) {
            throw new \RuntimeException(
                sprintf('Cannot insert %s: no tenant is active.', $entity::class)
            );
        }

        $data[$column] = $tenantId;
        return $data;
    }

    /**
     * Validate before update/delete that entity belongs to current tenant.
     *
     * @param object               $entity
     * @param array<string, mixed> $data
     */
    public static function beforeMutation(object $entity, array $data): void
    {
        if (!self::isTenantScoped($entity)) {
            return;
        }

        $column = self::getTenantColumn($entity);
        TenantScope::validate($data, $column);
    }
}
