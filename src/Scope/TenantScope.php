<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Scope;

use MonkeysLegion\Tenancy\Context\TenantContext;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Provides automatic tenant scoping for database queries.
 *
 * Injects `WHERE tenant_id = :current_tenant` into queries and
 * validates that mutations don't cross tenant boundaries.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class TenantScope
{
    /**
     * Apply tenant scoping to a SQL WHERE clause.
     *
     * @param string               $sql    Original SQL query.
     * @param array<string, mixed> $params Existing bound parameters.
     * @param string               $column Tenant column name.
     *
     * @return array{sql: string, params: array<string, mixed>}
     */
    public static function apply(string $sql, array $params = [], string $column = 'tenant_id'): array
    {
        $tenantId = TenantContext::id();
        if ($tenantId === null) {
            return ['sql' => $sql, 'params' => $params];
        }

        // Determine where to inject the tenant clause
        $upperSql = strtoupper($sql);
        $paramKey = ':__tenant_scope_id';

        if (str_contains($upperSql, 'WHERE')) {
            // Add to existing WHERE
            $sql = preg_replace(
                '/\bWHERE\b/i',
                "WHERE {$column} = {$paramKey} AND",
                $sql,
                1,
            ) ?? $sql;
        } elseif (str_contains($upperSql, 'ORDER BY')) {
            $sql = preg_replace(
                '/\bORDER\s+BY\b/i',
                "WHERE {$column} = {$paramKey} ORDER BY",
                $sql,
                1,
            ) ?? $sql;
        } elseif (str_contains($upperSql, 'LIMIT')) {
            $sql = preg_replace(
                '/\bLIMIT\b/i',
                "WHERE {$column} = {$paramKey} LIMIT",
                $sql,
                1,
            ) ?? $sql;
        } elseif (str_contains($upperSql, 'GROUP BY')) {
            $sql = preg_replace(
                '/\bGROUP\s+BY\b/i',
                "WHERE {$column} = {$paramKey} GROUP BY",
                $sql,
                1,
            ) ?? $sql;
        } else {
            $sql .= " WHERE {$column} = {$paramKey}";
        }

        $params['__tenant_scope_id'] = $tenantId;

        return ['sql' => $sql, 'params' => $params];
    }

    /**
     * Get tenant data for INSERT operations.
     *
     * @return array<string, int|string>
     *
     * @throws \RuntimeException When no tenant is active.
     */
    public static function insertData(string $column = 'tenant_id'): array
    {
        $tenantId = TenantContext::id();
        if ($tenantId === null) {
            throw new \RuntimeException(
                "Cannot insert tenant-scoped entity: no tenant is active."
            );
        }

        return [$column => $tenantId];
    }

    /**
     * Validate that a row belongs to the current tenant.
     *
     * @param array<string, mixed> $row
     *
     * @throws \RuntimeException When the row belongs to a different tenant.
     */
    public static function validate(array $row, string $column = 'tenant_id'): void
    {
        $tenantId = TenantContext::id();
        if ($tenantId === null) {
            return; // No tenant context — skip validation
        }

        $rowTenantId = $row[$column] ?? null;
        $rowTenantStr = is_int($rowTenantId) || is_string($rowTenantId) ? (string) $rowTenantId : null;
        if ($rowTenantStr !== null && $rowTenantStr !== (string) $tenantId) {
            throw new \RuntimeException(
                "Cross-tenant access denied: row belongs to tenant {$rowTenantStr}, current tenant is {$tenantId}."
            );
        }
    }
}
