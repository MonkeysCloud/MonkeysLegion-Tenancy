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
 * Resolves a tenant by matching the Host header against the tenants.domain column.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class DomainResolver implements TenantResolverInterface
{
    public function __construct(
        private readonly ConnectionManagerInterface $db,
    ) {}

    public function resolve(ServerRequestInterface $request): ?TenantInterface
    {
        $host = $request->getUri()->getHost();
        if ($host === '') {
            return null;
        }

        $conn = $this->db->connection();
        $stmt = $conn->query(
            "SELECT * FROM tenants WHERE domain = :domain AND status != 'deleted' LIMIT 1",
            ['domain' => strtolower($host)],
        );

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return Tenant::fromRow($row);
    }
}
