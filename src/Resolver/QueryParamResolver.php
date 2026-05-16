<?php
declare(strict_types=1);

namespace MonkeysLegion\Tenancy\Resolver;

use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\Tenancy\Contracts\TenantInterface;
use MonkeysLegion\Tenancy\Contracts\TenantResolverInterface;
use MonkeysLegion\Tenancy\Entity\Tenant;
use Psr\Http\Message\ServerRequestInterface;

/**
 * MonkeysLegion Framework — Tenancy Package
 *
 * Resolves a tenant from a query parameter.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class QueryParamResolver implements TenantResolverInterface
{
    public function __construct(
        private readonly ConnectionManagerInterface $db,
        private readonly string $paramName = 'tenant',
    ) {}

    public function resolve(ServerRequestInterface $request): ?TenantInterface
    {
        $params = $request->getQueryParams();
        $tenantKey = $params[$this->paramName] ?? '';
        if (!is_string($tenantKey) || $tenantKey === '') {
            return null;
        }

        $conn = $this->db->connection();
        $stmt = $conn->query(
            "SELECT * FROM tenants WHERE `key` = :key AND status != 'deleted' LIMIT 1",
            ['key' => $tenantKey],
        );

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return Tenant::fromRow($row);
    }
}
