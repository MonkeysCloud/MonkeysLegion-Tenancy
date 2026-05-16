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
 * Resolves a tenant by extracting the subdomain from the Host header
 * and matching it against the tenants.key column.
 *
 * For example, with base_domain "example.com":
 *   - "acme.example.com" → resolves tenant with key "acme"
 *   - "example.com"       → returns null (central context)
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
final class SubdomainResolver implements TenantResolverInterface
{
    public function __construct(
        private readonly ConnectionManagerInterface $db,
        private readonly string $baseDomain,
    ) {}

    public function resolve(ServerRequestInterface $request): ?TenantInterface
    {
        $host = strtolower($request->getUri()->getHost());
        if ($host === '' || $host === $this->baseDomain) {
            return null;
        }

        // Strip base domain suffix to extract subdomain
        $suffix = '.' . $this->baseDomain;
        if (!str_ends_with($host, $suffix)) {
            return null;
        }

        $subdomain = substr($host, 0, -strlen($suffix));
        if ($subdomain === '' || str_contains($subdomain, '.')) {
            // Empty or nested subdomain — not supported
            return null;
        }

        $conn = $this->db->connection();
        $stmt = $conn->query(
            "SELECT * FROM tenants WHERE `key` = :key AND status != 'deleted' LIMIT 1",
            ['key' => $subdomain],
        );

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return Tenant::fromRow($row);
    }
}
