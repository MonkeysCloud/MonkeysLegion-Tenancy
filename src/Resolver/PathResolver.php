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
 * Resolves a tenant from a URL path prefix.
 *
 * For example, with prefix "/t/":
 *   - "/t/acme/dashboard" → resolves tenant with key "acme"
 *   - "/dashboard"         → returns null
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class PathResolver implements TenantResolverInterface
{
    public function __construct(
        private readonly ConnectionManagerInterface $db,
        private readonly string $pathPrefix = '/t/',
    ) {}

    public function resolve(ServerRequestInterface $request): ?TenantInterface
    {
        $path = $request->getUri()->getPath();
        if (!str_starts_with($path, $this->pathPrefix)) {
            return null;
        }

        // Extract the segment after the prefix
        $remainder = substr($path, strlen($this->pathPrefix));
        $slashPos = strpos($remainder, '/');
        $tenantKey = $slashPos !== false ? substr($remainder, 0, $slashPos) : $remainder;

        if ($tenantKey === '') {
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
